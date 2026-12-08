<?php

namespace App\Http\Controllers\Officine;

use App\Http\Controllers\Controller;
use App\Models\SearchDispatch;
use App\Services\Activity;
use Illuminate\Http\Request;

class RequestController extends Controller
{
    public function index(Request $request)
    {
        $tab = $request->get('tab', 'todo'); // todo | answered | all
        $q = SearchDispatch::with('search')->where('pharmacy_id', auth('officine')->user()->pharmacy_id)->latest();
        if ($tab === 'todo') {
            $q->whereIn('state', ['new', 'seen']);
        } elseif ($tab === 'answered') {
            $q->where('state', 'answered');
        }

        return view('requests.index', ['dispatches' => $q->paginate(20)->withQueryString(), 'tab' => $tab]);
    }

    public function show(SearchDispatch $dispatch)
    {
        $this->own($dispatch);
        if ($dispatch->state === 'new') {
            $dispatch->update(['state' => 'seen', 'seen_at' => now()]);
        }
        $s = $dispatch->search;

        return view('requests.show', [
            'd' => $dispatch,
            's' => $s,
            'coverage' => $s->with_coverage ? \App\Models\Organisme::find($s->organisme_id) : null,
            'accepted' => $s->with_coverage && auth('officine')->user()->pharmacy->organismes()->whereKey($s->organisme_id)->exists(),
            'response' => $s->responses()->where('pharmacy_id', $dispatch->pharmacy_id)->first(),
        ]);
    }

    /** Réponse ligne par ligne : disponible + prix unitaire, ou indisponible, ou équivalent proposé. */
    public function respond(Request $request, SearchDispatch $dispatch)
    {
        $this->own($dispatch);
        abort_if(in_array($dispatch->state, ['answered', 'expired', 'ignored']), 422, 'Requête déjà traitée ou expirée.');
        $data = $request->validate([
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.n' => ['required', 'string'],
            'lines.*.q' => ['required', 'integer', 'min:1'],
            'lines.*.available' => ['required', 'boolean'],
            'lines.*.unit_price' => ['required_if:lines.*.available,1', 'nullable', 'integer', 'min:0'],
            'lines.*.equivalent' => ['nullable', 'string', 'max:120'],
        ]);
        $avail = collect($data['lines'])->where('available', true);
        $kind = $avail->isEmpty() ? 'none' : ($avail->count() === count($data['lines']) ? 'all' : 'partial');
        $dispatch->search->responses()->create([
            'pharmacy_id' => $dispatch->pharmacy_id, 'kind' => $kind, 'lines' => $data['lines'],
            'total' => $avail->sum(fn ($l) => $l['unit_price'] * $l['q']),
            'answer_seconds' => $dispatch->created_at->diffInSeconds(now()),
        ]);
        $dispatch->update(['state' => 'answered', 'handled_by' => auth('officine')->id()]);
        $dispatch->pharmacy->update(['unanswered_streak' => 0]);
        $dispatch->search->update(['status' => 'answered']);
        Activity::log('Réponse envoyée', $dispatch->search->ref);
        // broadcast(new RequestAnswered($dispatch)) → client + mobile officine

        return redirect()->route('requests.index')->with('status', 'Réponse envoyée au patient.');
    }

    public function ignore(SearchDispatch $dispatch)
    {
        $this->own($dispatch);
        $dispatch->update(['state' => 'ignored', 'handled_by' => auth('officine')->id()]);
        $dispatch->pharmacy->increment('unanswered_streak');
        Activity::log('Requête ignorée', $dispatch->search->ref);

        return redirect()->route('requests.index');
    }

    private function own(SearchDispatch $d): void
    {
        abort_unless($d->pharmacy_id === auth('officine')->user()->pharmacy_id, 404);
    }
}
