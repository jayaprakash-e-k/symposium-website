<?php

namespace App\Services\Mail;

use App\Mail\Support\Theme;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Str;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * Turns an admin-edited template (subject + rich-text body with {{ variables }}) into a safe email.
 *
 * Order matters: the admin's HTML is sanitised and styled BEFORE variables are substituted, so
 * variable values can never inject markup (text values are escaped, "html" values are generated
 * by the system from Blade partials).
 */
class TemplateRenderer
{
    private const TOKEN = '/\{\{\s*([a-z0-9_]+(?:\.[a-z0-9_]+)*)\s*\}\}/i';

    private const BUTTON = '/\{\{\s*button\s*:\s*([^|{}]{1,80}?)\s*\|\s*([a-z0-9_]+(?:\.[a-z0-9_]+)*)\s*\}\}/i';

    private const HREF_PLACEHOLDER = 'https://mail-variable.invalid/';

    public function __construct(private Theme $theme, private MailBlocks $blocks) {}

    /**
     * @param  array<string, mixed>  $values  variable => string|Htmlable|null
     */
    public function render(string $subject, string $body, array $values): RenderedTemplate
    {
        $html = $this->renderBody($body, $values);
        $text = $this->toText($html);

        return new RenderedTemplate(
            subject: $this->renderSubject($subject, $values),
            html: $html,
            text: $text,
            preheader: Str::limit(trim((string) preg_replace('/\s+/', ' ', Str::after($text, "\n"))), 140),
        );
    }

    /**
     * @param  array<string, mixed>  $values
     */
    public function renderSubject(string $subject, array $values): string
    {
        $subject = (string) preg_replace_callback(self::TOKEN, function (array $m) use ($values): string {
            $value = $values[$m[1]] ?? '';

            return $value instanceof Htmlable ? trim(strip_tags($value->toHtml())) : self::text($value);
        }, strip_tags($subject));

        return trim((string) preg_replace('/\s+/', ' ', html_entity_decode($subject, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    }

    /**
     * Variables used in the template that the definition does not provide.
     *
     * @param  list<string>  $allowed
     * @return list<string>
     */
    public function unknownVariables(string $subject, string $body, array $allowed): array
    {
        $source = $subject.' '.$this->normaliseMergeTags($body);

        preg_match_all(self::BUTTON, $source, $buttons);
        $source = (string) preg_replace(self::BUTTON, '', $source);
        preg_match_all(self::TOKEN, $source, $tokens);

        return array_values(collect([...$tokens[1], ...$buttons[2]])
            ->unique()
            ->reject(fn (string $name): bool => in_array($name, $allowed, true))
            ->all());
    }

    public function sanitize(string $html): string
    {
        return $this->sanitizer()->sanitize($html);
    }

    /**
     * @param  array<string, mixed>  $values
     */
    private function renderBody(string $body, array $values): string
    {
        $html = $this->normaliseMergeTags($body);

        // Links whose href is a variable: swap to a placeholder the sanitizer accepts, restore afterwards.
        $html = (string) preg_replace_callback('/href\s*=\s*"\s*\{\{\s*([a-z0-9_.]+)\s*\}\}\s*"/i', fn (array $m): string => 'href="'.self::HREF_PLACEHOLDER.$m[1].'"', $html);

        $html = $this->styled($this->sanitize($html));

        // Standalone block tokens replace their whole paragraph (tables can't live inside <p>).
        $html = (string) preg_replace_callback('/<p[^>]*>\s*('.trim(self::BUTTON, '/i').'|'.trim(self::TOKEN, '/i').')\s*<\/p>/i', function (array $m) use ($values): string {
            if (preg_match(self::BUTTON, $m[1], $button) === 1) {
                return $this->button($button[1], $values[$button[2]] ?? null);
            }

            if (preg_match(self::TOKEN, $m[1], $token) !== 1) {
                return $m[0];
            }

            $value = $values[$token[1]] ?? null;

            if ($value instanceof Htmlable) {
                return $value->toHtml();
            }

            return blank($value) ? '' : $m[0];
        }, $html);

        $html = (string) preg_replace_callback(self::BUTTON, fn (array $m): string => $this->button($m[1], $values[$m[2]] ?? null), $html);

        $html = (string) preg_replace_callback(self::TOKEN, function (array $m) use ($values): string {
            $value = $values[$m[1]] ?? '';

            return $value instanceof Htmlable ? $value->toHtml() : e(self::text($value));
        }, $html);

        return (string) preg_replace_callback('#'.preg_quote(self::HREF_PLACEHOLDER, '#').'([a-z0-9_.]+)#i', function (array $m) use ($values): string {
            $url = self::text($values[$m[1]] ?? '');

            return $this->isSafeUrl($url) ? e($url) : '#';
        }, $html);
    }

    private function button(string $label, mixed $url): string
    {
        $url = self::text($url);

        if (! $this->isSafeUrl($url)) {
            return '';
        }

        return $this->blocks->button(html_entity_decode(trim($label), ENT_QUOTES | ENT_HTML5, 'UTF-8'), $url)->toHtml();
    }

    private function isSafeUrl(string $url): bool
    {
        return preg_match('#^(https?://|mailto:)#i', $url) === 1;
    }

    /**
     * Filament's editor stores merge tags as <span data-type="mergeTag" data-id="x">…</span>.
     */
    private function normaliseMergeTags(string $html): string
    {
        return (string) preg_replace(
            '#<span[^>]*data-type="mergeTag"[^>]*data-id="([a-z0-9_.]+)"[^>]*>.*?</span>#is',
            '{{ $1 }}',
            (string) preg_replace('#<span[^>]*data-id="([a-z0-9_.]+)"[^>]*data-type="mergeTag"[^>]*>.*?</span>#is', '{{ $1 }}', $html),
        );
    }

    private function sanitizer(): HtmlSanitizer
    {
        $config = (new HtmlSanitizerConfig)
            ->allowLinkSchemes(['https', 'mailto'])
            ->allowMediaSchemes(['https'])
            ->allowRelativeLinks(false)
            ->allowRelativeMedias(false)
            ->withMaxInputLength(200_000);

        foreach (['p', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'h1', 'h2', 'h3', 'h4', 'ul', 'ol', 'li', 'blockquote', 'hr', 'table', 'thead', 'tbody', 'tr', 'small', 'sub', 'sup', 'code'] as $element) {
            $config = $config->allowElement($element);
        }

        return new HtmlSanitizer($config
            ->allowElement('a', ['href', 'title'])
            ->allowElement('img', ['src', 'alt', 'width', 'height'])
            ->allowElement('th', ['colspan', 'rowspan'])
            ->allowElement('td', ['colspan', 'rowspan'])
            ->forceAttribute('a', 'rel', 'noopener')
            ->forceAttribute('a', 'target', '_blank'));
    }

    /**
     * Email clients ignore <style> blocks, so typography is inlined on the sanitised markup.
     */
    private function styled(string $html): string
    {
        if (trim($html) === '') {
            return '';
        }

        $primary = $this->theme->primary();
        $styles = [
            'h1' => 'margin:0 0 16px 0; font-size:22px; line-height:1.3; font-weight:700; color:#111827;',
            'h2' => 'margin:24px 0 8px 0; font-size:17px; line-height:1.35; font-weight:700; color:#111827;',
            'h3' => 'margin:20px 0 8px 0; font-size:15px; line-height:1.4; font-weight:700; color:#111827;',
            'h4' => 'margin:16px 0 6px 0; font-size:14px; font-weight:700; color:#111827;',
            'p' => 'margin:0 0 16px 0;',
            'ul' => 'margin:0 0 16px 0; padding-left:22px;',
            'ol' => 'margin:0 0 16px 0; padding-left:22px;',
            'li' => 'margin:0 0 6px 0;',
            'a' => "color:{$primary}; text-decoration:underline;",
            'blockquote' => "margin:0 0 16px 0; padding:10px 16px; border-left:3px solid {$primary}; background-color:{$this->theme->tint()}; color:#374151;",
            'hr' => 'border:0; border-top:1px solid #e5e7eb; margin:24px 0;',
            'table' => 'width:100%; border-collapse:collapse; margin:0 0 16px 0;',
            'th' => 'padding:8px 10px; border:1px solid #e5e7eb; background-color:#f9fafb; text-align:left; font-size:13px;',
            'td' => 'padding:8px 10px; border:1px solid #e5e7eb; font-size:14px;',
            'img' => 'max-width:100%; height:auto; border:0;',
            'code' => 'font-family:Menlo, Consolas, monospace; font-size:13px; background-color:#f3f4f6; padding:1px 4px; border-radius:4px;',
        ];

        $dom = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8"?><div id="mail-root">'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        foreach ((new DOMXPath($dom))->query('//div[@id="mail-root"]//*') ?: [] as $node) {
            if ($node instanceof DOMElement && isset($styles[$node->tagName])) {
                $node->setAttribute('style', $styles[$node->tagName]);
            }
        }

        $root = $dom->getElementById('mail-root');
        $output = '';

        foreach ($root->childNodes ?? [] as $child) {
            $output .= $dom->saveHTML($child);
        }

        return $output;
    }

    private function toText(string $html): string
    {
        // Buttons → "Label: url"
        $text = (string) preg_replace_callback('#<a[^>]*href="([^"]+)"[^>]*>(.*?)</a>#is', function (array $m): string {
            $label = trim(strip_tags($m[2]));
            $url = html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');

            return $label === '' || $label === $url ? $url : $label.' ('.$url.')';
        }, $html);

        $text = (string) preg_replace('#<(br|/p|/h[1-6]|/li|/tr|/table|/blockquote|hr)[^>]*>#i', "$0\n", $text);
        $text = (string) preg_replace('#<li[^>]*>#i', '- ', $text);
        $text = (string) preg_replace('#</t[dh]>#i', '  ', $text);
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = (string) preg_replace('/[ \t]+/', ' ', $text);
        $text = (string) preg_replace('/^ +| +$/m', '', $text);

        return trim((string) preg_replace("/\n{3,}/", "\n\n", $text));
    }

    /**
     * A variable value as text: scalars and Stringable objects as PHP would cast them, anything else empty.
     */
    private static function text(mixed $value): string
    {
        return is_scalar($value) || $value instanceof \Stringable ? (string) $value : '';
    }
}
