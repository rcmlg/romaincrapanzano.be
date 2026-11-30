<?php

namespace App\Enums;

enum Etat: string
{
    case Actif = 'actif';
    case StandBy = 'stand_by';
    case Abandonne = 'abandonne';
}
