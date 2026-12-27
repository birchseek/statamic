<?php

namespace BirchSeek\Statamic\Settings;

/**
 * The settings do not fit the site. The message is safe to send back and tells the admin what to change.
 */
final class SetupError extends \RuntimeException {}
