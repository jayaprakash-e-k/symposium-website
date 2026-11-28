<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class MailSettings extends Settings
{
    public ?string $from_address;

    public ?string $from_name;

    public ?string $reply_to;

    public ?string $signature;

    public static function group(): string
    {
        return 'mail';
    }
}
