<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('financial_report_histories', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('report_type');
            $table->string('report_name');
            $table->string('competence', 7);
            $table->date('validation_date');
            $table->string('status', 20)->index();
            $table->unsignedBigInteger('requested_by')->nullable()->index();
            $table->dateTime('requested_at')->index();
            $table->dateTime('started_at')->nullable();
            $table->dateTime('finished_at')->nullable();
            $table->string('file_name')->nullable();
            $table->string('file_path')->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->unsignedInteger('total_records')->nullable();
            $table->text('error_message')->nullable();
            $table->json('parameters');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('financial_report_histories');
    }
};
