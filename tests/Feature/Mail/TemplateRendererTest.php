<?php

namespace Tests\Feature\Mail;

use App\Services\Mail\TemplateRenderer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\HtmlString;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class TemplateRendererTest extends TestCase
{
    use RefreshDatabase;

    private function renderer(): TemplateRenderer
    {
        return app(TemplateRenderer::class);
    }

    #[Test]
    public function variable_values_are_escaped_and_html_blocks_are_inserted(): void
    {
        $rendered = $this->renderer()->render(
            'Hello {{ recipient.name }}',
            '<p>Hi {{recipient.name}}</p><p>{{ details_table }}</p>',
            ['recipient.name' => '<b>Eve</b> & co', 'details_table' => new HtmlString('<table data-block="1"><tr><td>Row</td></tr></table>')],
        );

        $this->assertStringContainsString('&lt;b&gt;Eve&lt;/b&gt; &amp; co', $rendered->html);
        $this->assertStringNotContainsString('<b>Eve</b>', $rendered->html);
        $this->assertStringContainsString('<table data-block="1">', $rendered->html);
        $this->assertStringNotContainsString('<p><table', $rendered->html, 'standalone blocks replace their paragraph');
        $this->assertSame('Hello <b>Eve</b> & co', $rendered->subject, 'subjects are plain text (escaped by the mailer)');
    }

    #[Test]
    public function admin_html_is_sanitised(): void
    {
        $html = $this->renderer()->render('S', implode('', [
            '<p onclick="alert(1)">Click</p>',
            '<script>alert(1)</script>',
            '<img src=x onerror=alert(1)>',
            '<a href="javascript:alert(1)">bad</a>',
            '<a href="http://insecure.test">http</a>',
            '<a href="https://ok.test/page">good</a>',
            '<style>body{display:none}</style>',
            '<iframe src="https://evil.test"></iframe>',
            '<p style="position:fixed">styled</p>',
        ]), [])->html;

        foreach (['onclick', '<script', 'alert(1)', 'javascript:', 'onerror', '<style', '<iframe', 'position:fixed', 'http://insecure.test'] as $needle) {
            $this->assertStringNotContainsString($needle, $html, $needle);
        }

        $this->assertStringContainsString('href="https://ok.test/page"', $html);
        $this->assertStringContainsString('rel="noopener"', $html);
        $this->assertStringContainsString('Click', $html);
    }

    #[Test]
    public function buttons_and_link_variables_use_only_safe_urls(): void
    {
        $rendered = $this->renderer()->render('S',
            '<p>{{ button:Open it|action_url }}</p><p><a href="{{ action_url }}">link</a></p><p>{{ button:Bad|bad_url }}</p>',
            ['action_url' => 'https://example.test/x?a=1&b=2', 'bad_url' => 'javascript:alert(1)'],
        );

        $this->assertStringContainsString('Open it', $rendered->html);
        $this->assertStringContainsString('href="https://example.test/x?a=1&amp;b=2"', $rendered->html);
        $this->assertStringNotContainsString('javascript:', $rendered->html);
        $this->assertStringNotContainsString('Bad', $rendered->html);
        $this->assertStringContainsString('Open it (https://example.test/x?a=1&b=2)', $rendered->text);
    }

    #[Test]
    public function unknown_variables_render_empty_and_are_reported(): void
    {
        $renderer = $this->renderer();

        $this->assertSame('<p style="margin:0 0 16px 0;">Hi !</p>', trim($renderer->render('S', '<p>Hi {{ nope.value }}!</p>', [])->html));

        $this->assertSame(['nope.value', 'missing_url'], $renderer->unknownVariables(
            'Subject {{ recipient.name }}',
            '<p>{{ nope.value }} {{ button:Go|missing_url }} {{ recipient.name }}</p>',
            ['recipient.name'],
        ));
    }

    #[Test]
    public function filament_merge_tags_are_supported(): void
    {
        $rendered = $this->renderer()->render('S', '<p>Hello <span data-type="mergeTag" data-id="recipient.name"></span></p>', ['recipient.name' => 'Asha']);

        $this->assertStringContainsString('Hello Asha', $rendered->html);
        $this->assertSame([], $this->renderer()->unknownVariables('', '<span data-type="mergeTag" data-id="recipient.name"></span>', ['recipient.name']));
    }

    #[Test]
    public function plain_text_and_preheader_are_generated(): void
    {
        $rendered = $this->renderer()->render('S', '<h1>Title</h1><p>First paragraph.</p><ul><li>One</li><li>Two</li></ul>', []);

        $this->assertStringContainsString("Title\n", $rendered->text);
        $this->assertStringContainsString('- One', $rendered->text);
        $this->assertStringStartsWith('First paragraph.', $rendered->preheader);
    }
}
