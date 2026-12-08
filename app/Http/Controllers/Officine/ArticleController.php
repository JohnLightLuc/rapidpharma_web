<?php

namespace App\Http\Controllers\Officine;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Services\Activity;
use Illuminate\Http\Request;

class ArticleController extends Controller
{
    public function index()
    {
        return view('articles.index', ['articles' => Article::where('pharmacy_id', auth('officine')->user()->pharmacy_id)->latest()->get()]);
    }

    public function create()
    {
        return view('articles.form', ['a' => new Article(['type' => 'conseil'])]);
    }

    public function store(Request $request)
    {
        $a = Article::create($this->data($request) + ['pharmacy_id' => auth('officine')->user()->pharmacy_id, 'author' => auth('officine')->user()->name, 'status' => 'review']);
        Activity::log('Conseil soumis', $a->title);

        return redirect()->route('articles.index')->with('status', 'Conseil envoyé en relecture à RapidPharma.');
    }

    public function edit(Article $article)
    {
        $this->own($article);

        return view('articles.form', ['a' => $article]);
    }

    public function update(Request $request, Article $article)
    {
        $this->own($article);
        $article->update($this->data($request) + ['status' => 'review']);

        return redirect()->route('articles.index')->with('status', 'Modifications envoyées en relecture.');
    }

    public function destroy(Article $article)
    {
        $this->own($article);
        $article->delete();

        return back();
    }

    private function data(Request $r): array
    {
        $d = $r->validate(['title' => 'required|string|max:120', 'type' => 'required|in:conseil,astuce', 'body' => 'required|string|min:50', 'cover' => 'nullable|image|max:4096']);
        if ($r->hasFile('cover')) {
            $d['cover_path'] = $r->file('cover')->store('articles', 'public');
        }
        unset($d['cover']);

        return $d;
    }

    private function own(Article $a): void
    {
        abort_unless($a->pharmacy_id === auth('officine')->user()->pharmacy_id, 404);
    }
}
