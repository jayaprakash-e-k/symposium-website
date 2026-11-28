<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class SignatureSettings extends Settings
{
    public const MAX_CERTIFICATE = 4;

    public const MAX_LETTER = 2;

    /** @var list<int> Signatories printed on the Classic certificate, left to right. */
    public array $certificate_signatory_ids;

    /** @var list<int> Signatories on the paper selection letter. */
    public array $letter_signatory_ids;

    /** Signatory on payment receipts. */
    public ?int $receipt_signatory_id;

    public static function group(): string
    {
        return 'signatures';
    }
}
