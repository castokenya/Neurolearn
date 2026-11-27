<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exams', function (Blueprint $table) {
            $table->string('subject')->nullable()->after('title');
        });

        Schema::table('exam_questions', function (Blueprint $table) {
            $table->string('question_type')->default('mcq')->after('question_text');
            $table->longText('question_image')->nullable()->after('options');
        });
    }

    public function down(): void
    {
        Schema::table('exam_questions', function (Blueprint $table) {
            $table->dropColumn(['question_type', 'question_image']);
        });

        Schema::table('exams', function (Blueprint $table) {
            $table->dropColumn('subject');
        });
    }
};
