<?php

namespace BirchSeek\Statamic\Tests;

use BirchSeek\Statamic\Body\BardBody;
use BirchSeek\Statamic\Body\MarkdownBody;
use Statamic\Fields\Field;
use Statamic\Fieldtypes\Bard\Augmentor;

final class BodyTest extends TestCase
{
    private const VIDEO = '<iframe src="https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ" title="A &amp; B"></iframe>';

    public function test_markdown_uses_the_asset(): void
    {
        $asked = [];
        $markdown = MarkdownBody::convert(
            "Text\n\n![A \\[b\\]](https://api.birchseek.com/m/a.webp)\n\n![c](https://example.com/c.png) [link](https://example.com)",
            function (string $url, string $alt) use (&$asked): ?string {
                $asked[] = [$url, $alt];

                return str_contains($url, 'birchseek') ? 'assets::birchseek/a.webp' : null;
            }
        );

        $this->assertSame([['https://api.birchseek.com/m/a.webp', 'A [b]'], ['https://example.com/c.png', 'c']], $asked);
        $this->assertSame(
            "Text\n\n![A \\[b\\]](statamic://asset::assets::birchseek/a.webp)\n\n![c](https://example.com/c.png) [link](https://example.com)",
            $markdown
        );
    }

    public function test_bard_puts_an_image_between_paragraphs(): void
    {
        $nodes = $this->bard('<p>One</p><p><img src="https://api.birchseek.com/m/a.webp" alt="A"></p><h2>Two</h2>');

        $this->assertSame(['paragraph', 'image', 'heading'], array_column($nodes, 'type'));
        $this->assertSame('asset::assets::birchseek/a.webp', $nodes[1]['attrs']['src']);
        $this->assertSame('A', $nodes[1]['attrs']['alt']);
    }

    public function test_bard_gets_a_video_set_when_the_field_has_one(): void
    {
        $sets = ['main' => ['sets' => ['clip' => ['fields' => [['handle' => 'film', 'field' => ['type' => 'video']]]]]]];
        $nodes = $this->bard('<p>One</p>'.self::VIDEO.'<p>Two</p>', ['sets' => $sets]);

        $this->assertSame(['paragraph', 'set', 'paragraph'], array_column($nodes, 'type'));
        $this->assertSame(['type' => 'clip', 'film' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ'], $nodes[1]['attrs']['values']);
    }

    public function test_bard_links_to_the_video_without_a_set(): void
    {
        $html = $this->html($this->bard(self::VIDEO));

        $this->assertStringContainsString('href="https://www.youtube.com/watch?v=dQw4w9WgXcQ"', $html);
        $this->assertStringContainsString('A &amp; B', $html);
    }

    public function test_bard_keeps_tables_quotes_and_lists(): void
    {
        $html = $this->html($this->bard(
            '<table><thead><tr><th>Ä</th></tr></thead><tbody><tr><td>日本</td></tr></tbody></table><blockquote><p>Q</p></blockquote><ol><li>L</li></ol><pre><code>&lt;b&gt;</code></pre>'
        ));

        foreach (['<th', 'Ä', '日本', '<blockquote>', '<ol>', '&lt;b&gt;'] as $part) {
            $this->assertStringContainsString($part, $html);
        }
    }

    public function test_bard_table_cells_hold_paragraphs(): void
    {
        $nodes = $this->bard('<table><tbody><tr><td>A <b>b</b></td><td></td></tr></tbody></table>');
        $cells = $nodes[0]['content'][0]['content'];

        $this->assertSame(['paragraph'], array_column($cells[0]['content'], 'type'));
        $this->assertCount(2, $cells[0]['content'][0]['content']);
        $this->assertSame([['type' => 'paragraph']], $cells[1]['content']);
    }

    public function test_bard_drops_scripts_and_other_frames(): void
    {
        $html = $this->html($this->bard('<p onclick="x()">Text</p><script>alert(1)</script><iframe src="https://example.com/"></iframe>'));

        $this->assertStringNotContainsString('script', $html);
        $this->assertStringNotContainsString('onclick', $html);
        $this->assertStringNotContainsString('iframe', $html);
    }

    private function bard(string $html, array $config = []): array
    {
        return (new BardBody)->convert($html, $this->field($config), fn () => 'assets::birchseek/a.webp');
    }

    private function html(array $nodes): string
    {
        return (new Augmentor($this->field()->fieldtype()))->renderProsemirrorToHtml(['type' => 'doc', 'content' => $nodes]);
    }

    private function field(array $config = []): Field
    {
        return new Field('content', $config + ['type' => 'bard']);
    }
}
