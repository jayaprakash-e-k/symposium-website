<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('certificate_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('type', 20)->index();
            $table->string('orientation', 10)->default('landscape');
            $table->string('background')->nullable();
            $table->json('fields');
            $table->json('qr')->nullable();
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->foreignId('department_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        // Per-event choice of template for a certificate type (overrides the defaults).
        Schema::create('event_certificate_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20);
            $table->foreignId('certificate_template_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['event_id', 'type']);
        });

        Schema::create('issued_certificates', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('type', 20)->index();
            $table->foreignId('certificate_template_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('participant_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('coordinator_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('event_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('event_result_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedTinyInteger('position')->nullable();
            $table->string('recipient_name', 150);
            $table->string('recipient_email', 150)->nullable();
            $table->json('data');
            $table->timestamp('issued_at');
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('revoked_at')->nullable();
            $table->string('revoked_reason', 255)->nullable();
            $table->timestamp('emailed_at')->nullable();
            $table->timestamps();

            $table->index(['event_id', 'type']);
            $table->index(['participant_id', 'revoked_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('issued_certificates');
        Schema::dropIfExists('event_certificate_templates');
        Schema::dropIfExists('certificate_templates');
    }
};
