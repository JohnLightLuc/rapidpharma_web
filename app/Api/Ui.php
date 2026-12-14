<?php

namespace App\Api;

use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/** Libellés des écrans de l'officine : dates relatives, initiales, montants, comptes à rebours. */
class Ui
{
    private static function date(string $date): Carbon
    {
        return Carbon::parse($date)->setTimezone(config('app.timezone'));
    }

    /** « il y a 4 min », « il y a 2 h », « hier 16:02 », « 3 nov. 18:20 ». */
    public static function ago(?string $date): string
    {
        if (! $date) {
            return '—';
        }
        $at = self::date($date);
        $minutes = (int) floor($at->diffInMinutes(now(), true));

        return match (true) {
            $minutes < 1 => 'à l\'instant',
            $minutes < 60 => "il y a {$minutes} min",
            $at->isToday() => 'il y a '.intdiv($minutes, 60).' h',
            default => self::when($date),
        };
    }

    /** « Aujourd'hui 10:12 », « Hier 09:40 », « 3 nov. 18:20 ». */
    public static function when(?string $date): string
    {
        if (! $date) {
            return '—';
        }
        $at = self::date($date);

        return match (true) {
            $at->isToday() => 'Aujourd\'hui '.$at->format('H:i'),
            $at->isYesterday() => 'Hier '.$at->format('H:i'),
            default => self::day($date).' '.$at->format('H:i'),
        };
    }

    /** « 10 nov. 2026 » ; sans l'année avec $short. */
    public static function day(?string $date, bool $year = false): string
    {
        if (! $date) {
            return '—';
        }
        $at = self::date($date);
        $months = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];

        return $at->day.' '.$months[$at->month - 1].($year ? ' '.$at->year : '');
    }

    /** « 3 h 59 min », « 37 min 57 s » ; null si le délai est passé. */
    public static function left(?string $date): ?string
    {
        if (! $date) {
            return null;
        }
        $seconds = (int) now()->diffInSeconds(self::date($date), false);

        return match (true) {
            $seconds <= 0 => null,
            $seconds >= 3600 => intdiv($seconds, 3600).' h '.str_pad((string) intdiv($seconds % 3600, 60), 2, '0', STR_PAD_LEFT).' min',
            default => intdiv($seconds, 60).' min '.str_pad((string) ($seconds % 60), 2, '0', STR_PAD_LEFT).' s',
        };
    }

    public static function seconds(?string $date): int
    {
        return $date ? (int) now()->diffInSeconds(self::date($date), false) : 0;
    }

    /** « 1 min 12 », « 51 s ». */
    public static function duration(?int $seconds): string
    {
        return match (true) {
            $seconds === null => '—',
            $seconds < 60 => "{$seconds} s",
            default => intdiv($seconds, 60).' min '.str_pad((string) ($seconds % 60), 2, '0', STR_PAD_LEFT),
        };
    }

    public static function fcfa(?int $amount): string
    {
        return $amount === null ? '—' : number_format($amount, 0, ',', ' ').' FCFA';
    }

    /** 1 284 → « 1284 », 1 926 → « 1,9 k » quand $compact. */
    public static function count(int $value, bool $compact = false): string
    {
        return $compact && $value >= 1000 ? str_replace('.', ',', rtrim(rtrim(number_format($value / 1000, 1, '.', ''), '0'), '.')).' k' : (string) $value;
    }

    /** « Dr Koné Ibrahim » → « KI ». */
    public static function initials(?string $name): string
    {
        $words = array_values(array_filter(explode(' ', preg_replace('/^(Dr|Pr|M\.|Mme)\s+/u', '', (string) $name))));

        return Str::upper(Str::substr($words[0] ?? '?', 0, 1).Str::substr($words[1] ?? '', 0, 1));
    }

    /** « 07 58 17 16 19 ». */
    public static function phone(?string $phone): string
    {
        return trim(chunk_split((string) preg_replace('/\D/', '', (string) $phone), 2, ' '));
    }

    /** Distance en km : « 650 m », « 1,2 km ». */
    public static function distance(float|int|null $km): string
    {
        return match (true) {
            $km === null => '—',
            $km < 1 => round($km * 1000).' m',
            default => str_replace('.', ',', (string) round($km, 1)).' km',
        };
    }

    /** Libellé d'un membre : intitulé de poste, sinon le rôle. */
    public static function role(array $member): string
    {
        return $member['role'] === 'titulaire' ? 'Titulaire' : ($member['job_title'] ?? null ?: 'Assistant');
    }

    /** Statut d'une requête vu par l'officine : [libellé, classe]. */
    public const ANSWERS = ['pending' => ['En attente', 'wait'], 'all' => ['Tout disponible', 'all'], 'partial' => ['En partie', 'part'], 'none' => ['Indisponible', 'none']];

    /** Statut d'une mise de côté : [libellé, classe, icône]. */
    public const RESERVATIONS = [
        'to_confirm' => ['À confirmer', 'confirm', 'pending_actions'], 'to_pickup' => ['À retirer', 'pickup', 'inventory'],
        'picked' => ['Retirée', 'picked', 'check'], 'expired' => ['Expirée', 'gone', 'event_busy'], 'refused' => ['Refusée', 'gone', 'block'],
    ];

    /** « Ordonnance · 2 produit(s) », sinon la liste des produits demandés. */
    public static function requestTitle(array $r): string
    {
        $names = array_column($r['products'] ?? [], 'n');
        if (($r['mode'] ?? '') === 'ordonnance') {
            return 'Ordonnance'.($names ? ' · '.count($names).' produit(s)' : '');
        }

        return $names ? implode(', ', $names) : 'Recherche de produits';
    }

    /** « MUGEFCI » ou « Sans assurance ». */
    public static function coverage(?array $coverage): string
    {
        return ($coverage['kind'] ?? null) === 'assurance' ? ($coverage['organisme'] ?: 'Assurance') : 'Sans assurance';
    }

    /** Clé de réponse d'une requête : pending, all, partial ou none. */
    public static function answerOf(array $r): string
    {
        return $r['response']['kind'] ?? 'pending';
    }

    /** « Amoxicilline 500 mg × 1, Paracétamol 1 g × 2 ». */
    public static function items(array $items): string
    {
        return implode(', ', array_map(fn ($i) => $i['n'].' × '.$i['q'], $items));
    }

    /** Total au comptoir d'une mise de côté. */
    public static function itemsTotal(array $items): int
    {
        return array_sum(array_map(fn ($i) => $i['q'] * ($i['unit_price'] ?? 0), $items));
    }
}
