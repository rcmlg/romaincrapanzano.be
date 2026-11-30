<?php

namespace App\Providers;

use App\Models\User;
use App\Support\Seo;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(Seo::class);
    }

    public function boot(): void
    {
        $this->configureDefaults();

        Relation::enforceMorphMap(['user' => User::class]);

        Gate::before(fn (User $user) => $user->hasRole('admin') ? true : null);

        $this->ignorerViteArrete();
    }

    protected function ignorerViteArrete(): void
    {
        $hot = public_path('hot');

        if (! $this->app->isLocal() || $this->app->runningInConsole() || ! is_file($hot)) {
            return;
        }

        $url = parse_url(trim((string) file_get_contents($hot)));
        $connexion = @fsockopen('tcp://'.($url['host'] ?? '127.0.0.1'), $url['port'] ?? 5173, $code, $erreur, 0.3);

        if ($connexion) {
            fclose($connexion);

            return;
        }

        Vite::useHotFile(storage_path('framework/vite.hot.inactif'));
    }

    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
