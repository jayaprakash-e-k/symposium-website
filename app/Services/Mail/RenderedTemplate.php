<?php

namespace App\Services\Mail;

final readonly class RenderedTemplate
{
    public function __construct(
        public string $subject,
        public string $html,
        public string $text,
        public string $preheader,
    ) {}
}
