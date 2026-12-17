<?php

namespace App\Enums;

enum StatutFormulaire: string
{
    case Brouillon = 'brouillon';
    case Publie = 'publie';
    case Ferme = 'ferme';
}
