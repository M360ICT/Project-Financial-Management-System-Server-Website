<?php

use App\Http\Controllers\AdditionalFundRequestController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\ChangelogController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentAttachmentController;
use App\Http\Controllers\DocumentationController;
use App\Http\Controllers\ExpenseAttachmentController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\FinancialOverviewController;
use App\Http\Controllers\FundDisbursementController;
use App\Http\Controllers\FundRequisitionController;
use App\Http\Controllers\FundReturnController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProjectAssignmentController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ProjectSettlementController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\UserManagementController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function (Request $request) {
    return $request->user()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/projects', [ProjectController::class, 'index'])->name('projects.index');
    Route::get('/projects/{project}', [ProjectController::class, 'show'])->name('projects.show');

    Route::get('/requisitions', [FundRequisitionController::class, 'index'])->name('requisitions.index');
    Route::post('/projects/{project}/requisitions', [FundRequisitionController::class, 'store'])->name('projects.requisitions.store');
    Route::patch('/requisitions/{fundRequisition}', [FundRequisitionController::class, 'update'])->name('requisitions.update');
    Route::post('/requisitions/{fundRequisition}/submit', [FundRequisitionController::class, 'submit'])->name('requisitions.submit');
    Route::post('/requisitions/{fundRequisition}/cancel', [FundRequisitionController::class, 'cancel'])->name('requisitions.cancel');
    Route::post('/requisitions/{fundRequisition}/attachments', [FundRequisitionController::class, 'attachDocument'])->name('requisitions.attachments.store');

    Route::post('/projects/{project}/additional-funds', [AdditionalFundRequestController::class, 'store'])->name('projects.additional-funds.store');
    Route::post('/projects/{project}/returns', [FundReturnController::class, 'store'])->name('projects.returns.store');
    Route::post('/disbursements/{fundDisbursement}/confirm-received', [FundDisbursementController::class, 'confirmReceived'])
        ->name('disbursements.confirm-received');
    Route::get('/live-sync', function (\Illuminate\Http\Request $request) {
        $user = $request->user();
        $latestNotification = $user->notifications()->latest('id')->first();
        $latestAuditId = \App\Models\AuditLog::query()->max('id') ?? 0;

        return response()->json([
            'unread_count' => $user->unreadNotifications()->count(),
            'latest_notification_id' => $latestNotification?->id,
            'latest_audit_id' => (int) $latestAuditId,
        ]);
    })->name('live-sync');

    Route::middleware('role:admin')->group(function () {
        Route::get('/users', [UserManagementController::class, 'index'])->name('users.index');
        Route::post('/users', [UserManagementController::class, 'store'])->name('users.store');
        Route::patch('/users/{user}', [UserManagementController::class, 'update'])->name('users.update');
        Route::post('/users/{user}/toggle-active', [UserManagementController::class, 'toggleActive'])->name('users.toggle-active');
        Route::post('/requisitions/{fundRequisition}/review', [FundRequisitionController::class, 'review'])->name('requisitions.review');
        Route::post('/projects/{project}/disbursements', [FundDisbursementController::class, 'store'])->name('projects.disbursements.store');
        Route::post('/expenses/{expense}/verify', [ExpenseController::class, 'verify'])->name('expenses.verify');
        Route::post('/additional-funds/{additionalFundRequest}/review', [AdditionalFundRequestController::class, 'review'])->name('additional-funds.review');
        Route::post('/returns/{fundReturn}/review', [FundReturnController::class, 'review'])->name('returns.review');
        Route::post('/projects/{project}/settlement', [ProjectSettlementController::class, 'store'])->name('projects.settlement.store');
        Route::post('/projects', [ProjectController::class, 'store'])->name('projects.store');
        Route::patch('/projects/{project}', [ProjectController::class, 'update'])->name('projects.update');

        Route::post('/projects/{project}/assignments', [ProjectAssignmentController::class, 'store'])
            ->name('projects.assignments.store');
        Route::delete('/projects/{project}/assignments/{projectAssignment}', [ProjectAssignmentController::class, 'destroy'])
            ->scopeBindings()
            ->name('projects.assignments.destroy');
    });

    Route::get('/financial-overview', [FinancialOverviewController::class, 'index'])->name('financial.overview');
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export', [ReportController::class, 'export'])->name('reports.export');
    Route::get('/reports/pdf', [ReportController::class, 'downloadPdf'])->name('reports.pdf');

    Route::post('/projects/{project}/expenses', [ExpenseController::class, 'store'])->name('projects.expenses.store');
    Route::post('/expenses/{expense}/resubmit', [ExpenseController::class, 'resubmit'])->name('expenses.resubmit');
    Route::post('/projects/{project}/expenses/{expense}/attachments', [ExpenseAttachmentController::class, 'store'])
        ->scopeBindings()
        ->name('projects.expenses.attachments.store');
    Route::get('/attachments/{expenseAttachment}/download', [ExpenseAttachmentController::class, 'download'])
        ->name('attachments.download');
    Route::get('/document-attachments/{documentAttachment}/download', [DocumentAttachmentController::class, 'download'])
        ->name('document-attachments.download');

    Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');

    Route::post('/notifications/{id}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');

    Route::get('/documentation', [DocumentationController::class, 'index'])->name('documentation.index');
    Route::get('/changelog', [ChangelogController::class, 'index'])->name('changelog.index');

    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');
});
