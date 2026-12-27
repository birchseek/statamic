<?php

namespace BirchSeek\Statamic\Body;

use Facades\Statamic\Fieldtypes\RowId;
use Statamic\Fields\Field;
use Statamic\Fieldtypes\Bard;
use Statamic\Fieldtypes\Bard\Augmentor;

final class BardBody
{
    private const VIDEO = '~^https://www\.youtube-nocookie\.com/embed/([\w-]+)$~';

    /**
     * @param  callable(string, string): ?string  $copyImage  Gives the ID of the asset for a URL and an alt text, or null to keep the URL
     */
    public function convert(string $html, Field $field, callable $copyImage): mixed
    {
        /** @var Bard $bard */
        $bard = $field->fieldtype();
        $augmentor = new Augmentor($bard);
        $document = new \DOMDocument;
        $document->loadHTML(
            '<!DOCTYPE html><html><head><meta charset="utf-8"></head><body>'.$html.'</body></html>',
            LIBXML_NOERROR | LIBXML_NOWARNING
        );
        $videoSet = $this->videoSet($bard);
        $nodes = [];

        foreach (iterator_to_array($document->getElementsByTagName('body')->item(0)->childNodes, false) as $child) {
            if (! $child instanceof \DOMElement || in_array($child->tagName, ['script', 'style'], true)) {
                continue;
            }

            if ($child->tagName === 'iframe') {
                $nodes = [...$nodes, ...$this->video($child, $videoSet)];

                continue;
            }

            $images = $this->takeImages($child, $copyImage);

            if (! $images || trim($child->textContent) !== '') {
                $content = $augmentor->renderHtmlToProsemirror((string) $document->saveHTML($child))['content'] ?? [];
                $nodes = [...$nodes, ...array_map($this->wrapCells(...), $content)];
            }

            $nodes = [...$nodes, ...$images];
        }

        return $bard->process($nodes);
    }

    /**
     * Bard puts an image between the blocks, not in one.
     *
     * @return list<array<string, mixed>>
     */
    private function takeImages(\DOMElement $element, callable $copyImage): array
    {
        $isImage = $element->tagName === 'img';
        $nodes = [];

        foreach ($isImage ? [$element] : iterator_to_array($element->getElementsByTagName('img'), false) as $image) {
            $url = $image->getAttribute('src');
            $alt = $image->getAttribute('alt');

            if (preg_match('~^https?://~', $url)) {
                $asset = $copyImage($url, $alt);
                $nodes[] = ['type' => 'image', 'attrs' => ['src' => $asset ? "asset::$asset" : $url, 'alt' => $alt]];
            }

            if (! $isImage) {
                $image->parentNode?->removeChild($image);
            }
        }

        return $nodes;
    }

    /**
     * The editor accepts only blocks in a table cell.
     *
     * @param  array<string, mixed>  $node
     * @return array<string, mixed>
     */
    private function wrapCells(array $node): array
    {
        $content = array_map($this->wrapCells(...), $node['content'] ?? []);

        if (in_array($node['type'], ['tableCell', 'tableHeader'], true) && ($content[0]['type'] ?? 'text') === 'text') {
            $content = [array_filter(['type' => 'paragraph', 'content' => $content])];
        }

        return $content ? ['content' => $content] + $node : $node;
    }

    /**
     * Bard has no frames, so a video becomes a set, or a link when the field has no set for videos.
     *
     * @param  array{string, string}|null  $set
     * @return list<array<string, mixed>>
     */
    private function video(\DOMElement $frame, ?array $set): array
    {
        if (! preg_match(self::VIDEO, $frame->getAttribute('src'), $match)) {
            return [];
        }

        $url = "https://www.youtube.com/watch?v=$match[1]";

        if ($set) {
            return [['type' => 'set', 'attrs' => ['id' => RowId::generate(), 'values' => ['type' => $set[0], $set[1] => $url]]]];
        }

        return [['type' => 'paragraph', 'content' => [[
            'type' => 'text',
            'text' => $frame->getAttribute('title') ?: $url,
            'marks' => [['type' => 'link', 'attrs' => ['href' => $url]]],
        ]]]];
    }

    /**
     * The first set of the field that has a Video field.
     *
     * @return array{string, string}|null The handles of the set and the field
     */
    private function videoSet(Bard $bard): ?array
    {
        foreach ($bard->flattenedSetsConfig()->keys() as $set) {
            foreach ($bard->fields($set)->all() as $field) {
                if ($field->type() === 'video') {
                    return [$set, $field->handle()];
                }
            }
        }

        return null;
    }
}
