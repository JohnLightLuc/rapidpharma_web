<?php

namespace App\Api;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

class ApiServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Auth::provider('api', fn ($app) => $app->make(ApiUserProvider::class));

        // Dates ISO de l'API : @jour($date), @jourheure($date), @heure($date), « — » si la date est vide.
        Blade::directive('jour', fn ($date) => "<?php echo \\App\\Api\\ApiServiceProvider::format({$date}, 'd/m/Y'); ?>");
        Blade::directive('jourheure', fn ($date) => "<?php echo \\App\\Api\\ApiServiceProvider::format({$date}, 'd/m/Y H:i'); ?>");
        Blade::directive('heure', fn ($date) => "<?php echo \\App\\Api\\ApiServiceProvider::format({$date}, 'd/m H:i'); ?>");
        // Montant en FCFA : @money(3200) → « 3 200 F ». Durée en secondes : @duree(95) → « 1 min 35 s ».
        Blade::directive('money', fn ($amount) => "<?php echo e(\\App\\Api\\ApiServiceProvider::money({$amount})); ?>");
        Blade::directive('duree', fn ($seconds) => "<?php echo \\App\\Api\\ApiServiceProvider::duration({$seconds}); ?>");
    }

    public static function format(?string $date, string $format): string
    {
        return $date ? Carbon::parse($date)->setTimezone(config('app.timezone'))->format($format) : '—';
    }

    public static function money(?int $amount): string
    {
        return $amount === null ? '—' : number_format($amount, 0, ',', ' ').' F';
    }

    public static function duration(?int $seconds): string
    {
        return match (true) {
            $seconds === null => '—',
            $seconds < 60 => "{$seconds} s",
            default => intdiv($seconds, 60).' min '.str_pad((string) ($seconds % 60), 2, '0', STR_PAD_LEFT).' s',
        };
    }
}
