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
        Schema::create('appeal_cassations', function (Blueprint $table) {
            $table->uuid('id')->primary();

            // Avval proceeding_id
            $table->foreignUuid('proceeding_id')
                ->constrained('proceedings')
                ->cascadeOnDelete();

            // So‘ng kind (after() shart emas)
            $table->enum('kind', ['appeal', 'cassation'])->default('appeal');

            $table->date('heard_at')->nullable();

            $table->foreignId('region_id')->nullable()
                ->constrained('regions')->nullOnDelete();

            $table->foreignId('reason_id')->nullable()
                ->constrained('reasons')->nullOnDelete();

            $table->foreignId('instance_id')->nullable()
                ->constrained('instances')->nullOnDelete();

            $table->foreignUuid('rapporteur_judge_id')->nullable()
                ->constrained('judges')->nullOnDelete();

            $table->foreignUuid('judge_a_id')->nullable()
                ->constrained('judges')->nullOnDelete();

            $table->foreignUuid('judge_b_id')->nullable()
                ->constrained('judges')->nullOnDelete();

            $table->foreignUuid('judge_c_id')->nullable()
                ->constrained('judges')->nullOnDelete();

            $table->enum('outcome', ['upheld', 'changed', 'canceled'])->nullable()->index();

            // Ball log
            $table->unsignedSmallInteger('applied_score')->default(0);

            $table->foreignUuid('applied_to_judge_id')->nullable()
                ->constrained('judges')->nullOnDelete();

            $table->foreignUuid('reverted_by_taftish_id')->nullable()
                ->constrained('proceedings')->nullOnDelete();

            $table->timestamps();

            // Har bir ish (proceeding) uchun faqat bitta "appeal" va bitta "cassation"
            $table->unique(['proceeding_id', 'kind']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('appeal_cassations');
    }
};
