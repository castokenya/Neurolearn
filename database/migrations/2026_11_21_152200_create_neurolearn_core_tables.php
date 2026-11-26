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
        // 1. Classes / Support Tiers
        Schema::create('school_classes', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // e.g., "Sensory Foundation A", "STEM Deep-Dive B"
            $table->string('support_tier')->default('Inclusive'); // High-Support, Moderate, Twice-Exceptional (2e)
            $table->foreignId('teacher_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // 2. Students (Cognitive, Sensory & Accessibility Profiles)
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('class_id')->nullable()->constrained('school_classes')->nullOnDelete();
            $table->string('admission_number')->unique();
            $table->string('learning_track')->default('balanced'); // high_challenge_2e, visual_step_by_step, audio_guided
            $table->string('accessibility_mode')->default('calm'); // calm, high_contrast, screen_reader, visual_pin
            $table->string('visual_pin')->nullable(); // e.g., "star-rocket-cat"
            $table->boolean('audio_narration')->default(false);
            $table->json('sensory_preferences')->nullable(); // {"sound_sensitivity": "high", "prefers_literal": true}
            $table->integer('points')->default(0);
            $table->integer('streak_days')->default(1);
            $table->timestamps();
        });

        // 3. Initial Cognitive & Capability Assessments (Locked Popup Modal)
        Schema::create('iq_assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->integer('iq_score');
            $table->json('cognitive_breakdown'); // {"logic": 100, "math": 100, "verbal": 50, "spatial": 100}
            $table->string('ai_recommended_track')->nullable();
            $table->timestamps();
        });

        // 4. Individualized Education Plan (IEP) Milestones
        Schema::create('iep_milestones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->string('domain'); // Communication, Executive Function, Sensory Regulation, Academics
            $table->string('goal_title');
            $table->integer('progress_percent')->default(0);
            $table->string('status')->default('in_progress'); // in_progress, achieved
            $table->timestamps();
        });

        // 5. Teacher-to-Parent Daily Response Pulses & Messaging
        Schema::create('student_progress_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('teacher_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('mood_status'); // Calm & Focused, Energetic, Needed Sensory Break, Overwhelmed
            $table->string('learning_response'); // Thriving with Visuals, Solo Deep-Focus, Audio Guided, 1-on-1 Support
            $table->text('teacher_note');
            $table->text('parent_reply')->nullable();
            $table->timestamp('parent_replied_at')->nullable();
            $table->timestamps();
        });

        // 6. Attendance & Sensory Bandwidth Check-ins
        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->string('status')->default('present'); // present, absent, sensory_rest
            $table->string('energy_battery')->default('100%'); // 100%, 60%, low_battery
            $table->timestamps();
        });

        // 7. Exams & Results
        Schema::create('exams', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('literal_instructions')->nullable(); // Clear, ambiguity-free rubric
            $table->foreignId('class_id')->nullable()->constrained('school_classes')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->integer('score');
            $table->timestamps();
        });

        // 8. Special-Interest Clubs & Journalism Hub
        Schema::create('clubs', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('category')->default('STEM');
            $table->text('description');
            $table->string('meeting_schedule')->nullable();
            $table->string('icon')->default('bi-people-fill');
            $table->integer('xp_bonus')->default(25);
            $table->timestamps();
        });

        Schema::create('club_student', function (Blueprint $table) {
            $table->id();
            $table->foreignId('club_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('role')->default('Member');
            $table->timestamps();
            $table->unique(['club_id', 'student_id']);
        });

        Schema::create('club_posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('club_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('category')->default('Campus News');
            $table->text('content');
            $table->string('cover_image')->nullable();
            $table->boolean('is_published')->default(true);
            $table->timestamps();
        });

        Schema::create('club_streams', function (Blueprint $table) {
            $table->id();
            $table->foreignId('club_id')->constrained()->cascadeOnDelete();
            $table->foreignId('started_by')->constrained('users')->cascadeOnDelete();
            $table->string('title');
            $table->string('stream_url');
            $table->boolean('is_live')->default(true);
            $table->timestamps();
        });

        //
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('neurolearn_core_tables');
    }
};
