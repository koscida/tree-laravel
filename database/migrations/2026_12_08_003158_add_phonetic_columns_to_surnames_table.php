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
        Schema::table('surnames', function (Blueprint $table) {
            // Store phonetic keys for surname matching (metaphone/soundex).
            if (! Schema::hasColumn('surnames', 'metaphone')) {
                $table->string('metaphone')->nullable()->after('surname');
            }

            if (! Schema::hasColumn('surnames', 'soundex')) {
                $table->string('soundex')->nullable()->after('metaphone');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('surnames', function (Blueprint $table) {
            $columns = array_values(array_filter([
                Schema::hasColumn('surnames', 'metaphone') ? 'metaphone' : null,
                Schema::hasColumn('surnames', 'soundex') ? 'soundex' : null,
            ]));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
