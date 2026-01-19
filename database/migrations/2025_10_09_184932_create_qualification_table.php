<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('qualification', function (Blueprint $table) {
            $table->id();
            $table->uuid('judge_id')->nullable();
            $table->foreign('judge_id')->references('id')->on('judges')->cascadeOnDelete();
            $table->foreignId('qualification_names_id')->constrained('qualification_names')->cascadeOnDelete('cascade');
            $table->dateTime('date')->nullable();
            $table->dateTime('counter')->nullable();
            $table->string('file');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('qualification');
    }
};
