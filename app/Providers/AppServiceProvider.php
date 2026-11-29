<?php

namespace App\Providers;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureRoutes();
        $this->configureAuthorization();
        $this->configureRateLimiting();
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        // Lempar error bila ada lazy loading (N+1) di luar production.
        Model::preventLazyLoading(! app()->isProduction());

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

    /**
     * URL resource berbahasa Indonesia: /resep/buat dan /resep/{slug}/ubah
     * (bawaan Laravel: /create dan /edit).
     */
    protected function configureRoutes(): void
    {
        Route::resourceVerbs([
            'create' => 'buat',
            'edit' => 'ubah',
        ]);
    }

    /**
     * Gate "admin": dipakai di middleware can:admin dan @can('admin') di Blade.
     */
    protected function configureAuthorization(): void
    {
        Gate::define('admin', fn (User $user): bool => $user->isAdmin());
    }

    /**
     * Batas jumlah request per menit.
     * Rate limit login sudah diatur oleh Fortify (FortifyServiceProvider).
     */
    protected function configureRateLimiting(): void
    {
        // Maksimal 5 ulasan per menit per user.
        RateLimiter::for('reviews', fn (Request $request): Limit => Limit::perMinute(5)
            ->by((string) ($request->user()->id ?? $request->ip()))
            ->response(fn () => back()->with('toast', [
                'type' => 'error',
                'message' => 'Terlalu banyak ulasan. Coba lagi sebentar lagi, ya.',
            ])));

        // Maksimal 30 klik favorit per menit per user (mencegah spam klik).
        RateLimiter::for('favorites', fn (Request $request): Limit => Limit::perMinute(30)
            ->by((string) ($request->user()->id ?? $request->ip())));
    }
}
