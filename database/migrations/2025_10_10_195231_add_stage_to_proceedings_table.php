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
        Schema::table('proceedings', function (Blueprint $table) {
            // enum yoki string – ikkalasi ham bo‘ladi. String qulayroq:
            $table->string('stage', 32)->default('first')->after('issued_at')->index();

            // Agar zanjirni ishlatadigan bo‘lsangiz, parentni ham qo‘shish foydali:
            if (!Schema::hasColumn('proceedings', 'parent_proceeding_id')) {
                $table->uuid('parent_proceeding_id')->nullable()->after('id');
                $table->foreign('parent_proceeding_id')->references('id')->on('proceedings')->nullOnDelete();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('proceedings', function (Blueprint $table) {
            if (Schema::hasColumn('proceedings', 'parent_proceeding_id')) {
                $table->dropForeign(['parent_proceeding_id']);
                $table->dropColumn('parent_proceeding_id');
            }
            $table->dropColumn('stage');
        });
    }
};
