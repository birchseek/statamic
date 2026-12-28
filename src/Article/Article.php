<?php

namespace BirchSeek\Statamic\Article;

use BirchSeek\Statamic\Webhook\InvalidPayload;

/**
 * The part of the article.published payload that the add-on uses.
 */
final readonly class Article
{
    /**
     * @param  string[]  $tags
     * @param  array<string, string>  $imageHashes  SHA-256 by image URL
     */
    private function __construct(
        public string $id,
        public string $title,
        public string $slug,
        public string $html,
        public string $markdown,
        public string $excerpt,
        public string $seoTitle,
        public string $description,
        public array $tags,
        public string $locale,
        public string $author,
        public int $publishedAt,
        public string $imageUrl,
        public string $imageAlt,
        public array $imageHashes,
        public string $jsonLd
    ) {}

    public static function fromPayload(mixed $data): self
    {
        if (! is_array($data)) {
            throw new InvalidPayload('The article is missing.');
        }
        $id = strtolower(self::text($data, 'id'));
        if (! preg_match('/^[0-9a-f]{8}(-[0-9a-f]{4}){3}-[0-9a-f]{12}$/', $id)) {
            throw new InvalidPayload('article.id is not a UUID.');
        }
        foreach (['title', 'slug', 'html', 'markdown'] as $field) {
            if (self::text($data, $field) === '') {
                throw new InvalidPayload("article.$field is missing.");
            }
        }
        $meta = self::list($data, 'meta');
        $featured = self::list($data, 'featured_image');
        $schema = self::list($data, 'schema');

        return new self(
            $id,
            self::text($data, 'title'),
            self::text($data, 'slug'),
            OpeningHeading::removeFromHtml(self::text($data, 'html'), self::text($data, 'title')),
            OpeningHeading::removeFromMarkdown(self::text($data, 'markdown'), self::text($data, 'title')),
            self::text($data, 'excerpt'),
            self::text($meta, 'title'),
            self::text($meta, 'description'),
            array_values(array_unique(array_filter(array_map(
                static fn (mixed $tag): string => is_string($tag) ? trim($tag) : '',
                self::list($data, 'tags')
            )))),
            self::text($data, 'locale'),
            self::text($data, 'author'),
            min(strtotime(self::text($data, 'published_at')) ?: time(), time()),
            self::text($featured, 'url'),
            self::text($featured, 'alt'),
            self::hashes([$featured, ...self::list($data, 'images')]),
            $schema ? json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) : ''
        );
    }

    /**
     * @param  mixed[]  $data
     */
    private static function text(array $data, string $key): string
    {
        return is_string($data[$key] ?? null) ? trim($data[$key]) : '';
    }

    /**
     * @param  mixed[]  $data
     * @return mixed[]
     */
    private static function list(array $data, string $key): array
    {
        return is_array($data[$key] ?? null) ? $data[$key] : [];
    }

    /**
     * @param  mixed[]  $images
     * @return array<string, string>
     */
    private static function hashes(array $images): array
    {
        $hashes = [];
        foreach (array_filter($images, is_array(...)) as $image) {
            if (preg_match('/^[0-9a-f]{64}$/', self::text($image, 'sha256'))) {
                $hashes[self::text($image, 'url')] = $image['sha256'];
            }
        }

        return $hashes;
    }
}
