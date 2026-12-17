<?php

namespace App\Support\Recrutement;

use App\Mail\CodeAccesCandidat;
use App\Mail\LienDossierCandidat;
use App\Models\Candidat;
use App\Models\ConnexionCandidat;
use App\Support\Localisation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class AccesCandidat
{
    public static function nomCookie(): string
    {
        return config('site.candidat.cookie');
    }

    public static function actuel(Request $request): ?Candidat
    {
        if ($request->attributes->has('candidat')) {
            return $request->attributes->get('candidat');
        }

        $candidat = null;
        $valeur = $request->cookie(self::nomCookie());

        if (is_string($valeur) && str_contains($valeur, '|')) {
            [$id, $jeton] = explode('|', $valeur, 2);

            $connexion = ConnexionCandidat::query()
                ->with('candidat')
                ->where('jeton_hash', self::empreinte($jeton))
                ->where('expire_le', '>', now())
                ->first();

            if ($connexion && (string) $connexion->candidat_id === $id) {
                $candidat = $connexion->candidat;
            }
        }

        $request->attributes->set('candidat', $candidat);

        return $candidat;
    }

    public static function connecter(Request $request, Candidat $candidat): void
    {
        $jeton = Str::random(64);
        $jours = (int) config('site.candidat.duree_jours');

        $candidat->connexions()->where('expire_le', '<=', now())->delete();
        $candidat->connexions()->create([
            'jeton_hash' => self::empreinte($jeton),
            'expire_le' => now()->addDays($jours),
        ]);

        Cookie::queue(Cookie::make(self::nomCookie(), "{$candidat->id}|{$jeton}", $jours * 24 * 60, null, null, $request->isSecure(), true, false, 'lax'));
        $request->attributes->set('candidat', $candidat);
    }

    public static function deconnecter(Request $request, bool $partout = false): void
    {
        $candidat = self::actuel($request);
        $valeur = (string) $request->cookie(self::nomCookie());

        if ($candidat && $partout) {
            $candidat->connexions()->delete();
        } elseif (str_contains($valeur, '|')) {
            ConnexionCandidat::where('jeton_hash', self::empreinte(explode('|', $valeur, 2)[1]))->delete();
        }

        Cookie::queue(Cookie::forget(self::nomCookie()));
        $request->attributes->set('candidat', null);
    }

    public static function envoyerCode(Candidat $candidat): void
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $candidat->forceFill([
            'code_hash' => self::empreinte($code),
            'code_expire_le' => now()->addMinutes((int) config('site.candidat.code_minutes')),
            'code_essais' => 0,
        ])->save();

        Mail::to($candidat->email)->locale($candidat->langue)->send(new CodeAccesCandidat($candidat, $code));
    }

    public static function verifierCode(string $email, string $code): ?Candidat
    {
        $candidat = Candidat::where('email', Candidat::normaliserEmail($email))->first();

        if (! $candidat || ! $candidat->code_hash || ! $candidat->code_expire_le?->isFuture()) {
            return null;
        }

        if ($candidat->code_essais >= (int) config('site.candidat.code_essais')) {
            $candidat->forceFill(['code_hash' => null, 'code_expire_le' => null])->save();

            return null;
        }

        $candidat->increment('code_essais');

        if (! hash_equals($candidat->code_hash, self::empreinte(preg_replace('/\D/', '', $code)))) {
            return null;
        }

        $candidat->forceFill(['code_hash' => null, 'code_expire_le' => null, 'code_essais' => 0])->save();

        return $candidat;
    }

    public static function envoyerLien(Candidat $candidat, bool $confirmation = false): void
    {
        $jeton = Str::random(48);
        $candidat->forceFill(['lien_hash' => self::empreinte($jeton)])->save();

        $url = Localisation::url('candidat.ouvrir', ['jeton' => $jeton], $candidat->langue);

        Mail::to($candidat->email)->locale($candidat->langue)->send(new LienDossierCandidat($candidat, $url, $confirmation));
    }

    public static function parLien(string $jeton): ?Candidat
    {
        return strlen($jeton) === 48 ? Candidat::where('lien_hash', self::empreinte($jeton))->first() : null;
    }

    public static function empreinte(string $valeur): string
    {
        return hash_hmac('sha256', $valeur, (string) config('app.key'));
    }
}
