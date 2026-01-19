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
        Schema::table('score_activity', function (Blueprint $table) {
            $table->uuid('judge_id')->nullable()->after('proceeding_id');
            $table->foreign('judge_id')->references('id')->on('judges')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('score_activity', function (Blueprint $table) {
            //
        });
    }
};
