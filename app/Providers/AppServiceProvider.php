<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\Consulta;
use App\Models\Curso;
use App\Models\Material;
use App\Models\PreguntaBanco;
use App\Policies\ConsultaPolicy;
use App\Policies\CursoPolicy;
use App\Policies\MaterialPolicy;
use App\Policies\PreguntaBancoPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        Gate::policy(Curso::class, CursoPolicy::class);
        Gate::policy(Material::class, MaterialPolicy::class);
        Gate::policy(Consulta::class, ConsultaPolicy::class);
        Gate::policy(PreguntaBanco::class, PreguntaBancoPolicy::class);

        $this->configureRateLimiting();
    }

    private function configureRateLimiting(): void
    {
        RateLimiter::for('auth', fn (Request $request) => Limit::perMinute(5)->by($request->ip()));
        RateLimiter::for('consultas', fn (Request $request) => Limit::perMinute(10)->by((string) ($request->user()?->id ?? $request->ip())));
        RateLimiter::for('seguimiento', fn (Request $request) => Limit::perMinute(30)->by((string) ($request->user()?->id ?? $request->ip())));
        RateLimiter::for('banco-api', fn (Request $request) => Limit::perMinute(60)->by((string) ($request->user()?->id ?? $request->ip())));
        RateLimiter::for('laboratorio-ab', fn (Request $request) => Limit::perMinute(12)->by((string) ($request->user()?->id ?? $request->ip())));
        RateLimiter::for('diagnostico-ia', fn (Request $request) => Limit::perMinute(6)->by((string) ($request->user()?->id ?? $request->ip())));
        RateLimiter::for('perfil-password', fn (Request $request) => Limit::perMinute(5)->by((string) ($request->user()?->id ?? $request->ip())));
    }
}
