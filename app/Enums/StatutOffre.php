<?php

namespace App\Enums;

enum StatutOffre: string
{
    case Brouillon = 'brouillon';
    case Ouverte = 'ouverte';
    case Fermee = 'fermee';
}
