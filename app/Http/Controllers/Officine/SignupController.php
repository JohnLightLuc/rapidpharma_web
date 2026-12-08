<?php

namespace App\Http\Controllers\Officine;

use App\Http\Controllers\Controller;
use App\Models\Pharmacy;
use App\Models\PharmacyUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SignupController extends Controller
{
    /** Inscription en 3 étapes : 1. Officine · 2. Titulaire · 3. Documents. */
    public function show(int $step = 1)
    {
        return view('signup.step'.min(3, max(1, $step)), ['data' => session('signup', []), 'step' => $step]);
    }

    public function store(Request $request, int $step)
    {
        $rules = [
            1 => ['nom' => 'required|string|max:120', 'agrement' => 'required|string|max:60', 'commune' => 'required|string', 'quartier' => 'required|string', 'adresse' => 'required|string|max:200', 'tel' => 'required|string', 'email' => 'nullable|email', 'lat' => 'nullable|numeric', 'lng' => 'nullable|numeric'],
            2 => ['titulaire' => 'required|string|max:120', 'ordre' => 'required|string|max:40', 'tel_titulaire' => 'required|string', 'email_titulaire' => 'nullable|email'],
            3 => ['autorisation' => 'required|file|mimes:pdf,jpg,png|max:5120', 'carte_ordre' => 'required|file|mimes:pdf,jpg,png|max:5120', 'facade' => 'required|image|max:5120', 'cgu' => 'accepted'],
        ][$step];
        $data = $request->validate($rules);

        if ($step < 3) {
            session(['signup' => array_merge(session('signup', []), $data)]);

            return redirect()->route('signup.show', $step + 1);
        }

        $s = session('signup');
        $user = DB::transaction(function () use ($s, $request) {
            $p = Pharmacy::create([
                'code' => 'OFF-'.str_pad((string) (Pharmacy::max('id') + 101), 4, '0', STR_PAD_LEFT),
                'name' => $s['nom'], 'agrement' => $s['agrement'], 'commune' => $s['commune'], 'quartier' => $s['quartier'],
                'address' => $s['adresse'], 'phone' => $s['tel'], 'email' => $s['email'] ?? null, 'lat' => $s['lat'] ?? null, 'lng' => $s['lng'] ?? null,
                'titulaire' => $s['titulaire'], 'titulaire_ordre' => $s['ordre'], 'status' => 'pending',
            ]);
            foreach (['autorisation', 'carte_ordre', 'facade'] as $t) {
                $p->documents()->create(['type' => $t, 'path' => $request->file($t)->store('kyc/'.$p->id)]);
            }

            return PharmacyUser::create(['pharmacy_id' => $p->id, 'name' => $s['titulaire'], 'phone' => $s['tel_titulaire'], 'email' => $s['email_titulaire'] ?? null, 'role' => 'titulaire', 'rights' => array_keys(config('rights'))]);
        });
        session()->forget('signup');
        auth('officine')->login($user);

        return redirect()->route('signup.status');
    }

    /** Suivi : Reçu → En vérification → Validé / Complément demandé / Refusé. */
    public function status()
    {
        $p = auth('officine')->user()->pharmacy->load('documents');
        if ($p->status === 'active') {
            return redirect()->route('dashboard');
        }

        return view('signup.status', compact('p'));
    }
}
