<?php

namespace App\Http\Controllers\Officine;

use App\Http\Controllers\Controller;
use App\Models\PharmacyUser;
use App\Services\Activity;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TeamController extends Controller
{
    public function index()
    {
        return view('team.index', ['members' => PharmacyUser::where('pharmacy_id', auth('officine')->user()->pharmacy_id)->orderByDesc('role')->orderBy('name')->get(), 'rights' => config('rights')]);
    }

    public function store(Request $request)
    {
        $d = $this->data($request);
        $m = PharmacyUser::create($d + ['pharmacy_id' => auth('officine')->user()->pharmacy_id, 'role' => 'assistant', 'active' => true]);
        Activity::log('Membre ajouté', $m->name);

        return back()->with('status', $m->name.' peut se connecter sur le web et l\'application mobile avec son numéro.');
    }

    public function update(Request $request, PharmacyUser $member)
    {
        $this->own($member);
        abort_if($member->isTitulaire(), 422, 'Les droits du titulaire ne sont pas modifiables.');
        $member->update($this->data($request, $member) + ['active' => $request->boolean('active', true)]);
        Activity::log('Droits modifiés', $member->name);

        return back()->with('status', 'Droits mis à jour sur le web et le mobile.');
    }

    public function destroy(PharmacyUser $member)
    {
        $this->own($member);
        abort_if($member->isTitulaire() || $member->is(auth('officine')->user()), 422);
        $member->delete();
        Activity::log('Membre retiré', $member->name);

        return back();
    }

    private function data(Request $r, ?PharmacyUser $m = null): array
    {
        return $r->validate([
            'name' => 'required|string|max:120',
            'phone' => ['required', 'string', Rule::unique('pharmacy_users', 'phone')->ignore($m)],
            'email' => 'nullable|email',
            'rights' => 'array',
            'rights.*' => [Rule::in(array_keys(config('rights')))],
        ]) + ['rights' => []];
    }

    private function own(PharmacyUser $m): void
    {
        abort_unless($m->pharmacy_id === auth('officine')->user()->pharmacy_id, 404);
    }
}
