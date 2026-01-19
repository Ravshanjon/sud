<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('taftish_presidencies', function (Blueprint $table) {
            $table->uuid('id')->primary();

            // =========================
            // ASOSIY BOG‘LANISHLAR
            // =========================
            $table->foreignUuid('proceeding_id')
                ->constrained('proceedings')
                ->cascadeOnDelete();

            $table->foreignUuid('appeal_cassation_id')
                ->constrained('appeal_cassations')
                ->cascadeOnDelete();

            $table->unique('appeal_cassation_id');

            $table->foreignUuid('taftish_two_id')
                ->nullable()
                ->constrained('taftish_two')
                ->nullOnDelete();

            // =========================
            // RAYOSAT SUDYASI (1 TA)
            // =========================
            $table->foreignUuid('judge_id')->nullable()->index();
            $table->foreign('judge_id')
                ->references('id')->on('judges')
                ->nullOnDelete();

            // =========================
            // FI (1-instansiya)
            // =========================
            $table->foreignId('fi_instance_id')->nullable()->index();
            $table->foreign('fi_instance_id')
                ->references('id')->on('instances')
                ->nullOnDelete();

            $table->foreignId('fi_reason_id')->nullable()->index();
            $table->foreign('fi_reason_id')
                ->references('id')->on('reasons')
                ->nullOnDelete();

            // =========================
            // AC (Appeal / Cassation)
            // =========================
            $table->foreignId('ac_instance_id')->nullable()->index();
            $table->foreign('ac_instance_id')
                ->references('id')->on('instances')
                ->nullOnDelete();

            $table->foreignId('ac_reason_id')->nullable()->index();
            $table->foreign('ac_reason_id')
                ->references('id')->on('reasons')
                ->nullOnDelete();

            // =========================
            // T1 (Taftish-1)
            // =========================
            $table->foreignId('t1_instance_id')->nullable()->index();
            $table->foreign('t1_instance_id')
                ->references('id')->on('instances')
                ->nullOnDelete();

            $table->foreignId('t1_reason_id')->nullable()->index();
            $table->foreign('t1_reason_id')
                ->references('id')->on('reasons')
                ->nullOnDelete();

            // =========================
            // T2 (Taftish-2)
            // =========================
            $table->foreignId('t2_instance_id')->nullable()->index();
            $table->foreign('t2_instance_id')
                ->references('id')->on('instances')
                ->nullOnDelete();

            $table->foreignId('t2_reason_id')->nullable()->index();
            $table->foreign('t2_reason_id')
                ->references('id')->on('reasons')
                ->nullOnDelete();

            // =========================
            // BALLAR (ixtiyoriy)
            // =========================
            $table->integer('ac_applied_score')->default(0);
            $table->integer('fi_refund_score')->default(0);

            // =========================
            // SANA VA FAYL
            // =========================
            $table->date('presidencies_decided_at')->nullable()->index();
            $table->string('file_path')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('taftish_presidency');
    }
};
