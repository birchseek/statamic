<?php

namespace BirchSeek\Statamic\Article;

use BirchSeek\Statamic\Body\BodyConverter;
use BirchSeek\Statamic\Media\ImageLibrary;
use BirchSeek\Statamic\Settings\Settings;
use BirchSeek\Statamic\Settings\SetupError;
use Illuminate\Support\Carbon;
use Statamic\Contracts\Entries\Collection;
use Statamic\Contracts\Entries\Entry as EntryContract;
use Statamic\Facades;
use Statamic\Fields\Blueprint;
use Statamic\Fields\Field;
use Statamic\Sites\Site;

/**
 * Creates and updates the entry of an article.
 */
final class ArticleWriter
{
    public const ID_KEY = 'birchseek_id';

    public const PAGE_KEY = 'birchseek_page';

    public function __construct(
        private readonly Settings $settings,
        private readonly BodyConverter $body,
        private readonly ImageLibrary $images,
        private readonly Terms $terms
    ) {}

    /**
     * @throws SetupError
     */
    public function check(): void
    {
        (new FieldMap($this->blueprint($this->collection()), $this->settings))->check();
    }

    /**
     * @return array{id: string, status: string, url?: string}
     */
    public function write(Article $article): array
    {
        $this->check();
        $entry = Facades\Entry::query()->where(self::ID_KEY, $article->id)->first();
        $isNew = ! $entry;
        $entry ??= $this->newEntry($article);
        $map = new FieldMap($entry->blueprint(), $this->settings);

        $entry->merge($this->contentData($article, $map, $entry));

        if ($isNew) {
            $entry->merge($this->newData($article, $map));
        }

        if (! $entry->save()) {
            throw new \RuntimeException('A listener on the site stopped the save.');
        }

        return array_filter([
            'id' => (string) $entry->id(),
            'status' => $entry->status() === 'published' ? 'published' : 'draft',
            'url' => $entry->absoluteUrl(),
        ]);
    }

    /**
     * @throws SetupError
     */
    private function collection(): Collection
    {
        return Facades\Collection::find($this->settings->text('collection'))
            ?? throw new SetupError('Select a collection in the BirchSeek settings.');
    }

    /**
     * @throws SetupError
     */
    private function blueprint(Collection $collection): Blueprint
    {
        return $collection->entryBlueprint($this->settings->text('blueprint') ?: null)
            ?? throw new SetupError('The blueprint in the BirchSeek settings does not exist in the collection.');
    }

    private function newEntry(Article $article): EntryContract
    {
        $collection = $this->collection();
        $site = $this->site($collection, $article->locale);
        $entry = Facades\Entry::make()
            ->collection($collection)
            ->blueprint($this->blueprint($collection)->handle())
            ->locale($site)
            ->slug($this->freeSlug($collection, $site, $article->slug))
            ->published($this->settings->isOn('publish'));

        if ($collection->dated()) {
            $entry->date(Carbon::createFromTimestamp($article->publishedAt));
        }

        return $entry;
    }

    /**
     * What each delivery replaces.
     *
     * @return array<string, mixed>
     */
    private function contentData(Article $article, FieldMap $map, EntryContract $entry): array
    {
        $body = $map->body();
        $data = [
            'title' => $article->title,
            $body->handle() => $this->body->convert($article, $body),
            self::ID_KEY => $article->id,
            self::PAGE_KEY => array_filter([
                'title' => $article->seoTitle,
                'description' => $article->description,
                'json_ld' => $article->jsonLd,
            ]),
        ];

        foreach (['excerpt_field' => $article->excerpt, 'seo_title_field' => $article->seoTitle, 'seo_description_field' => $article->description] as $setting => $value) {
            if ($value !== '' && $field = $map->find($setting)) {
                $data[$field->handle()] = $value;
            }
        }

        $imageField = $map->find('image_field');
        $image = $article->imageUrl === '' ? null : $this->images->copy(
            $article->imageUrl,
            $article->imageHashes[$article->imageUrl] ?? '',
            $article->imageAlt,
            (string) $imageField?->get('container')
        );

        if ($image && $imageField) {
            $data[$imageField->handle()] = $this->relation($imageField, 'max_files', $image->path());
        }

        if ($image) {
            $data[self::PAGE_KEY]['image'] = $image->id();
        }

        if (Facades\Addon::get('statamic/seo-pro')) {
            $data['seo'] = $this->seoPro($article, $image?->path(), $entry->get('seo'));
        }

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    private function newData(Article $article, FieldMap $map): array
    {
        $data = [];
        $author = $this->settings->text('author');

        if ($author !== '' && $field = $map->find('author_field')) {
            $data[$field->handle()] = $this->relation($field, 'max_items', $author);
        }

        if ($field = $map->find('tags_field')) {
            $data[$field->handle()] = $this->terms->findOrCreate($field, $article->tags, explode('-', $article->locale)[0] ?: 'en');
        }

        [$taxonomy, $slug] = explode('::', $this->settings->text('category')) + [1 => ''];

        if ($slug !== '' && $field = $map->forTaxonomy($taxonomy)) {
            $term = $this->terms->value($field, $taxonomy, $slug);
            $handle = $field->handle();
            $data[$handle] = (int) $field->get('max_items') === 1 ? $term : array_values(array_unique([$term, ...(array) ($data[$handle] ?? [])]));
        }

        return array_filter($data);
    }

    /**
     * SEO Pro reads its values from the key "seo". False means that a person turned it off for the entry.
     *
     * @return array<string, mixed>|false
     */
    private function seoPro(Article $article, ?string $image, mixed $current): array|false
    {
        if ($current === false) {
            return false;
        }

        return array_filter(['title' => $article->seoTitle, 'description' => $article->description, 'image' => $image])
            + (is_array($current) ? $current : []);
    }

    /**
     * A relation field for one item saves the item, and another one saves a list.
     *
     * @return string|string[]
     */
    private function relation(Field $field, string $limit, string $value): string|array
    {
        return (int) $field->get($limit) === 1 ? $value : [$value];
    }

    private function site(Collection $collection, string $locale): string
    {
        $sites = Facades\Site::all()->filter(fn (Site $site) => $collection->sites()->contains($site->handle()));
        $locale = strtolower(str_replace('_', '-', $locale));

        $site = $sites->first(fn (Site $site) => strtolower(str_replace('_', '-', explode('.', $site->locale())[0])) === $locale)
            ?? $sites->first(fn (Site $site) => $site->shortLocale() === explode('-', $locale)[0])
            ?? $sites->first();

        return $site->handle();
    }

    private function freeSlug(Collection $collection, string $site, string $slug): string
    {
        $free = $slug;

        for ($number = 2; Facades\Entry::query()->where('collection', $collection->handle())->where('site', $site)->where('slug', $free)->first(); $number++) {
            $free = "$slug-$number";
        }

        return $free;
    }
}
