<?php

namespace App\Services;

use App\Enums\FundReturnStatus;
use App\Enums\ProjectStatus;
use App\Enums\RequisitionStatus;
use App\Models\Expense;
use App\Models\FundDisbursement;
use App\Models\FundRequisition;
use App\Models\FundReturn;
use App\Models\Project;
use App\Models\User;

class ProjectMetricsService
{
    /**
     * Compute project-level financial metrics using exact decimal arithmetic.
     *
     * Remaining Balance = Disbursed - Expensed - Returned
     *
     * @return array{
     *     total_budget: string,
     *     total_requisitioned: string,
     *     total_disbursed: string,
     *     total_expensed: string,
     *     total_returned: string,
     *     remaining_balance: string
     * }
     */
    public function forProject(Project $project): array
    {
        $totalBudget = $this->normalizeDecimal($project->allocated_budget);

        $totalRequisitioned = $this->sumDecimalColumn(
            FundRequisition::query()
                ->where('project_id', $project->id)
                ->whereNotIn('status', [RequisitionStatus::Cancelled->value, RequisitionStatus::Rejected->value])
                ->pluck('requested_amount')
        );

        $totalDisbursed = $this->sumDecimalColumn(
            FundDisbursement::query()
                ->where('project_id', $project->id)
                ->pluck('amount')
        );

        $totalExpensed = $this->sumDecimalColumn(
            Expense::query()
                ->where('project_id', $project->id)
                ->pluck('amount')
        );

        $totalReturned = $this->sumDecimalColumn(
            FundReturn::query()
                ->where('project_id', $project->id)
                ->where('status', '!=', FundReturnStatus::Rejected->value)
                ->pluck('amount')
        );

        $remainingBalance = bcsub(
            bcsub($totalDisbursed, $totalExpensed, 2),
            $totalReturned,
            2
        );

        return [
            'total_budget' => $totalBudget,
            'total_requisitioned' => $totalRequisitioned,
            'total_disbursed' => $totalDisbursed,
            'total_expensed' => $totalExpensed,
            'total_returned' => $totalReturned,
            'remaining_balance' => $remainingBalance,
        ];
    }

    /**
     * Compute role-aware and project-isolated financial metrics for a user.
     *
     * @return array{
     *     total_budget: string,
     *     total_requisitioned: string,
     *     total_disbursed: string,
     *     total_expensed: string,
     *     total_returned: string,
     *     remaining_balance: string,
     *     project_count: int,
     *     active_project_count: int,
     *     open_requisitions_count: int,
     *     expense_count: int
     * }
     */
    public function forUser(User $user): array
    {
        $projects = Project::query()->visibleTo($user)->get(['id', 'allocated_budget', 'status']);
        $projectIds = $projects->pluck('id')->all();

        $totalBudget = $this->sumDecimalColumn($projects->pluck('allocated_budget'));

        if ($projectIds === []) {
            return [
                'total_budget' => '0.00',
                'total_requisitioned' => '0.00',
                'total_disbursed' => '0.00',
                'total_expensed' => '0.00',
                'total_returned' => '0.00',
                'remaining_balance' => '0.00',
                'project_count' => 0,
                'active_project_count' => 0,
                'open_requisitions_count' => 0,
                'expense_count' => 0,
            ];
        }

        $totalRequisitioned = $this->sumDecimalColumn(
            FundRequisition::query()
                ->whereIn('project_id', $projectIds)
                ->whereNotIn('status', [RequisitionStatus::Cancelled->value, RequisitionStatus::Rejected->value])
                ->pluck('requested_amount')
        );

        $totalDisbursed = $this->sumDecimalColumn(
            FundDisbursement::query()
                ->whereIn('project_id', $projectIds)
                ->pluck('amount')
        );

        $expensesQuery = Expense::query()->whereIn('project_id', $projectIds);
        $totalExpensed = $this->sumDecimalColumn((clone $expensesQuery)->pluck('amount'));
        $expenseCount = (clone $expensesQuery)->count();

        $totalReturned = $this->sumDecimalColumn(
            FundReturn::query()
                ->whereIn('project_id', $projectIds)
                ->where('status', '!=', FundReturnStatus::Rejected->value)
                ->pluck('amount')
        );

        $remainingBalance = bcsub(
            bcsub($totalDisbursed, $totalExpensed, 2),
            $totalReturned,
            2
        );

        $activeProjectCount = $projects->filter(
            fn (Project $project): bool => $project->status === ProjectStatus::Active
        )->count();

        $openRequisitionsCount = FundRequisition::query()
            ->whereIn('project_id', $projectIds)
            ->whereIn('status', [
                RequisitionStatus::Draft->value,
                RequisitionStatus::Submitted->value,
                RequisitionStatus::UnderReview->value,
                RequisitionStatus::Approved->value,
            ])
            ->count();

        return [
            'total_budget' => $totalBudget,
            'total_requisitioned' => $totalRequisitioned,
            'total_disbursed' => $totalDisbursed,
            'total_expensed' => $totalExpensed,
            'total_returned' => $totalReturned,
            'remaining_balance' => $remainingBalance,
            'project_count' => $projects->count(),
            'active_project_count' => $activeProjectCount,
            'open_requisitions_count' => $openRequisitionsCount,
            'expense_count' => $expenseCount,
        ];
    }

    /**
     * @param  iterable<int|string, mixed>  $values
     */
    private function sumDecimalColumn(iterable $values): string
    {
        $sum = '0.00';

        foreach ($values as $value) {
            $sum = bcadd($sum, $this->normalizeDecimal($value), 2);
        }

        return $sum;
    }

    private function normalizeDecimal(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '0.00';
        }

        return bcadd((string) $value, '0', 2);
    }
}
