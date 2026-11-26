<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Add is_published + student_id FK to exams (for per-student exams)
        Schema::table('exams', function (Blueprint $table) {
            $table->boolean('is_published')->default(false)->after('class_id');
            $table->foreignId('student_id')->nullable()->constrained()->nullOnDelete()->after('class_id');
        });

        // Add answers & completed_at to results
        Schema::table('results', function (Blueprint $table) {
            $table->json('answers')->nullable()->after('score');
            $table->timestamp('completed_at')->nullable()->after('answers');
        });

        // Add date_of_birth & picture_pin to students
        Schema::table('students', function (Blueprint $table) {
            $table->date('date_of_birth')->nullable()->after('admission_number');
            $table->string('picture_pin')->nullable()->comment('e.g. star-rocket-cat')->change(); // already exists as visual_pin, add alias
        });

        // Gazette posts
        Schema::create('gazette_posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('category')->default('Story'); // Story, Poem, Chess Recap, Puzzle
            $table->text('content');
            $table->string('status')->default('pending'); // pending, published, rejected
            $table->timestamps();
        });

        // Club challenge hint steps
        Schema::create('club_challenges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('club_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('description');
            $table->string('challenge_type')->default('puzzle'); // puzzle, game, creative
            $table->text('rules_text')->nullable();
            $table->json('hint_steps')->nullable(); // ["Hint 1 text", "Hint 2 text", "Hint 3 text"]
            $table->string('correct_answer')->nullable();
            $table->integer('xp_reward')->default(20);
            $table->timestamps();
        });

        // Track per-student hint progress
        Schema::create('club_challenge_hints', function (Blueprint $table) {
            $table->id();
            $table->foreignId('club_challenge_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('hint_level')->default(1); // 1, 2, or 3
            $table->timestamps();
            $table->unique(['club_challenge_id', 'student_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('club_challenge_hints');
        Schema::dropIfExists('club_challenges');
        Schema::dropIfExists('gazette_posts');

        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn('date_of_birth');
        });

        Schema::table('results', function (Blueprint $table) {
            $table->dropColumn(['answers', 'completed_at']);
        });

        Schema::table('exams', function (Blueprint $table) {
            $table->dropForeign(['student_id']);
            $table->dropColumn(['is_published', 'student_id']);
        });
    }
};
