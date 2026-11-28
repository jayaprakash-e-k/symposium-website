<?php

namespace App\Services\Mail;

use App\Models\EmailTemplate;

/**
 * Resolves the effective template for a key: an admin-edited database row, or the registry default.
 */
class TemplateRepository
{
    public function __construct(private TemplateRegistry $registry) {}

    public function find(string $key): EmailTemplate
    {
        $stored = EmailTemplate::query()->where('key', $key)->first();

        if ($stored !== null) {
            return $stored;
        }

        $definition = $this->registry->get($key);

        return new EmailTemplate([
            'key' => $definition->key,
            'name' => $definition->name,
            'description' => $definition->description,
            'subject' => $definition->subject,
            'body' => $definition->body,
            'is_system' => true,
            'is_active' => true,
        ]);
    }

    /**
     * Mandatory emails (codes, password links, invitations) are always sent.
     */
    public function isEnabled(string $key): bool
    {
        if ($this->registry->has($key) && ! $this->registry->get($key)->canDisable) {
            return true;
        }

        return (bool) (EmailTemplate::query()->where('key', $key)->value('is_active') ?? true);
    }

    public function isCustomised(EmailTemplate $template): bool
    {
        if (! $template->exists || ! $this->registry->has($template->key)) {
            return false;
        }

        $default = $this->registry->get($template->key);

        return trim($template->subject) !== trim($default->subject) || trim($template->body) !== trim($default->body);
    }

    public function reset(EmailTemplate $template): EmailTemplate
    {
        $default = $this->registry->get($template->key);
        $template->fill(['subject' => $default->subject, 'body' => $default->body, 'is_active' => true])->save();

        return $template;
    }

    /**
     * Create database rows for system templates so they can be listed and edited.
     */
    public function ensureSystemTemplates(): void
    {
        foreach ($this->registry->all() as $definition) {
            EmailTemplate::query()->firstOrCreate(['key' => $definition->key], [
                'name' => $definition->name,
                'description' => $definition->description,
                'subject' => $definition->subject,
                'body' => $definition->body,
                'is_system' => true,
                'is_active' => true,
            ]);
        }
    }
}
