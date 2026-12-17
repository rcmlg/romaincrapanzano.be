<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Candidat extends Model
{
    protected $fillable = ['email', 'nom', 'langue'];

    protected $hidden = ['lien_hash', 'code_hash'];

    protected function casts(): array
    {
        return [
            'code_expire_le' => 'datetime',
            'code_essais' => 'integer',
        ];
    }

    public function candidatures(): HasMany
    {
        return $this->hasMany(Candidature::class)->latest();
    }

    public function connexions(): HasMany
    {
        return $this->hasMany(ConnexionCandidat::class);
    }

    public static function normaliserEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }
}
