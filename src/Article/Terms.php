<?php

namespace BirchSeek\Statamic\Article;

use Statamic\Facades\Term;
use Statamic\Fields\Field;
use Statamic\Support\Str;

final class Terms
{
    /**
     * @param  string[]  $titles
     * @return string[] The values for a terms field
     */
    public function findOrCreate(Field $field, array $titles, string $language): array
    {
        $taxonomies = (array) $field->get('taxonomies', []);

        if (! $taxonomies) {
            return [];
        }

        $values = [];

        foreach ($titles as $title) {
            $slug = Str::slug($title, '-', $language);

            if ($slug === '') {
                continue;
            }

            if (! Term::find("$taxonomies[0]::$slug")) {
                Term::make()->taxonomy($taxonomies[0])->slug($slug)->data(['title' => $title])->save();
            }

            $values[] = $this->value($field, $taxonomies[0], $slug);
        }

        return $values;
    }

    /**
     * A field for more than one taxonomy saves the taxonomy too.
     */
    public function value(Field $field, string $taxonomy, string $slug): string
    {
        return count((array) $field->get('taxonomies', [])) > 1 ? "$taxonomy::$slug" : $slug;
    }
}
