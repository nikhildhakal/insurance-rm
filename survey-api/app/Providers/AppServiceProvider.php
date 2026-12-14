<?php

namespace App\Providers;

use App\Events\NotificationStored;
use App\Observers\UserEmployeeObserver;
use Illuminate\Notifications\Events\NotificationSent;
use Illuminate\Support\Facades\Event;

use App\Models\User;
use App\Repositories\ClaimRepository;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(ClaimRepository::class);
        // Memoises hierarchy posts and today's absences for one request / job.
        $this->app->scoped(\App\Services\Hr\LeaveApproverResolver::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Push every stored notification to the recipient's open browser.
        Event::listen(function (NotificationSent $sent) {
            if ($sent->channel === 'database') {
                NotificationStored::dispatch((int) $sent->notifiable->getKey());
            }
        });

        // Mirror user soft-deletes/restores onto HR employee records.
        User::observe(UserEmployeeObserver::class);

        // Underwriting setup audit trail.
        foreach ([
            \App\Models\FieldOfficerTarget::class, \App\Models\Currency::class,
            \App\Models\CurrencyExchangeRate::class, \App\Models\FiscalYear::class,
            \App\Models\Quarter::class, \App\Models\ClasswiseVatSetting::class,
            \App\Models\CommissionTdsSetting::class, \App\Models\BranchProductLimit::class,
            \App\Models\LookupType::class, \App\Models\LookupValue::class,
            \App\Models\DepartmentLookupSetting::class, \App\Models\NumberingSetting::class,
        ] as $setupModel) {
            $setupModel::observe(\App\Observers\SetupHistoryObserver::class);
        }

        Gate::before(function ($user, $ability) {
            return $user->hasRole('super_admin') ? true : null;
        });
        Gate::define('viewPulse', fn(User $user) => $user->hasRole('super_admin'));
        ResetPassword::createUrlUsing(function ($notifiable, string $token) {
            $base = rtrim(config('app.frontend_url', env('FRONTEND_URL', 'http://localhost:5173')), '/');
            return $base . '/reset-password/' . $token . '?email=' . urlencode($notifiable->email);
        });
        Gate::define('viewLogViewer', function ($user = null) {
            return $user?->email === 'superadmindev@gmail.com';
        });

        if (config('app.env') === 'production') {
            URL::forceRootUrl(config('app.url'));
            URL::forceScheme('https');
        }
    }
}
