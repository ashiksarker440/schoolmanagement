<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('results', function (Blueprint $table) {

            if (!Schema::hasColumn('results', 'written_marks')) {
                $table->decimal('written_marks', 8, 2)->default(0);
            }

            if (!Schema::hasColumn('results', 'mcq_marks')) {
                $table->decimal('mcq_marks', 8, 2)->default(0);
            }

            if (!Schema::hasColumn('results', 'practical_marks')) {
                $table->decimal('practical_marks', 8, 2)->default(0);
            }

        });
    }

    public function down(): void
    {
        Schema::table('results', function (Blueprint $table) {

            $columns = ['written_marks', 'mcq_marks', 'practical_marks'];

            foreach ($columns as $column) {
                if (Schema::hasColumn('results', $column)) {
                    $table->dropColumn($column);
                }
            }

        });
    }
};