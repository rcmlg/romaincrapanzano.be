<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MessageCandidature extends Model
{
    protected $table = 'messages_candidature';

    protected $fillable = ['candidature_id', 'user_id', 'du_candidat', 'contenu', 'lu_le'];

    protected function casts(): array
    {
        return [
            'du_candidat' => 'boolean',
            'lu_le' => 'datetime',
        ];
    }

    public function candidature(): BelongsTo
    {
        return $this->belongsTo(Candidature::class);
    }

    public function auteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
