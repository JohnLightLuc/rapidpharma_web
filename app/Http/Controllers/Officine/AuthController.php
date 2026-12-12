<?php

namespace App\Http\Controllers\Officine;

use App\Api\ApiClient;
use App\Api\ApiException;
use App\Api\ApiUserProvider;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/** Connexion par code, avec le même compte que l'application mobile. Durée, essais et blocage : règles de l'API. */
class AuthController extends Controller
{
    public function __construct(private ApiClient $api) {}

    public function show(Request $request)
    {
        $otp = $request->session()->get('otp');

        return view('auth.login', [
            'mode' => $otp['mode'] ?? ($request->get('mode') === 'email' ? 'email' : 'tel'),
            'otp' => $otp,
            'resend' => $otp ? max(0, $otp['resend_at'] - now()->timestamp) : 0,
        ]);
    }

    public function send(Request $request)
    {
        $data = $request->validate(['mode' => ['required', 'in:tel,email'], 'login' => ['required', 'string', 'max:190']]);
        $login = $data['mode'] === 'tel' ? preg_replace('/\D/', '', $data['login']) : trim($data['login']);
        $answer = $this->api->post('auth/code', [$this->field($data['mode']) => $login])['data'];
        $request->session()->put('otp', ['mode' => $data['mode'], 'login' => $login, 'resend_at' => now()->timestamp + $answer['resend_in']]);

        return redirect()->route('login')->with('status', 'Si ce compte existe, un code vient d\'être envoyé.');
    }

    public function verify(Request $request)
    {
        $code = $request->validate(['code' => ['required', 'digits:6']])['code'];
        $otp = $request->session()->get('otp');
        if (! $otp) {
            return redirect()->route('login');
        }

        try {
            $data = $this->api->post('auth/verify', [$this->field($otp['mode']) => $otp['login'], 'code' => $code, 'device' => 'web'])['data'];
        } catch (ApiException $e) {
            if ($e->status >= 500) {
                throw $e;
            }
            $left = $e->body['attempts_left'] ?? null;

            return back()->withErrors(['code' => $e->getMessage().($left ? " Essais restants : {$left}." : '')]);
        }

        $request->session()->regenerate();
        $request->session()->forget('otp');
        $this->api->remember($data['token']);
        $member = ApiUserProvider::keep($data['member']);
        auth('officine')->login($member);

        return $member->isValidated() ? redirect()->intended(route('dashboard')) : redirect()->route('signup.status');
    }

    /** Autre numéro ou autre e-mail. */
    public function change(Request $request)
    {
        $request->session()->forget('otp');

        return redirect()->route('login');
    }

    public function logout(Request $request)
    {
        // La sortie reste possible même si l'API ne répond pas.
        if ($this->api->hasToken()) {
            rescue(fn () => $this->api->post('auth/logout'), report: false);
        }
        auth('officine')->forgetUser();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function field(string $mode): string
    {
        return $mode === 'tel' ? 'phone' : 'email';
    }
}
