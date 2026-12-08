<?php

namespace App\Http\Controllers\Officine;

use App\Http\Controllers\Controller;
use App\Models\GardePlanning;
use App\Models\Organisme;
use App\Services\Activity;
use App\Services\OrganismeService;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    /** Onglets : Prises en charge · Horaires & services · Contacts & carte · Calendrier de garde. */
    public function edit(Request $request)
    {
        $p = auth('officine')->user()->pharmacy->load('organismes');

        return view('profile.edit', [
            'p' => $p,
            'tab' => $request->get('tab', 'agr'),
            'catalog' => Organisme::where('status', '!=', 'merged')->where('status', '!=', 'rejected')->orderBy('name')->get(),
            'garde' => GardePlanning::where('status', 'published')->where('month', '>=', now()->format('Y-m'))->orderBy('month')->get(),
            'readonly' => ! auth('officine')->user()->can('agr'),
        ]);
    }

    public function update(Request $request)
    {
        $d = $request->validate([
            'hours' => 'nullable|array', 'services' => 'nullable|array',
            'phone' => 'nullable|string', 'email' => 'nullable|email', 'address' => 'nullable|string|max:200',
            'lat' => 'nullable|numeric', 'lng' => 'nullable|numeric',
        ]);
        auth('officine')->user()->pharmacy->update(array_filter($d, fn ($v) => $v !== null));
        Activity::log('Profil modifié');

        return back()->with('status', 'Profil mis à jour (visible des patients).');
    }

    /** Ajoute une prise en charge ; si elle n'existe pas, elle rejoint le référentiel commun, en MAJUSCULES. */
    public function addOrganisme(Request $request, OrganismeService $svc)
    {
        $d = $request->validate(['name' => 'required|string|min:2|max:120', 'type' => 'nullable|in:assurance,mutuelle,gestionnaire,bon']);
        $u = auth('officine')->user();
        $o = $svc->findOrDeclare($d['name'], $d['type'] ?? 'assurance', 'pharmacy', $u->pharmacy_id);
        $u->pharmacy->organismes()->syncWithoutDetaching([$o->id]);
        Activity::log('Prise en charge ajoutée', $o->name);

        return back()->with('status', $o->wasRecentlyCreated ? $o->name.' ajouté au référentiel et à votre liste.' : $o->name.' ajouté à votre liste.');
    }

    public function removeOrganisme(Organisme $organisme)
    {
        auth('officine')->user()->pharmacy->organismes()->detach($organisme->id);
        Activity::log('Prise en charge retirée', $organisme->name);

        return back();
    }
}
