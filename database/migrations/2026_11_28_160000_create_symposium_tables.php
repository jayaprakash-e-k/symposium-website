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
        Schema::create('one_time_codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('purpose', 40);
            $table->string('code_hash');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('expires_at');
            $table->timestamps();

            $table->unique(['user_id', 'purpose']);
        });

        Schema::create('participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('code', 20)->nullable()->unique();
            $table->string('college');
            $table->string('department');
            $table->string('degree', 20);
            $table->string('year_of_study', 5);
            $table->string('college_roll_no', 50)->nullable();
            $table->string('source', 20)->default('online');
            $table->timestamp('fee_paid_at')->nullable();
            $table->timestamps();

            $table->index('college');
        });

        Schema::create('coordinators', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('identifier', 50)->nullable();
            $table->string('department')->nullable();
            $table->string('position', 20);
            $table->timestamps();
        });

        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('category', 20);
            $table->string('department')->nullable();
            $table->text('description')->nullable();
            $table->text('rules')->nullable();
            $table->string('venue')->nullable();
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ends_at')->nullable();
            $table->boolean('is_team')->default(false);
            $table->unsignedTinyInteger('min_team_size')->default(1);
            $table->unsignedTinyInteger('max_team_size')->default(1);
            $table->unsignedInteger('fee')->default(0)->comment('Amount in paise');
            $table->string('fee_mode', 20)->default('per_team');
            $table->unsignedInteger('capacity')->nullable();
            $table->boolean('registration_open')->default(true);
            $table->boolean('accepts_papers')->default(false);
            $table->boolean('is_published')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['is_published', 'category', 'sort_order']);
        });

        Schema::create('coordinator_event', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coordinator_id')->constrained()->cascadeOnDelete();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['coordinator_id', 'event_id']);
        });

        Schema::create('event_registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->restrictOnDelete();
            $table->foreignId('leader_id')->constrained('participants')->cascadeOnDelete();
            $table->string('team_name')->nullable();
            $table->string('status', 20)->default('confirmed');
            $table->timestamps();

            $table->index(['event_id', 'status']);
        });

        Schema::create('registration_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_registration_id')->constrained()->cascadeOnDelete();
            $table->foreignId('event_id')->constrained()->restrictOnDelete();
            $table->foreignId('participant_id')->constrained()->cascadeOnDelete();
            $table->string('attendance', 10)->nullable();
            $table->timestamps();

            $table->unique(['event_id', 'participant_id']);
        });

        Schema::create('paper_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_registration_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('event_id')->constrained()->restrictOnDelete();
            $table->string('title');
            $table->text('abstract');
            $table->string('file_path')->nullable();
            $table->string('original_name')->nullable();
            $table->string('mime_type', 120)->nullable();
            $table->unsignedInteger('file_size')->nullable();
            $table->string('status', 20)->default('pending');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['event_id', 'status']);
        });

        Schema::create('event_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('position');
            $table->foreignId('event_registration_id')->constrained()->cascadeOnDelete();
            $table->timestamp('notified_at')->nullable();
            $table->timestamps();

            $table->unique(['event_id', 'position']);
            $table->unique(['event_id', 'event_registration_id']);
        });

        Schema::create('feedback', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('participant_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->text('comments')->nullable();
            $table->timestamps();

            $table->unique(['event_id', 'participant_id']);
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('participant_id')->constrained()->cascadeOnDelete();
            $table->string('purpose', 30);
            $table->morphs('payable');
            $table->unsignedInteger('amount')->comment('Amount in paise');
            $table->char('currency', 3)->default('INR');
            $table->string('method', 20);
            $table->string('status', 20)->default('created');
            $table->string('gateway_order_id')->nullable()->unique();
            $table->string('gateway_payment_id')->nullable()->unique();
            $table->string('reference')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('paid_at')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['purpose', 'status']);
        });

        Schema::create('gallery_images', function (Blueprint $table) {
            $table->id();
            $table->string('path');
            $table->string('category', 20)->default('gallery');
            $table->string('caption')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['category', 'sort_order']);
        });

        Schema::create('contact_messages', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email');
            $table->string('subject');
            $table->text('message');
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('contact_messages');
        Schema::dropIfExists('gallery_images');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('feedback');
        Schema::dropIfExists('event_results');
        Schema::dropIfExists('paper_submissions');
        Schema::dropIfExists('registration_members');
        Schema::dropIfExists('event_registrations');
        Schema::dropIfExists('coordinator_event');
        Schema::dropIfExists('events');
        Schema::dropIfExists('coordinators');
        Schema::dropIfExists('participants');
        Schema::dropIfExists('one_time_codes');
    }
};
