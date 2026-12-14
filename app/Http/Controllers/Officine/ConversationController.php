<?php

namespace App\Http\Controllers\Officine;

use App\Api\ApiClient;
use App\Api\Counters;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/** Discussions avec les patients abonnés. La pharmacie ne voit que le numéro masqué du patient. */
class ConversationController extends Controller
{
    public function __construct(private ApiClient $api) {}

    /** Sur ordinateur, la première discussion s'ouvre à côté de la liste. */
    public function index(Request $request)
    {
        $status = $request->get('status') === 'closed' ? 'closed' : 'open';
        $first = $this->api->get('conversations', ['status' => $status])['data'][0]['id'] ?? null;

        return $first && ! $request->boolean('list')
            ? redirect()->route('conversations.show', $first)
            : $this->screen($request, null);
    }

    /** Ouvrir la discussion marque ses messages comme lus. */
    public function show(Request $request, int $conversation)
    {
        $current = $this->api->get("conversations/{$conversation}")['data'];
        Counters::forget();

        return $this->screen($request, $current);
    }

    public function send(Request $request, int $conversation)
    {
        $data = $request->validate([
            'body' => ['nullable', 'required_without:photo', 'string', 'max:2000'],
            'photo' => ['nullable', 'file', 'max:5120'],
            'kind' => ['nullable', 'in:photo,ordonnance'],
        ], ['body.required_without' => 'Écrivez un message ou joignez une photo.']);

        $request->hasFile('photo')
            ? $this->api->upload("conversations/{$conversation}/messages", ['photo' => $request->file('photo')], ['body' => $data['body'] ?? null, 'kind' => $data['kind'] ?? 'photo'])
            : $this->api->post("conversations/{$conversation}/messages", ['body' => $data['body']]);

        return redirect()->route('conversations.show', $conversation);
    }

    public function close(int $conversation)
    {
        $this->api->post("conversations/{$conversation}/close");

        return redirect()->route('conversations.show', $conversation)->with('status', 'Discussion clôturée. Les ordonnances échangées sont supprimées.');
    }

    public function reopen(int $conversation)
    {
        $this->api->post("conversations/{$conversation}/reopen");

        return redirect()->route('conversations.show', $conversation)->with('status', 'Discussion rouverte.');
    }

    private function screen(Request $request, ?array $current)
    {
        $status = $current['status'] ?? ($request->get('status') === 'closed' ? 'closed' : 'open');
        $list = $this->api->get('conversations', ['status' => $status, 'page' => max(1, (int) $request->get('page', 1))]);

        return view('conversations.index', ['conversations' => $list['data'], 'meta' => $list['meta'], 'unread' => $list['unread_count'], 'status' => $status, 'current' => $current]);
    }
}
