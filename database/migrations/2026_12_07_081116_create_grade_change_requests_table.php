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
        Schema::create('grade_change_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->string('status', 32)->default('pending_dean');
            $table->foreignId('dean_approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('dean_approved_at')->nullable();
            $table->foreignId('mis_approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('mis_approved_at')->nullable();
            $table->foreignId('rejected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('rejected_at')->nullable();
            $table->timestamps();
            $table->index(['course_id', 'status']);
        });

        Schema::create('grade_change_request_student', function (Blueprint $table): void {
            $table->foreignId('grade_change_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->primary(['grade_change_request_id', 'student_id']);
        });

        Schema::create('grade_change_request_assessment', function (Blueprint $table): void {
            $table->foreignId('grade_change_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('assessment_id')->constrained()->cascadeOnDelete();
            $table->timestamp('used_at')->nullable();
            $table->timestamps();
            $table->primary(['grade_change_request_id', 'assessment_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('grade_change_request_assessment');
        Schema::dropIfExists('grade_change_request_student');
        Schema::dropIfExists('grade_change_requests');
    }
};
