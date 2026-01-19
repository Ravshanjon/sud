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
        Schema::create('taftish_ones', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->foreignUuid('proceeding_id')
                ->constrained('proceedings')
                ->cascadeOnDelete();

            $table->foreignUuid('appeal_cassation_id')->constrained('appeal_cassations')->cascadeOnDelete();

            $table->foreignId('fi_instance_id')->nullable()->index();
            $table->foreign('fi_instance_id', 'ta1_fi_instance_fk')
                ->references('id')->on('instances')->nullOnDelete();

            $table->foreignId('fi_reason_id')->nullable()->index();
            $table->foreign('fi_reason_id', 'ta1_fi_reason_fk')
                ->references('id')->on('reasons')->nullOnDelete();

            $table->integer('fi_refund_score')->default(0);

            $table->integer('ac_penal_rapporteur')->default(0);
            $table->integer('ac_penal_b')->default(0);
            $table->integer('ac_penal_c')->default(0);

            $table->foreignId('ac_instance_id')->nullable()->index();
            $table->foreign('ac_instance_id', 'ta1_ac_instance_fk')
                ->references('id')->on('instances')->nullOnDelete();

            $table->foreignId('ac_reason_id')->nullable()->index();
            $table->foreign('ac_reason_id', 'ta1_ac_reason_fk')
                ->references('id')->on('reasons')->nullOnDelete();

            $table->date('decided_at')->nullable();
            $table->string('file_path')->nullable();

            $table->string('t1_applied_score_preview')->nullable();

            $table->foreignUuid('ac_judge_a_id')->nullable()->index();
            $table->foreign('ac_judge_a_id', 'ta1_ac_judge_a_fk')
                ->references('id')->on('judges')->nullOnDelete();

            $table->foreignUuid('ac_judge_b_id')->nullable()->index();
            $table->foreign('ac_judge_b_id', 'ta1_ac_judge_b_fk')
                ->references('id')->on('judges')->nullOnDelete();

            $table->foreignUuid('ac_judge_c_id')->nullable()->index();
            $table->foreign('ac_judge_c_id', 'ta1_ac_judge_c_fk')
                ->references('id')->on('judges')->nullOnDelete();

            $table->foreignUuid('ac_rapporteur_judge_id')->nullable()->index();
            $table->foreign('ac_rapporteur_judge_id', 'ta1_ac_rapporteur_fk')
                ->references('id')->on('judges')->nullOnDelete();

            $table->foreignUuid('judge_a_id')->nullable()->index();
            $table->foreign('judge_a_id', 'ta1_panel_judge_a_fk')
                ->references('id')->on('judges')->nullOnDelete();

            $table->foreignUuid('judge_b_id')->nullable()->index();
            $table->foreign('judge_b_id', 'ta1_panel_judge_b_fk')
                ->references('id')->on('judges')->nullOnDelete();

            $table->foreignUuid('judge_c_id')->nullable()->index();
            $table->foreign('judge_c_id', 'ta1_panel_judge_c_fk')
                ->references('id')->on('judges')->nullOnDelete();

            $table->foreignUuid('rapporteur_judge_id')->nullable()->index();
            $table->foreign('rapporteur_judge_id', 'ta1_panel_rapporteur_fk')
                ->references('id')->on('judges')->nullOnDelete();

            $table->timestamps();

            $table->unique('appeal_cassation_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('taftish_one');
    }
};
