<?php

namespace App\Jobs;

use App\Models\Projet;
use App\Services\ImagesPartage;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class GenererImagesPartage implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public int $timeout = 300;

    public bool $deleteWhenMissingModels = true;

    public function __construct(public Projet $projet) {}

    public function uniqueId(): string
    {
        return (string) $this->projet->id;
    }

    public function handle(ImagesPartage $images): void
    {
        $images->generer($this->projet);
    }
}
