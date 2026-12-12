<?php

namespace App\Http\Controllers\Officine;

use App\Api\ApiClient;
use App\Api\ApiException;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/**
 * Conseils et astuces : brouillon → relecture par RapidPharma → publié.
 * Modifier un article publié le renvoie en relecture (règle de l'API).
 */
class ArticleController extends Controller
{
    public function __construct(private ApiClient $api) {}

    public function index(Request $request)
    {
        $type = in_array($request->get('type'), ['conseil', 'astuce'], true) ? $request->get('type') : null;
        $list = $this->api->get('articles', array_filter(['type' => $type]));

        return view('articles.index', ['articles' => $list['data'], 'totals' => $list['totals'], 'type' => $type]);
    }

    public function create()
    {
        return view('articles.form', ['a' => ['id' => null, 'type' => 'conseil', 'theme' => null, 'title' => '', 'body' => '', 'status' => 'draft', 'cover_url' => null], 'themes' => $this->themes()]);
    }

    public function store(Request $request)
    {
        $data = $this->data($request);
        $article = $this->api->post('articles', $data)['data'];

        return $this->finish($request, $article['id'], 'draft');
    }

    public function edit(int $article)
    {
        return view('articles.form', ['a' => $this->api->get("articles/{$article}")['data'], 'themes' => $this->themes()]);
    }

    public function update(Request $request, int $article)
    {
        $data = $this->data($request);
        $status = $this->api->put("articles/{$article}", $data)['data']['status'];

        return $this->finish($request, $article, $status);
    }

    public function destroy(int $article)
    {
        $this->api->delete("articles/{$article}");

        return redirect()->route('articles.index')->with('status', 'Conseil supprimé.');
    }

    public function submit(int $article)
    {
        $this->api->post("articles/{$article}/submit");

        return redirect()->route('articles.index')->with('status', 'Conseil envoyé en relecture à RapidPharma.');
    }

    public function unpublish(int $article)
    {
        $this->api->post("articles/{$article}/unpublish");

        return redirect()->route('articles.index')->with('status', 'Conseil retiré : il redevient un brouillon.');
    }

    /** Image, puis envoi en relecture si demandé. L'article est déjà enregistré : une erreur ramène à sa page. */
    private function finish(Request $request, int $id, string $status)
    {
        try {
            if ($request->hasFile('cover')) {
                $status = $this->api->upload("articles/{$id}/cover", ['photo' => $request->file('cover')])['data']['status'];
            }
            if ($request->input('action') === 'submit' && $status === 'draft') {
                $this->api->post("articles/{$id}/submit");
                $status = 'review';
            }
        } catch (ApiException $e) {
            if ($e->status >= 500 || $e->endsSession()) {
                throw $e;
            }

            // Le texte est enregistré : on reprend sur sa page, sans risque de doublon.
            return redirect()->route('articles.edit', $id)->with('status', 'Brouillon enregistré.')->withErrors($e->body['errors'] ?? ['api' => $e->getMessage()]);
        }

        return redirect()->route('articles.index')->with('status', $status === 'review' ? 'Conseil envoyé en relecture à RapidPharma.' : 'Brouillon enregistré.');
    }

    private function data(Request $request): array
    {
        $request->validate(['cover' => ['nullable', 'file', 'max:5120']]);

        return $request->validate([
            'type' => ['required', 'in:conseil,astuce'],
            'theme' => ['nullable', 'string'],
            'title' => ['required', 'string', 'max:80'],
            'body' => ['nullable', 'string', 'max:1200'],
        ]);
    }

    private function themes(): array
    {
        return $this->api->get('articles')['themes'];
    }
}
