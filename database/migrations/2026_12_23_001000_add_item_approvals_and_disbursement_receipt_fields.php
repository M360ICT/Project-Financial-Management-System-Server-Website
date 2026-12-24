<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fund_requisition_items', function (Blueprint $table) {
            $table->decimal('approved_amount', 15, 2)->nullable()->after('total_amount');
            $table->string('item_status', 30)->default('pending')->after('approved_amount');
        });

        Schema::table('fund_disbursements', function (Blueprint $table) {
            $table->json('payment_details')->nullable()->after('reference_number');
            $table->foreignId('received_by')->nullable()->after('recipient_user_id')->constrained('users')->nullOnDelete();
            $table->timestamp('received_at')->nullable()->after('disbursed_at');
        });
    }

    public function down(): void
    {
        Schema::table('fund_disbursements', function (Blueprint $table) {
            $table->dropConstrainedForeignId('received_by');
            $table->dropColumn(['payment_details', 'received_at']);
        });

        Schema::table('fund_requisition_items', function (Blueprint $table) {
            $table->dropColumn(['approved_amount', 'item_status']);
        });
    }
};
