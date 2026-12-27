<?php

namespace BirchSeek\Statamic\Settings;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Statamic\Facades\Addon;
use Statamic\Fields\Fieldtype;

/**
 * A password field that never shows the saved value. The settings file can be in Git, so the value is encrypted
 * with the key of the app.
 */
final class SecretFieldtype extends Fieldtype
{
    protected static $handle = 'birchseek_secret';

    protected $component = 'text';

    protected $selectable = false;

    public static function open(string $sealed): string
    {
        try {
            return $sealed === '' ? '' : Crypt::decryptString($sealed);
        } catch (DecryptException) {
            return '';
        }
    }

    public function preProcess($value)
    {
        return '';
    }

    public function process($value)
    {
        $value = is_string($value) ? trim($value) : '';

        return $value === ''
            ? (Addon::get(Settings::ADDON)->settings()->raw()['secret'] ?? null)
            : Crypt::encryptString($value);
    }
}
