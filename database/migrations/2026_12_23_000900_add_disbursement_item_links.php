<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fund_requisition_items', function (Blueprint $table) {
            $table->boolean('is_disbursed')->default(false)->after('total_amount');
        });

        Schema::table('fund_disbursements', function (Blueprint $table) {
            $table->json('fund_requisition_item_ids')->nullable()->after('fund_requisition_id');
        });
    }

    public function down(): void
    {
        Schema::table('fund_disbursements', function (Blueprint $table) {
            $table->dropColumn('fund_requisition_item_ids');
        });

        Schema::table('fund_requisition_items', function (Blueprint $table) {
            $table->dropColumn('is_disbursed');
        });
    }
};
