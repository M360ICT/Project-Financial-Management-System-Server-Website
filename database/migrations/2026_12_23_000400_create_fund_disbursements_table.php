<?php

use App\Enums\PaymentMethod;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fund_disbursements', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->string('disbursement_number', 40)->unique();
            $table->foreignId('project_id')->constrained('projects')->restrictOnDelete();
            $table->foreignId('fund_requisition_id')->nullable()->constrained('fund_requisitions')->restrictOnDelete();
            $table->foreignId('disbursed_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('recipient_user_id')->constrained('users')->restrictOnDelete();
            $table->decimal('amount', 15, 2);
            $table->enum('payment_method', PaymentMethod::values());
            $table->string('reference_number', 100)->nullable();
            $table->timestamp('disbursed_at');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['project_id', 'disbursed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fund_disbursements');
    }
};
