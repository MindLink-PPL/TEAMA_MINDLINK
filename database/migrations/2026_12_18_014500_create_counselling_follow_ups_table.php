<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('counselling_follow_ups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('counselling_request_id')
                ->nullable()
                ->constrained('counselling_requests')
                ->nullOnDelete();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('counsellor_id')->nullable()->constrained('users')->nullOnDelete();

            // PBI #28: Counsellor follow-up monitoring (internal)
            $table->string('wellbeing_status')->default('stable'); // improving, stable, needs_support, urgent
            $table->date('follow_up_date')->nullable();
            $table->text('follow_up_outcome')->nullable();
            $table->date('next_follow_up_at')->nullable();

            // PBI #29: Counsellor feedback & recommendations (shared to student)
            $table->text('feedback_message')->nullable();
            $table->text('recommendations')->nullable();
            $table->boolean('is_shared')->default(false);
            $table->timestamp('shared_at')->nullable();

            // PBI #27: Student review tracking
            $table->timestamp('student_reviewed_at')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('counselling_follow_ups');
    }
};