<?php

namespace App\Enums;

enum PeriodeSalaire: string
{
    case Heure = 'heure';
    case Jour = 'jour';
    case Mois = 'mois';
    case An = 'an';
    case Mission = 'mission';
}
