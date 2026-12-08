<?php

namespace App\Http\Controllers\Officine;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use Illuminate\Http\Request;

class ConversationController extends Controller
{
    public function index()
    {
        return view('conversations.index', ['conversations' => $this->mine()->with('client')->latest('last_message_at')->get(), 'current' => null]);
    }

    public function show(Conversation $conversation)
    {
        abort_unless($conversation->pharmacy_id === auth('officine')->user()->pharmacy_id, 404);
        $conversation->messages()->where('from', 'client')->whereNull('read_at')->update(['read_at' => now()]);
        $conversation->update(['unread_pharmacy' => 0]);

        return view('conversations.index', ['conversations' => $this->mine()->with('client')->latest('last_message_at')->get(), 'current' => $conversation->load('messages.author', 'client', 'reservation')]);
    }

    public function send(Request $request, Conversation $conversation)
    {
        abort_unless($conversation->pharmacy_id === auth('officine')->user()->pharmacy_id, 404);
        $body = $request->validate(['body' => ['required', 'string', 'max:2000']])['body'];
        $conversation->messages()->create(['from' => 'pharmacy', 'pharmacy_user_id' => auth('officine')->id(), 'body' => $body]);
        $conversation->update(['last_message_at' => now()]);

        return back();
    }

    private function mine()
    {
        return Conversation::where('pharmacy_id', auth('officine')->user()->pharmacy_id);
    }
}
