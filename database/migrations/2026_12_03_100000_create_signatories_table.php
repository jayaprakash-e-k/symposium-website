<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('signatories', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120);
            $table->string('designation', 120);
            $table->foreignId('department_id')->nullable()->constrained()->nullOnDelete();
            // Private disk (storage/app/private): signatures are never publicly reachable.
            $table->string('signature_path');
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            // Soft deletes: issued certificates, letters and receipts keep rendering with the original signature.
            $table->softDeletes();
        });

        // Signature slots placed in the template designer.
        Schema::table('certificate_templates', function (Blueprint $table): void {
            $table->json('signatures')->nullable()->after('qr');
        });

        // Which signatory each signature slot used when the certificate was issued (stable re-rendering).
        Schema::table('issued_certificates', function (Blueprint $table): void {
            $table->json('signatory_ids')->nullable()->after('data');
        });
    }

    public function down(): void
    {
        Schema::table('issued_certificates', fn (Blueprint $table) => $table->dropColumn('signatory_ids'));
        Schema::table('certificate_templates', fn (Blueprint $table) => $table->dropColumn('signatures'));
        Schema::dropIfExists('signatories');
    }
};
