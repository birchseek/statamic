<?php

namespace BirchSeek\Statamic\Tests;

use BirchSeek\Statamic\Page\HeadTags;
use BirchSeek\Statamic\Settings\Settings;
use Illuminate\Http\Response;
use Statamic\Events\ResponseCreated;
use Statamic\Facades\Collection;
use Statamic\Facades\Entry;
use Statamic\Testing\Concerns\PreventsSavingStacheItemsToDisk;

final class HeadTagsTest extends TestCase
{
    use PreventsSavingStacheItemsToDisk;

    public function test_prints_the_structured_data_without_an_open_tag(): void
    {
        $html = $this->page('<html><head><title>T</title></head><body>$1 \0</body></html>', ['json_ld' => '{"name":"</script><b>"}']);

        $this->assertStringContainsString('<script type="application/ld+json">{"name":"\u003c/script>\u003cb>"}</script>', $html);
        $this->assertStringEndsWith('</head><body>$1 \0</body></html>', $html);
    }

    public function test_adds_only_the_missing_tags(): void
    {
        $html = $this->page('<head><meta name="description" content="Own"><meta property="og:title" content="Own"></head>', [
            'title' => 'SEO', 'description' => 'A "b" <c>',
        ]);

        $this->assertSame(1, substr_count($html, 'name="description"'));
        $this->assertSame(1, substr_count($html, 'property="og:title"'));
        $this->assertStringContainsString('<meta property="og:description" content="A &quot;b&quot; &lt;c&gt;">', $html);
    }

    public function test_leaves_other_pages_alone(): void
    {
        $this->assertSame('<head></head>', $this->page('<head></head>', null));
    }

    protected function setUp(): void
    {
        parent::setUp();
        Collection::make('blog')->routes('/{slug}')->save();
    }

    private function page(string $html, ?array $page): string
    {
        $response = new Response($html);
        $entry = Entry::make()->collection('blog')->slug('a')->data(array_filter(['title' => 'T', 'birchseek_page' => $page]));
        (new HeadTags(new Settings))->handle(new ResponseCreated($response, $entry));

        return $response->getContent();
    }
}
