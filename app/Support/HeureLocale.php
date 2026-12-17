<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

class HeureLocale
{
    public static function lire(?string $saisie): ?Carbon
    {
        return filled($saisie) ? Carbon::parse($saisie, config('site.fuseau'))->utc() : null;
    }

    public static function pourChamp(?CarbonInterface $date): ?string
    {
        return self::locale($date)?->format('Y-m-d\TH:i');
    }

    public static function locale(?CarbonInterface $date): ?CarbonInterface
    {
        return $date?->copy()->setTimezone(config('site.fuseau'));
    }
}
