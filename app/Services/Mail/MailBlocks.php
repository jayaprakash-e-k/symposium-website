<?php

namespace App\Services\Mail;

use App\Mail\Support\Theme;
use App\Support\Money;
use Illuminate\Support\HtmlString;

/**
 * System-generated HTML blocks that templates can include via "html" variables.
 * Every value passed in is escaped by the Blade partials.
 */
class MailBlocks
{
    public function __construct(private Theme $theme) {}

    /**
     * @param  array<string, string|null>  $rows
     */
    public function infoTable(array $rows): HtmlString
    {
        if (collect($rows)->filter(fn ($v) => filled($v))->isEmpty()) {
            return new HtmlString('');
        }

        return $this->view('mail.partials.info-table', ['rows' => $rows]);
    }

    public function highlight(string $label, string $value, ?string $note = null, string $tone = 'brand', bool $monospace = false): HtmlString
    {
        return $this->view('mail.partials.highlight', compact('label', 'value', 'note', 'tone', 'monospace'));
    }

    public function panel(string $tone, ?string $title, string $body): HtmlString
    {
        return $this->view('mail.partials.panel', ['tone' => $tone, 'title' => $title, 'body' => $body]);
    }

    /**
     * @param  iterable<array{name: string, code: string|null, leader: bool}>  $members
     */
    public function membersTable(iterable $members, string $heading): HtmlString
    {
        return $this->view('mail.partials.members-table', ['members' => $members, 'heading' => $heading]);
    }

    public function textBlock(string $title, ?string $text): HtmlString
    {
        if (blank($text)) {
            return new HtmlString('');
        }

        return new HtmlString('<p style="margin:0 0 4px 0; font-weight:600; color:#111827;">'.e($title).'</p>'
            .'<p style="margin:0 0 16px 0;">'.nl2br(e($text), false).'</p>');
    }

    public function quote(string $text): HtmlString
    {
        return new HtmlString('<div style="margin:0 0 16px 0; padding:14px 16px; background-color:#f9fafb; border:1px solid #e5e7eb; border-radius:8px; word-break:break-word; color:#374151;">'.nl2br(e($text), false).'</div>');
    }

    public function button(string $label, string $url): HtmlString
    {
        return $this->view('mail.partials.button', ['label' => $label, 'url' => $url]);
    }

    /**
     * Representative content for previews of html variables.
     */
    public function sample(string $variable, string $label): HtmlString
    {
        return match ($variable) {
            'code_box' => $this->highlight('Your code', '042917', 'This code expires in 10 minutes.', 'brand', true),
            'amount_box' => $this->highlight('Amount paid', Money::format(20000), null, 'success'),
            'trophy_box' => $this->highlight('🏆', 'First place', 'Debugging'),
            'team_table' => $this->membersTable([
                ['name' => 'Asha Kumar', 'code' => 'TNV0001', 'leader' => true],
                ['name' => 'Ravi S', 'code' => 'TNV0002', 'leader' => false],
            ], 'Team members'),
            'payment_panel' => $this->panel('warning', 'Payment due: '.Money::format(25000), 'The event fee can be paid online from your dashboard or at the registration desk on the event day.'),
            'rules_block' => $this->textBlock('Rules', "1. Carry your participant pass.\n2. Judges' decision is final."),
            'message.body' => $this->quote('Is accommodation available for outstation students?'),
            default => $this->infoTable([$label => 'Sample value', 'Another detail' => 'Sample value']),
        };
    }

    /**
     * @param  view-string  $view
     * @param  array<string, mixed>  $data
     */
    private function view(string $view, array $data): HtmlString
    {
        return new HtmlString(view($view, $data + ['theme' => $this->theme])->render());
    }
}
