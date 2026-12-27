<?php

namespace BirchSeek\Statamic\Settings;

use BirchSeek\Statamic\Webhook\DeliverController;
use BirchSeek\Statamic\Webhook\DeliveryLog;

/**
 * The blueprint of the settings page.
 */
final class SettingsForm
{
    public function __construct(private readonly DeliveryLog $log) {}

    /**
     * @return array<string, mixed>
     */
    public function blueprint(): array
    {
        return ['tabs' => [
            'connect' => [
                'display' => __('birchseek::settings.connect'),
                'sections' => [['display' => __('birchseek::settings.connect_site'), 'instructions' => __('birchseek::settings.steps'), 'fields' => $this->connectFields()]],
            ],
            'articles' => [
                'display' => __('birchseek::settings.articles'),
                'sections' => [['fields' => $this->articleFields()]],
            ],
            'fields' => [
                'display' => __('birchseek::settings.fields'),
                'sections' => [['display' => __('birchseek::settings.field_handles'), 'instructions' => __('birchseek::settings.fields_help'), 'fields' => array_map(
                    fn (string $handle) => $this->field($handle, ['type' => 'text', 'width' => 50]),
                    ['body_field', 'excerpt_field', 'image_field', 'tags_field', 'author_field', 'seo_title_field', 'seo_description_field']
                )]],
            ],
        ]];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function connectFields(): array
    {
        return [
            $this->field('endpoint', ['type' => 'birchseek_info', 'text' => DeliverController::url(), 'input_type' => 'url', 'visibility' => 'read_only']),
            $this->field('secret', ['type' => 'birchseek_secret', 'input_type' => 'password', 'autocomplete' => 'new-password']),
            $this->field('last_delivery', ['type' => 'birchseek_info', 'text' => $this->lastDelivery(), 'visibility' => 'read_only']),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function articleFields(): array
    {
        return [
            $this->field('collection', ['type' => 'collections', 'max_items' => 1, 'mode' => 'select', 'width' => 50, 'validate' => 'required']),
            $this->field('blueprint', ['type' => 'text', 'width' => 50]),
            $this->field('publish', ['type' => 'toggle', 'default' => false]),
            $this->field('author', ['type' => 'users', 'max_items' => 1, 'mode' => 'select', 'width' => 50]),
            $this->field('category', ['type' => 'terms', 'max_items' => 1, 'mode' => 'select', 'create' => false, 'width' => 50]),
            $this->field('container', ['type' => 'asset_container', 'max_items' => 1, 'mode' => 'select', 'width' => 50]),
            $this->field('head_tags', ['type' => 'toggle', 'default' => true]),
        ];
    }

    /**
     * @param  array<string, mixed>  $config
     * @return array<string, mixed>
     */
    private function field(string $handle, array $config): array
    {
        $help = "birchseek::settings.{$handle}_help";

        return ['handle' => $handle, 'field' => $config + [
            'display' => __("birchseek::settings.$handle"),
            'instructions' => trans()->has($help) ? __($help) : null,
        ]];
    }

    private function lastDelivery(): string
    {
        $delivery = $this->log->latest();

        if (! $delivery) {
            return __('birchseek::settings.delivery_none');
        }

        $result = $delivery['accepted']
            ? __('birchseek::settings.delivery_'.$delivery['result']['status'])
            : __('birchseek::settings.delivery_failed', ['error' => $delivery['result']['error']]);

        return date('Y-m-d H:i', $delivery['received']).", {$delivery['title']}. $result";
    }
}
