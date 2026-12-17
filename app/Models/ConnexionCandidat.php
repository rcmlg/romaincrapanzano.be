<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConnexionCandidat extends Model
{
    protected $table = 'connexions_candidat';

    protected $fillable = ['candidat_id', 'jeton_hash', 'expire_le'];

    protected function casts(): array
    {
        return ['expire_le' => 'datetime'];
    }

    public function candidat(): BelongsTo
    {
        return $this->belongsTo(Candidat::class);
    }
}
