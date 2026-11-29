<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exam_subjects', function (Blueprint $table) {
            $table->decimal('retained_marks', 5, 2)->default(0)->after('subject_id');
            $table->decimal('mcq_marks', 5, 2)->default(0)->after('retained_marks');
            $table->decimal('practical_marks', 5, 2)->nullable()->after('mcq_marks');
        });
    }

    public function down(): void
    {
        Schema::table('exam_subjects', function (Blueprint $table) {
            $table->dropColumn(['retained_marks', 'mcq_marks', 'practical_marks']);
        });
    }
};
