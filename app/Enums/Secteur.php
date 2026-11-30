<?php

namespace App\Enums;

enum Secteur: string
{
    case Emploi = 'emploi';
    case Evenementiel = 'evenementiel';
    case Alimentation = 'alimentation';
    case Immobilier = 'immobilier';
    case Mobilite = 'mobilite';
    case JeuVideo = 'jeu_video';
    case Citoyen = 'citoyen';
    case Numerique = 'numerique';
    case Autre = 'autre';

    public function icone(): string
    {
        return $this->value;
    }
}
