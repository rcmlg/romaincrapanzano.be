<?php

namespace App\Enums;

enum StatutCandidature: string
{
    case Envoyee = 'envoyee';
    case Examen = 'examen';
    case Acceptee = 'acceptee';
    case Refusee = 'refusee';
    case Retiree = 'retiree';

    public function estFinal(): bool
    {
        return in_array($this, [self::Acceptee, self::Refusee, self::Retiree], true);
    }
}
