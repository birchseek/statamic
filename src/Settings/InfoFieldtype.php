<?php

namespace BirchSeek\Statamic\Settings;

use Statamic\Fields\Fieldtype;

/**
 * A read-only line on the settings page. It shows the "text" of its config and saves nothing.
 */
final class InfoFieldtype extends Fieldtype
{
    protected static $handle = 'birchseek_info';

    protected $component = 'text';

    protected $selectable = false;

    public function preProcess($value)
    {
        return $this->config('text');
    }

    public function process($value)
    {
        return null;
    }
}
