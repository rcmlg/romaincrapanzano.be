<?php

namespace App\Enums;

enum TypeOffre: string
{
    case Benevolat = 'benevolat';
    case Stage = 'stage';
    case JobEtudiant = 'job_etudiant';
    case Freelance = 'freelance';
    case Cdd = 'cdd';
    case Cdi = 'cdi';

    public function estRemunere(): bool
    {
        return $this !== self::Benevolat;
    }
}
