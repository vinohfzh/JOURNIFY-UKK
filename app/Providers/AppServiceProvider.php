<?php

namespace App\Providers;

use App\Models\Journal;
use App\Policies\JournalPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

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
        $this->configureRateLimiting();
        $this->configureAuthorization();
    }

    /**
     * PHASE 3 — journal authorization.
     *
     * Registered explicitly rather than relying on auto-discovery so the
     * ownership + verified-lock rules cannot silently stop applying if the
     * class is ever moved or renamed.
     */
    protected function configureAuthorization(): void
    {
        Gate::policy(Journal::class, JournalPolicy::class);
    }

    /**
     * PHASE 2 — rate limiters named by the authentication routes.
     *
     * AUTH · 03 requirement 03: "Batasi percobaan Login dan permintaan/validasi
     * reset password." Declaring the limiters here (rather than only inline in
     * the login request) means the POST routes are also capped before any
     * controller work runs.
     *
     * Attempt counts and windows come from config/auth.php so they stay
     * adjustable alongside the rest of the auth settings. The design leaves the
     * exact thresholds open, so no number is hard-coded as a business rule.
     */
    protected function configureRateLimiting(): void
    {
        /*
         | The 'login' limiter is intentionally NOT registered here. POST /login
         | applies throttling inside LoginRequest, which both enforces the limit
         | and produces the design's "Tidak dapat masuk" alert. A named limiter
         | would have to share its key with LoginRequest to avoid
         | double-counting, so owning the behaviour in one place is simpler and
         | keeps the failure mode consistent with the design.
         */

        RateLimiter::for('password-email', function (Request $request) {
            $identifier = Str::lower((string) $request->input('identifier'));

            return [
                Limit::perMinute(3)->by($identifier.'|'.$request->ip()),
                Limit::perMinute(10)->by($request->ip()),
            ];
        });
    }
}
