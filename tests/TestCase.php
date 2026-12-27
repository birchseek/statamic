<?php

namespace BirchSeek\Statamic\Tests;

use BirchSeek\Statamic\ServiceProvider;
use Statamic\Testing\AddonTestCase;

abstract class TestCase extends AddonTestCase
{
    protected string $addonServiceProvider = ServiceProvider::class;
}
