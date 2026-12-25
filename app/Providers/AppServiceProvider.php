<?php

namespace App\Providers;

use App\Models\Document;
use App\Models\JournalEntry;
use App\Models\LegalCase;
use App\Models\User;
use App\Policies\CasePolicy;
use App\Policies\DocumentPolicy;
use App\Policies\JournalEntryPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::policy(LegalCase::class, CasePolicy::class);
        Gate::policy(Document::class, DocumentPolicy::class);
        Gate::policy(JournalEntry::class, JournalEntryPolicy::class);

        Gate::define('view-all-cases', fn (User $user) => $user->canViewAllCases());
        Gate::define('access-other-lawyer-data', fn (User $user) => $user->canAccessOtherLawyers());
        Gate::define('post-accounting', fn (User $user) => $user->hasPermission('accounting.post'));
        Gate::define('export-data', fn (User $user) => $user->hasAnyPermission(['dashboard.export', 'cases.export', 'accounting.export', 'reports.export']));
        Gate::define('print-reports', fn (User $user) => $user->hasPermission('reports.print'));
        Gate::define('manage-users', fn (User $user) => $user->hasPermission('users.manage'));

        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(300)->by($request->user()?->id ?: $request->ip());
        });
        RateLimiter::for('auth', function (Request $request) {
            return Limit::perMinute(15)->by($request->ip());
        });
    }
}
