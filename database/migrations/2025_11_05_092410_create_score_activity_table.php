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
        Schema::create('score_activity', function (Blueprint $table) {
            $table->uuid('id')->primary();
            // Qaysi proceeding uchun
            $table->uuid('proceeding_id');
            // Bosqich: AC (apel/kass), Taftish-1/2, Rayosat
            $table->enum('stage', [
                'ac',
                'ac_cassation',

                't1',
                't1_ac_panel',

                't2',
                't2_ac_panel',
                't1_t2_ac_panel',


                'pres',
                'pres_ac_panel',
                'pres_t1_ac_panel',
                'pres_t2_ac_panel',
            ]);
            // O'zgarish miqdori: +/-
            $table->decimal('delta', 8, 2)->default(0);
            // Ixtiyoriy audit
            $table->uuid('actor_id')->nullable();   // kim kiritgan bo'lsa (users.id yoki staff.id)
            $table->string('note', 500)->nullable();
            $table->json('meta')->nullable();       // masalan: reason_id, instance_id, old_values, h.k.
            // FK va indekslar
            $table->foreign('proceeding_id')
                ->references('id')
                ->on('proceedings')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            // Har bir proceeding uchun har bir stage faqat 1 marta (idempotentlik)
            $table->index(['proceeding_id', 'stage'], 'score_activity_stage_idx');
            $table->boolean('is_refund')->default(false);
            $table->uuid('refund_of')->nullable();
            // Tezkor qidiruvlar
            $table->index(['stage', 'created_at'], 'score_activity_stage_created_idx');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('score_activity');
    }
};
