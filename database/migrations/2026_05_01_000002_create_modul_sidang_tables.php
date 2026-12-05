<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Buat tabel relasional Modul Sidang Tugas Akhir yang kompatibel dengan PostgreSQL/Supabase.
     */
    public function up(): void
    {
        Schema::create('thesis_projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->string('title');
            $table->string('research_field', 150);
            $table->string('thesis_track', 60)->default('Jalur Skripsi');
            $table->foreignId('supervisor_1_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('supervisor_2_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('supervisor_sk_number', 120)->nullable();
            $table->string('current_stage', 40)->default('resume')->index();
            $table->timestamps();
        });

        Schema::create('attendance_resumes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedBigInteger('defense_schedule_id')->nullable()->index();
            $table->string('defense_label');
            $table->string('file_path');
            $table->string('file_name');
            $table->string('file_size_label', 40);
            $table->string('status', 30)->default('approved')->index();
            $table->text('reviewer_note')->nullable();
            $table->timestamp('uploaded_at')->nullable();
            $table->timestamps();
        });

        Schema::create('guidance_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('thesis_project_id')->constrained('thesis_projects')->cascadeOnDelete();
            $table->foreignId('supervisor_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('supervisor_slot');
            $table->unsignedSmallInteger('session_number');
            $table->date('session_date');
            $table->text('student_material');
            $table->text('lecturer_note')->nullable();
            $table->string('status', 30)->default('pending')->index();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('supervisor_evaluations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('thesis_project_id')->constrained('thesis_projects')->cascadeOnDelete();
            $table->foreignId('supervisor_id')->constrained('users')->cascadeOnDelete();
            $table->decimal('discipline_score', 5, 2);
            $table->decimal('methodology_score', 5, 2);
            $table->decimal('product_quality_score', 5, 2);
            $table->decimal('final_score', 5, 2);
            $table->decimal('weighted_contribution', 5, 2);
            $table->text('note')->nullable();
            $table->timestamp('submitted_at');
            $table->timestamps();

            $table->unique(['thesis_project_id', 'supervisor_id']);
        });

        Schema::create('defense_registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('thesis_project_id')->constrained('thesis_projects')->cascadeOnDelete();
            $table->string('stage', 30)->index();
            $table->string('status', 40)->index();
            $table->text('verification_note')->nullable();
            $table->json('documents');
            $table->decimal('final_score', 5, 2)->nullable();
            $table->string('grade_letter', 5)->nullable();
            $table->string('decision', 60)->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('graded_at')->nullable();
            $table->timestamps();
        });

        Schema::create('defense_examiners', function (Blueprint $table) {
            $table->id();
            $table->foreignId('defense_registration_id')->constrained('defense_registrations')->cascadeOnDelete();
            $table->foreignId('examiner_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('examiner_order');
            $table->json('scores')->nullable();
            $table->decimal('final_score', 5, 2)->nullable();
            $table->json('notes')->nullable();
            $table->string('decision', 60)->nullable();
            $table->timestamp('locked_at')->nullable();
            $table->timestamps();

            $table->unique(['defense_registration_id', 'examiner_id']);
        });

        Schema::create('defense_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('defense_registration_id')->unique()->constrained('defense_registrations')->cascadeOnDelete();
            $table->date('defense_date')->index();
            $table->string('date_label', 120);
            $table->string('time_slot', 60);
            $table->string('room_name', 120);
            $table->unsignedSmallInteger('duration_minutes')->default(90);
            $table->boolean('is_published')->default(false)->index();
            $table->timestamps();
        });

        Schema::create('defense_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('defense_registration_id')->constrained('defense_registrations')->cascadeOnDelete();
            $table->string('file_path');
            $table->string('file_name');
            $table->string('file_size_label', 40);
            $table->text('student_note')->nullable();
            $table->string('supervisor_status', 20)->default('pending');
            $table->text('supervisor_feedback')->nullable();
            $table->timestamp('supervisor_verified_at')->nullable();
            $table->string('examiner_status', 20)->default('pending');
            $table->text('examiner_feedback')->nullable();
            $table->timestamp('examiner_verified_at')->nullable();
            $table->timestamp('uploaded_at')->nullable();
            $table->timestamps();
        });

        Schema::create('yudisium_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('thesis_project_id')->unique()->constrained('thesis_projects')->cascadeOnDelete();
            $table->string('git_repo_url');
            $table->decimal('gpa', 3, 2)->nullable();
            $table->unsignedSmallInteger('total_credits')->nullable();
            $table->boolean('has_grade_e')->default(false);
            $table->boolean('transcript_verified')->default(false);
            $table->json('documents');
            $table->string('status', 30)->default('pending_check')->index();
            $table->string('predicate', 80)->nullable();
            $table->date('yudisium_date')->nullable();
            $table->string('sk_number', 100)->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Hapus seluruh tabel Modul Sidang secara terurut.
     */
    public function down(): void
    {
        Schema::dropIfExists('yudisium_applications');
        Schema::dropIfExists('defense_revisions');
        Schema::dropIfExists('defense_schedules');
        Schema::dropIfExists('defense_examiners');
        Schema::dropIfExists('defense_registrations');
        Schema::dropIfExists('supervisor_evaluations');
        Schema::dropIfExists('guidance_sessions');
        Schema::dropIfExists('attendance_resumes');
        Schema::dropIfExists('thesis_projects');
    }
};
