<?php

namespace BirchSeek\Statamic\Settings;

use Statamic\Facades\Addon;

/**
 * What the admin saved on the settings page of the add-on.
 */
final class Settings
{
    public const ADDON = 'birchseek/statamic-birchseek';

    public function secret(): string
    {
        return SecretFieldtype::open($this->text('secret'));
    }

    public function text(string $key): string
    {
        $value = Addon::get(self::ADDON)->settings()->get($key);

        return is_string($value) ? trim($value) : '';
    }

    public function isOn(string $key): bool
    {
        return (bool) Addon::get(self::ADDON)->settings()->get($key);
    }
}
