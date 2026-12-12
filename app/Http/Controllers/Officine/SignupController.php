<?php

namespace App\Http\Controllers\Officine;

use App\Api\ApiClient;
use App\Api\ApiUserProvider;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/**
 * Inscription : 1. Pharmacie · 2. Titulaire · 3. Code reçu par le titulaire · 4. Documents.
 * Les étapes restent dans la session et partent ensemble à l'API, qui fait la validation complète.
 */
class SignupController extends Controller
{
    public const DOCUMENTS = ['autorisation' => 'Autorisation d\'exploitation', 'carte_ordre' => 'Carte de l\'Ordre du titulaire', 'facade' => 'Photo de la façade'];

    public function __construct(private ApiClient $api) {}

    public function show(Request $request, int $step = 1)
    {
        $data = $request->session()->get('signup', []);
        // Une étape ne s'ouvre qu'une fois la précédente remplie.
        $reached = match (true) {
            isset($data['signup_token']) => 4,
            isset($data['titulaire_phone']) => 3,
            isset($data['name']) => 2,
            default => 1,
        };
        if ($step < 1 || $step > $reached) {
            return redirect()->route('signup.show', $reached);
        }

        return view('signup.step'.$step, [
            'data' => $data,
            'step' => $step,
            'options' => $step === 1 ? $this->api->get('signup/options')['data'] : null,
            'documents' => self::DOCUMENTS,
        ]);
    }

    public function store(Request $request, int $step)
    {
        return match ($step) {
            1 => $this->pharmacy($request),
            2 => $this->titulaire($request),
            3 => $this->verify($request),
            4 => $this->submit($request),
            default => abort(404),
        };
    }

    /** Nouveau code pour le numéro du titulaire. */
    public function resend(Request $request)
    {
        $phone = $request->session()->get('signup.titulaire_phone') ?? abort(404);
        $this->api->post('signup/code', ['phone' => $phone]);

        return back()->with('status', 'Un nouveau code a été envoyé.');
    }

    /** Suivi du dossier ; un complément est possible quand RapidPharma le demande. */
    public function status(Request $request)
    {
        $application = $this->api->get('application')['data'];
        if ($application['status'] === 'active') {
            ApiUserProvider::forget(); // le compte gardé en session dit encore « en vérification »

            return redirect()->route('dashboard');
        }

        return view('signup.status', ['p' => $application, 'documents' => self::DOCUMENTS]);
    }

    public function complete(Request $request)
    {
        $files = $request->validate(array_fill_keys(array_keys(self::DOCUMENTS), ['nullable', 'file', 'max:5120']));
        if (! array_filter($files)) {
            return back()->withErrors(['documents' => 'Choisissez au moins une pièce à envoyer.']);
        }
        $this->api->upload('application', $files);

        return back()->with('status', 'Complément envoyé. Votre dossier repasse en vérification.');
    }

    private function pharmacy(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'agrement' => ['required', 'string', 'max:60'],
            'ville' => ['required', 'string'],
            'commune' => ['nullable', 'required_if:ville,Abidjan', 'string'],
            'quartier' => ['required', 'string', 'max:120'],
            'address' => ['nullable', 'string', 'max:200'],
            'phone' => ['required', 'string', 'max:20'],
            'email' => ['required', 'email', 'max:190'],
            'lat' => ['required', 'numeric'],
            'lng' => ['required', 'numeric'],
        ], ['lat.required' => 'Indiquez la position de la pharmacie (bouton « Utiliser ma position »).', 'lng.required' => 'Indiquez la position de la pharmacie.']);
        $this->keep($request, $data);

        return redirect()->route('signup.show', 2);
    }

    private function titulaire(Request $request)
    {
        $data = $request->validate([
            'titulaire' => ['required', 'string', 'max:120'],
            'titulaire_ordre' => ['required', 'string', 'max:40'],
            'titulaire_phone' => ['required', 'string', 'max:20'],
            'titulaire_email' => ['nullable', 'email', 'max:190'],
        ]);
        $data['titulaire_phone'] = preg_replace('/\D/', '', $data['titulaire_phone']);
        // Changer de numéro oblige à le vérifier de nouveau.
        $this->keep($request, $data + ['signup_token' => null]);
        $this->api->post('signup/code', ['phone' => $data['titulaire_phone']]);

        return redirect()->route('signup.show', 3)->with('status', 'Un code a été envoyé au '.$data['titulaire_phone'].'.');
    }

    private function verify(Request $request)
    {
        $code = $request->validate(['code' => ['required', 'digits:6']])['code'];
        $answer = $this->api->post('signup/verify', ['phone' => $request->session()->get('signup.titulaire_phone'), 'code' => $code])['data'];
        $this->keep($request, ['signup_token' => $answer['signup_token']]);

        return redirect()->route('signup.show', 4);
    }

    private function submit(Request $request)
    {
        $files = $request->validate([
            'autorisation' => ['required', 'file', 'max:5120'],
            'carte_ordre' => ['required', 'file', 'max:5120'],
            'facade' => ['required', 'file', 'max:5120'],
            'terms' => ['accepted'],
        ], ['terms.accepted' => 'Acceptez les conditions pour envoyer le dossier.']);
        unset($files['terms']);

        $data = $request->session()->get('signup');
        unset($data['titulaire_phone']);
        $answer = $this->api->upload('signup', $files, $data + ['terms' => 1, 'device' => 'web'])['data'];

        $request->session()->forget('signup');
        $request->session()->regenerate();
        $this->api->remember($answer['token']);
        auth('officine')->login(ApiUserProvider::keep($answer['member']));

        return redirect()->route('signup.status');
    }

    private function keep(Request $request, array $data): void
    {
        $request->session()->put('signup', array_filter([...$request->session()->get('signup', []), ...$data], fn ($value) => $value !== null && $value !== ''));
    }
}
