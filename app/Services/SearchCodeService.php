<?php

namespace App\Services;

use App\Models\Client;
use App\Models\Pharmacy;
use App\Models\SearchCode;
use Illuminate\Support\Facades\Log;

class SearchCodeService
{
    public function generate(Pharmacy $pharmacy, string $channel = 'comptoir', ?Client $client = null): SearchCode
    {
        $cfg = config('rapidpharma.search_code');
        do {
            $raw = '';
            for ($i = 0; $i < $cfg['length']; $i++) {
                $raw .= $cfg['alphabet'][random_int(0, strlen($cfg['alphabet']) - 1)];
            }
            $code = substr($raw, 0, 3).' '.substr($raw, 3);
        } while (SearchCode::where('code', $code)->exists());

        return SearchCode::create([
            'code' => $code, 'pharmacy_id' => $pharmacy->id, 'channel' => $channel, 'client_id' => $client?->id,
            'issued_at' => now(), 'expires_at' => now()->addHours($cfg['validity_hours']),
        ]);
    }

    /** Retrouve un client RapidPharma par numéro de téléphone ou ID public (RP-xxxxx). */
    public function findClient(string $query): ?Client
    {
        $q = strtoupper(trim($query));
        if (preg_match('/^RP-?\d{5}$/', $q)) {
            return Client::where('public_id', 'RP-'.substr(preg_replace('/\D/', '', $q), -5))->first();
        }
        $digits = preg_replace('/\D/', '', $q);

        return strlen($digits) >= 10 ? Client::where('phone', 'like', '%'.substr($digits, -10))->first() : null;
    }

    /** Envoie le code dans l'application du client (notification push). Le code y est pré-rempli à l'ouverture. */
    public function notify(SearchCode $code, Client $client): void
    {
        Log::info("PUSH {$client->public_id} : Votre code de recherche {$code->code} (pharmacie {$code->pharmacy->name}). Touchez pour l'utiliser.", [
            'deeplink' => 'rapidpharma://recherche/code?c='.str_replace(' ', '', $code->code),
        ]);
    }
}
