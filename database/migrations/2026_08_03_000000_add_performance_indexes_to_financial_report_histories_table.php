<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('financial_report_histories', function (Blueprint $table) {
            $table->index(['requested_at', 'id'], 'frh_requested_at_id_index');
            $table->index(['status', 'requested_at'], 'frh_status_requested_at_index');
            $table->index(['report_type', 'requested_at'], 'frh_report_type_requested_at_index');
            $table->index(['competence', 'requested_at'], 'frh_competence_requested_at_index');
        });
    }

    public function down(): void
    {
        Schema::table('financial_report_histories', function (Blueprint $table) {
            $table->dropIndex('frh_requested_at_id_index');
            $table->dropIndex('frh_status_requested_at_index');
            $table->dropIndex('frh_report_type_requested_at_index');
            $table->dropIndex('frh_competence_requested_at_index');
        });
    }
};
