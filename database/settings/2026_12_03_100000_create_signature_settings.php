<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        // Which signatories sign which documents (Settings → Signatures).
        $this->migrator->add('signatures.certificate_signatory_ids', []);
        $this->migrator->add('signatures.letter_signatory_ids', []);
        $this->migrator->add('signatures.receipt_signatory_id', null);
    }
};
