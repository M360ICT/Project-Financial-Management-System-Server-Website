<?php

use App\Enums\RequisitionStatus;
use App\Enums\ReviewDecision;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fund_requisitions', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->string('requisition_number', 40)->unique();
            $table->foreignId('project_id')->constrained('projects')->restrictOnDelete();
            $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
            $table->string('title', 180);
            $table->text('purpose');
            $table->decimal('requested_amount', 15, 2);
            $table->decimal('approved_amount', 15, 2)->nullable();
            $table->date('needed_by_date')->nullable();
            $table->enum('status', RequisitionStatus::values())->default(RequisitionStatus::Submitted->value);
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();

            $table->index(['project_id', 'status']);
            $table->index('requested_by');
        });

        Schema::create('fund_requisition_items', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->foreignId('fund_requisition_id')->constrained('fund_requisitions')->cascadeOnDelete();
            $table->string('category', 100);
            $table->string('description', 255);
            $table->decimal('quantity', 10, 2)->default(1.00);
            $table->decimal('unit_cost', 15, 2);
            $table->decimal('total_amount', 15, 2);
            $table->timestamps();
        });

        Schema::create('requisition_reviews', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->foreignId('fund_requisition_id')->constrained('fund_requisitions')->cascadeOnDelete();
            $table->foreignId('reviewer_id')->constrained('users')->restrictOnDelete();
            $table->enum('decision', ReviewDecision::values());
            $table->decimal('approved_amount', 15, 2)->nullable();
            $table->text('remarks')->nullable();
            $table->timestamp('reviewed_at');
            $table->timestamps();

            $table->index(['fund_requisition_id', 'reviewed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('requisition_reviews');
        Schema::dropIfExists('fund_requisition_items');
        Schema::dropIfExists('fund_requisitions');
    }
};
