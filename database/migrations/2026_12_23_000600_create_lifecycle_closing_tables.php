<?php

use App\Enums\AdditionalFundStatus;
use App\Enums\FundReturnStatus;
use App\Enums\PaymentMethod;
use App\Enums\SettlementStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('additional_fund_requests', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->string('request_number', 40)->unique();
            $table->foreignId('project_id')->constrained('projects')->restrictOnDelete();
            $table->foreignId('fund_requisition_id')->nullable()->constrained('fund_requisitions')->restrictOnDelete();
            $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
            $table->decimal('requested_amount', 15, 2);
            $table->decimal('approved_amount', 15, 2)->nullable();
            $table->text('justification');
            $table->enum('status', AdditionalFundStatus::values())->default(AdditionalFundStatus::Submitted->value);
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_notes')->nullable();
            $table->timestamps();

            $table->index(['project_id', 'status']);
        });

        Schema::create('fund_returns', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->string('return_number', 40)->unique();
            $table->foreignId('project_id')->constrained('projects')->restrictOnDelete();
            $table->foreignId('returned_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('received_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->decimal('amount', 15, 2);
            $table->enum('return_method', PaymentMethod::returnValues());
            $table->string('reference_number', 100)->nullable();
            $table->text('reason');
            $table->enum('status', FundReturnStatus::values())->default(FundReturnStatus::Initiated->value);
            $table->timestamp('returned_at');
            $table->timestamp('acknowledged_at')->nullable();
            $table->timestamps();

            $table->index(['project_id', 'status']);
        });

        Schema::create('project_settlements', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->string('settlement_number', 40)->unique();
            $table->foreignId('project_id')->unique()->constrained('projects')->restrictOnDelete();
            $table->foreignId('prepared_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->decimal('total_disbursed', 15, 2);
            $table->decimal('total_spent', 15, 2);
            $table->decimal('total_returned', 15, 2);
            $table->decimal('variance_amount', 15, 2);
            $table->enum('status', SettlementStatus::values())->default(SettlementStatus::Draft->value);
            $table->text('closing_notes')->nullable();
            $table->timestamp('settled_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_settlements');
        Schema::dropIfExists('fund_returns');
        Schema::dropIfExists('additional_fund_requests');
    }
};
