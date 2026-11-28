<?php

namespace App\Services\Mail;

use App\Mail\Support\Theme;
use App\Models\EmailTemplate;
use App\Settings\BrandingSettings;
use App\Settings\ContactSettings;
use App\Settings\MailSettings;
use App\Settings\SymposiumSettings;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Renders templates with real or sample values; shared by mailables, the editor preview and broadcasts.
 */
class TemplateMailer
{
    public function __construct(
        private TemplateRegistry $registry,
        private TemplateRepository $repository,
        private TemplateRenderer $renderer,
        private MailBlocks $blocks,
    ) {}

    /**
     * @param  array<string, string|Htmlable|null>  $values
     */
    public function render(string $key, array $values): RenderedTemplate
    {
        $template = $this->repository->find($key);

        return $this->renderer->render($template->subject, $template->body, $values);
    }

    /**
     * @param  array<string, string|Htmlable|null>  $values
     */
    public function renderContent(string $subject, string $body, array $values): RenderedTemplate
    {
        return $this->renderer->render($subject, $body, $values);
    }

    /**
     * Sample values for previews and test sends.
     *
     * @return array<string, string|Htmlable>
     */
    public function sampleValues(EmailTemplate|string $template): array
    {
        $definition = $this->registry->definitionFor($template);

        $common = array_keys($this->registry->commonVariables());

        // Sample "details" tables list this template's own sample values, so previews look real.
        $ownRows = collect($definition->variables)
            ->reject(fn (array $meta, string $name): bool => in_array($name, $common, true)
                || ($meta['type'] ?? TemplateDefinition::TYPE_TEXT) !== TemplateDefinition::TYPE_TEXT
                || $meta['sample'] === '')
            ->mapWithKeys(fn (array $meta): array => [$meta['label'] => $meta['sample']])
            ->take(6)
            ->all();

        return collect($definition->variables)
            ->map(fn (array $meta, string $name) => match (true) {
                ($meta['type'] ?? TemplateDefinition::TYPE_TEXT) !== TemplateDefinition::TYPE_HTML => $meta['sample'],
                str_ends_with($name, '_table') && $name !== 'team_table' && $ownRows !== [] => $this->blocks->infoTable($ownRows),
                default => $this->blocks->sample($name, $meta['label']),
            })
            ->merge(array_map(fn (?string $value): string => $value ?? '', $this->commonValues(null, null)))
            ->merge(['recipient.name' => 'Asha Kumar', 'recipient.email' => 'asha@example.com'])
            ->all();
    }

    /**
     * Values every email can use.
     *
     * @return array<string, string|null>
     */
    public function commonValues(?string $recipientName, ?string $recipientEmail): array
    {
        $symposium = app(SymposiumSettings::class);
        $branding = app(BrandingSettings::class);
        $contact = app(ContactSettings::class);

        return [
            'recipient.name' => $recipientName,
            'recipient.email' => $recipientEmail,
            'symposium.name' => $symposium->name,
            'symposium.edition' => $symposium->edition,
            'symposium.full_name' => $symposium->fullName(),
            'symposium.tagline' => $symposium->tagline,
            'symposium.date' => $symposium->starts_at?->format('D, d M Y · h:i A'),
            'symposium.venue' => $symposium->venue,
            'college.name' => $branding->college_name,
            'college.short_name' => $branding->college_short_name,
            'contact.email' => $contact->email,
            'contact.phone' => $contact->phone,
            'site_url' => url('/'),
            'dashboard_url' => route('dashboard'),
        ];
    }

    /**
     * Full branded HTML (layout + body) for previews.
     */
    public function previewHtml(RenderedTemplate $rendered): string
    {
        return view('mail.template', [
            'subjectLine' => $rendered->subject,
            'bodyHtml' => $rendered->html,
            'preheader' => $rendered->preheader,
            'theme' => app(Theme::class),
            'mailSignature' => app(MailSettings::class)->signature,
        ])->render();
    }

    public function renderer(): TemplateRenderer
    {
        return $this->renderer;
    }

    public function blocks(): MailBlocks
    {
        return $this->blocks;
    }
}
