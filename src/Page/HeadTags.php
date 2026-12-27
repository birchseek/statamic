<?php

namespace BirchSeek\Statamic\Page;

use BirchSeek\Statamic\Article\ArticleWriter;
use BirchSeek\Statamic\Settings\Settings;
use Statamic\Contracts\Entries\Entry;
use Statamic\Events\ResponseCreated;
use Statamic\Facades\Asset;

/**
 * Adds the structured data of an article to the head of its page, and the meta tags that the theme does not have.
 */
final class HeadTags
{
    public function __construct(private readonly Settings $settings) {}

    public function handle(ResponseCreated $event): void
    {
        $page = $event->data instanceof Entry ? $event->data->get(ArticleWriter::PAGE_KEY) : null;
        $html = $event->response->getContent();

        if (! is_array($page) || ! is_string($html) || $event->response->getStatusCode() !== 200) {
            return;
        }

        $end = stripos($html, '</head>');

        if ($end === false) {
            return;
        }

        $tags = $this->settings->isOn('head_tags') ? $this->missingTags(substr($html, 0, $end), $event->data, $page) : [];

        if ($page['json_ld'] ?? '') {
            $tags[] = '<script type="application/ld+json">'.str_replace('<', '\u003c', $page['json_ld']).'</script>';
        }

        $event->response->setContent(substr_replace($html, implode("\n", $tags)."\n", $end, 0));
    }

    /**
     * @param  array<string, string>  $page
     * @return string[]
     */
    private function missingTags(string $head, Entry $entry, array $page): array
    {
        $url = $entry->absoluteUrl();
        $description = $page['description'] ?? '';
        $image = Asset::find($page['image'] ?? '');
        $tags = [];

        if ($url && ! preg_match('~<link[^>]+rel=["\']?canonical\b~i', $head)) {
            $tags[] = '<link rel="canonical" href="'.e($url).'">';
        }

        $metaTags = array_filter([
            'description' => $description,
            'og:type' => 'article',
            'og:title' => $page['title'] ?? $entry->get('title'),
            'og:description' => $description,
            'og:url' => $url,
            'og:image' => $image?->absoluteUrl(),
            'og:image:alt' => $image?->get('alt'),
            'twitter:card' => $image ? 'summary_large_image' : null,
        ]);

        foreach ($metaTags as $name => $content) {
            $attribute = str_starts_with($name, 'og:') ? 'property' : 'name';

            if (! preg_match('~<meta[^>]+'.$attribute.'=["\']?'.$name.'["\'\s>]~i', $head)) {
                $tags[] = '<meta '.$attribute.'="'.$name.'" content="'.e($content).'">';
            }
        }

        return $tags;
    }
}
