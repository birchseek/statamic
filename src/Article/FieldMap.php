<?php

namespace BirchSeek\Statamic\Article;

use BirchSeek\Statamic\Settings\Settings;
use BirchSeek\Statamic\Settings\SetupError;
use Illuminate\Support\Collection;
use Statamic\Fields\Blueprint;
use Statamic\Fields\Field;

/**
 * Finds the blueprint field for each part of an article: the one in the settings, or the first one that fits.
 */
final class FieldMap
{
    private const NAMES = [
        'excerpt_field' => ['excerpt', 'summary', 'teaser', 'intro', 'introduction'],
        'image_field' => ['featured_image', 'hero_image', 'cover_image', 'cover', 'image', 'hero', 'thumbnail'],
        'tags_field' => ['tags', 'topics'],
        'author_field' => ['author', 'authors'],
        'seo_title_field' => ['seo_title', 'meta_title'],
        'seo_description_field' => ['seo_description', 'meta_description'],
    ];

    private const TYPES = [
        'body_field' => ['bard', 'markdown'],
        'excerpt_field' => ['text', 'textarea', 'markdown'],
        'image_field' => ['assets'],
        'tags_field' => ['terms'],
        'author_field' => ['users'],
        'seo_title_field' => ['text', 'textarea'],
        'seo_description_field' => ['text', 'textarea'],
    ];

    /** @var Collection<string, Field> */
    private readonly Collection $fields;

    public function __construct(Blueprint $blueprint, private readonly Settings $settings)
    {
        $this->fields = $blueprint->fields()->all();
    }

    /**
     * @throws SetupError
     */
    public function body(): Field
    {
        return $this->find('body_field')
            ?? $this->fields->first(fn (Field $field) => in_array($field->type(), self::TYPES['body_field'], true))
            ?? throw new SetupError('The blueprint has no Bard or Markdown field for the article text.');
    }

    /**
     * @throws SetupError
     */
    public function find(string $setting): ?Field
    {
        if ($handle = $this->settings->text($setting)) {
            $field = $this->fields->get($handle);

            if (! $field || ! in_array($field->type(), self::TYPES[$setting], true)) {
                throw new SetupError("The field \"$handle\" in the BirchSeek settings is not in the blueprint or has another type.");
            }

            return $field;
        }

        foreach (self::NAMES[$setting] ?? [] as $name) {
            $field = $this->fields->get($name);

            if ($field && in_array($field->type(), self::TYPES[$setting], true)) {
                return $field;
            }
        }

        return null;
    }

    public function forTaxonomy(string $taxonomy): ?Field
    {
        return $this->fields->first(
            fn (Field $field) => $field->type() === 'terms' && in_array($taxonomy, (array) $field->get('taxonomies', []), true)
        );
    }

    /**
     * @throws SetupError
     */
    public function check(): void
    {
        $this->body();

        foreach (array_keys(self::NAMES) as $setting) {
            $this->find($setting);
        }
    }
}
