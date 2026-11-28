<?php

namespace App\Services\Mail;

/**
 * Describes one editable email: its default content and the variables it can use.
 */
final readonly class TemplateDefinition
{
    public const TYPE_TEXT = 'text';

    public const TYPE_HTML = 'html';

    public const TYPE_URL = 'url';

    /**
     * @param  array<string, array{label: string, sample: string, type?: string}>  $variables  dot path => meta
     */
    public function __construct(
        public string $key,
        public string $name,
        public string $description,
        public string $group,
        public string $subject,
        public string $body,
        public array $variables,
        public bool $canDisable = true,
        public bool $isSystem = true,
    ) {}

    public function type(string $variable): string
    {
        return $this->variables[$variable]['type'] ?? self::TYPE_TEXT;
    }

    /**
     * @return array<string, string> variable => human label (for editor merge tags)
     */
    public function mergeTags(): array
    {
        return collect($this->variables)->mapWithKeys(fn (array $meta, string $name): array => [$name => $meta['label']])->all();
    }

    /**
     * @return array<string, string>
     */
    public function samples(): array
    {
        return collect($this->variables)->map(fn (array $meta): string => $meta['sample'])->all();
    }
}
