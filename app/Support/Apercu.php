<?php

namespace App\Support;

use Illuminate\Http\Request;

class Apercu
{
    public const CLE_SESSION = 'apercu';

    public static function actif(?Request $request = null): bool
    {
        $request ??= request();

        return $request->hasSession()
            && $request->session()->get(self::CLE_SESSION) === true
            && (bool) $request->user()?->can('projets.voir');
    }
}
