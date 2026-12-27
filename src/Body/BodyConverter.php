<?php

namespace BirchSeek\Statamic\Body;

use BirchSeek\Statamic\Article\Article;
use BirchSeek\Statamic\Media\ImageLibrary;
use Statamic\Fields\Field;

/**
 * Turns the article text into the value of a Bard or a Markdown field.
 */
final class BodyConverter
{
    public function __construct(private readonly ImageLibrary $images, private readonly BardBody $bard) {}

    public function convert(Article $article, Field $field): mixed
    {
        $container = (string) $field->get('container');
        $copyImage = fn (string $url, string $alt): ?string => $this->images
            ->copy($url, $article->imageHashes[$url] ?? '', $alt, $container)?->id();

        return $field->type() === 'markdown'
            ? MarkdownBody::convert($article->markdown, $copyImage)
            : $this->bard->convert($article->html, $field, $copyImage);
    }
}
