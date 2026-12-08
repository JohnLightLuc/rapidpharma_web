<?php

namespace App\Http\Controllers\Officine;

use App\Http\Controllers\Controller;
use App\Models\PharmacyUser;
use App\Services\Activity;
use App\Services\OtpService;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(private OtpService $otp) {}

    public function show(Request $request)
    {
        return view('auth.login', ['mode' => $request->get('mode', 'tel'), 'sent' => session('otp_user') !== null]);
    }

    /** Connexion par téléphone (SMS) ou e-mail. Même compte que l'application mobile. */
    public function send(Request $request)
    {
        $data = $request->validate(['mode' => ['required', 'in:tel,email'], 'login' => ['required', 'string', 'max:120']]);
        $q = PharmacyUser::where('active', true);
        $data['mode'] === 'tel'
            ? $q->where('phone', 'like', '%'.substr(preg_replace('/\D/', '', $data['login']), -10))
            : $q->where('email', mb_strtolower($data['login']));
        if ($u = $q->first()) {
            $this->otp->send($u, $data['mode']);
            session(['otp_user' => $u->id]);
        } else {
            session(['otp_user' => 0]);
        }

        return back()->withInput()->with('status', 'Si ce compte existe, un code vient d\'être envoyé.');
    }

    public function verify(Request $request)
    {
        $request->validate(['code' => ['required', 'digits:6']]);
        $u = PharmacyUser::find(session('otp_user'));
        $r = $u ? $this->otp->verify($u, $request->code) : 'invalid';
        if ($r !== 'ok') {
            return back()->withInput()->withErrors(['code' => ['invalid' => 'Code incorrect.', 'expired' => 'Code expiré, demandez-en un nouveau.', 'locked' => 'Trop de tentatives, réessayez dans 15 minutes.'][$r]]);
        }
        auth('officine')->login($u, true);
        $request->session()->regenerate();
        session()->forget('otp_user');
        $u->update(['last_login_at' => now(), 'last_device' => 'web']);
        Activity::log('Connexion (web)');

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request)
    {
        Activity::log('Déconnexion (web)');
        auth('officine')->logout();
        $request->session()->invalidate();

        return redirect()->route('login');
    }
}
