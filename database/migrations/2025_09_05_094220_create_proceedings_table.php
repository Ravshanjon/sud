<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('proceedings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('judge_id');
            $table->foreign('judge_id')->references('id')->on('judges')->cascadeOnDelete();
            $table->date('issued_at');
            $table->string('auto_judge_name');
            $table->string('auto_court_name');
            $table->string('auto_court_specialty');
            $table->string('auto_court_type');
            $table->string('auto_position_category');
            $table->string('auto_region');
            $table->string('manual_number');
            $table->foreignId('type_of_decision_id')->nullable()->constrained('type_of_decisions')->cascadeOnDelete();
            $table->foreignId('job_category_id')->nullable()->constrained('job_categories')->cascadeOnDelete();
            $table->longText('parties');
            $table->longText('summary');
            $table->string('file');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('proceedings');
    }
};
