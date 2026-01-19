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
        Schema::create('taftish_two', function (Blueprint $table) {
            $table->uuid('id')->primary();
            // FK: Proceeding & AC (ikkalasi ham UUID)
            $table->foreignUuid('proceeding_id')->constrained('proceedings')
                ->cascadeOnDelete();

            $table->foreignUuid('appeal_cassation_id')->constrained('appeal_cassations')
                ->cascadeOnDelete();

                // ======================
                // 1️⃣ 1-instansiya
                // ======================
                $table->date('decided_at');

                $table->foreignId('fi_instance_id')
                    ->nullable()
                    ->constrained('instances')
                    ->nullOnDelete();

                $table->foreignId('fi_reason_id')
                    ->nullable()
                    ->constrained('reasons')
                    ->nullOnDelete();

                // ======================
                // 2️⃣ Appelation
                // ======================
                $table->foreignId('ac_instance_id')
                    ->nullable()
                    ->constrained('instances')
                    ->nullOnDelete();

                $table->foreignId('ac_reason_id')
                    ->nullable()
                    ->constrained('reasons')
                    ->nullOnDelete();

                // ======================
                // 3️⃣ Taftish-1
                // ======================
                $table->foreignId('t1_instance_id')
                    ->nullable()
                    ->constrained('instances')
                    ->nullOnDelete();

                $table->foreignId('t1_reason_id')
                    ->nullable()
                    ->constrained('reasons')
                    ->nullOnDelete();



                // ======================
                // 4️⃣ Taftish-2 panel sudyalari
                // ======================


            $table->uuid('t2_judge_a_id')->nullable();
            $table->uuid('t2_judge_b_id')->nullable();
            $table->uuid('t2_judge_c_id')->nullable();


                $table->timestamps();

            // Bitta AC ga bitta Taftish-2 bo'lsin desangiz — unique, bo'lmasa olib tashlang

        });
    }


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('taftish_two');
    }
};
