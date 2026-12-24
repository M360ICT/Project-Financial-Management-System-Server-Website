<?php

namespace App\Providers;

use App\Models\AuditLog;
use App\Models\Expense;
use App\Models\ExpenseAttachment;
use App\Models\FundRequisition;
use App\Models\Project;
use App\Policies\AuditLogPolicy;
use App\Policies\ExpenseAttachmentPolicy;
use App\Policies\ExpensePolicy;
use App\Policies\FundRequisitionPolicy;
use App\Policies\ProjectPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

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
        Gate::policy(Project::class, ProjectPolicy::class);
        Gate::policy(ExpenseAttachment::class, ExpenseAttachmentPolicy::class);
        Gate::policy(AuditLog::class, AuditLogPolicy::class);
        Gate::policy(FundRequisition::class, FundRequisitionPolicy::class);
        Gate::policy(Expense::class, ExpensePolicy::class);
    }
}
