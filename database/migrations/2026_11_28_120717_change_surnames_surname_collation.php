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
        Schema::table('surnames', function (Blueprint $table): void {
            $table->dropUnique('surnames_surname_unique');
            $table->string('surname')->collation('utf8mb4_bin')->change();
            $table->unique('surname', 'surnames_surname_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('surnames', function (Blueprint $table): void {
            $table->dropUnique('surnames_surname_unique');
            $table->string('surname')->collation('utf8mb4_unicode_ci')->change();
            $table->unique('surname', 'surnames_surname_unique');
        });
    }
};
