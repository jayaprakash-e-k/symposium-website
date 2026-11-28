<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection($this->connectionName())->create(config()->string('activitylog.table_name'), function (Blueprint $table) {
            $table->id();
            $table->string('log_name')->nullable()->index();
            $table->text('description');
            $table->nullableMorphs('subject', 'subject');
            $table->string('event')->nullable()->index();
            $table->nullableMorphs('causer', 'causer');
            $table->json('properties')->nullable();
            $table->uuid('batch_uuid')->nullable();
            $table->timestamps();
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::connection($this->connectionName())->dropIfExists(config()->string('activitylog.table_name'));
    }

    /**
     * The activity log connection (null = the default connection).
     */
    private function connectionName(): ?string
    {
        $connection = config('activitylog.database_connection');

        return is_string($connection) && $connection !== '' ? $connection : null;
    }
};
