<?php

namespace BirchSeek\Statamic\Tests;

use BirchSeek\Statamic\Article\Article;
use BirchSeek\Statamic\Webhook\InvalidPayload;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ArticleTest extends TestCase
{
    private const VALID = ['id' => '0197F9C8-1a2b-7d4e-8f3c-5b6a7c8d9e0f', 'title' => ' Title ', 'slug' => 'title', 'html' => '<p>Text</p>', 'markdown' => 'Text'];

    public function test_reads_the_fields(): void
    {
        $hash = str_repeat('a', 64);
        $article = Article::fromPayload(self::VALID + [
            'tags' => ['a', ' a ', '', 3, 'b'],
            'meta' => ['title' => 'SEO', 'description' => 'Text'],
            'featured_image' => ['url' => 'https://api.birchseek.com/m/a.webp', 'alt' => 'A', 'sha256' => $hash],
            'images' => [['url' => 'https://api.birchseek.com/m/b.webp', 'sha256' => '../x'], 'broken'],
            'schema' => ['@type' => 'Article', 'name' => '</script>é'],
            'published_at' => '2026-01-02T00:00:00.000Z',
        ]);

        self::assertSame('0197f9c8-1a2b-7d4e-8f3c-5b6a7c8d9e0f', $article->id);
        self::assertSame('Title', $article->title);
        self::assertSame(['a', 'b'], $article->tags);
        self::assertSame(['https://api.birchseek.com/m/a.webp' => $hash], $article->imageHashes);
        self::assertSame('{"@type":"Article","name":"</script>é"}', $article->jsonLd);
        self::assertSame(1767312000, $article->publishedAt);
    }

    public function test_a_date_in_the_future_becomes_now(): void
    {
        self::assertLessThanOrEqual(time(), Article::fromPayload(self::VALID + ['published_at' => '2999-01-01'])->publishedAt);
    }

    /**
     * @return iterable<array{mixed}>
     */
    public static function invalid(): iterable
    {
        yield 'no article' => [null];
        yield 'bad id' => [['id' => '1'] + self::VALID];
        yield 'no title' => [['title' => ' '] + self::VALID];
        yield 'html is a list' => [['html' => []] + self::VALID];
    }

    #[DataProvider('invalid')]
    public function test_refuses_a_bad_article(mixed $data): void
    {
        $this->expectException(InvalidPayload::class);
        Article::fromPayload($data);
    }
}
