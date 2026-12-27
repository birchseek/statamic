<?php

namespace BirchSeek\Statamic;

use BirchSeek\Statamic\Media\ImageLibrary;
use BirchSeek\Statamic\Page\HeadTags;
use BirchSeek\Statamic\Settings\InfoFieldtype;
use BirchSeek\Statamic\Settings\SecretFieldtype;
use BirchSeek\Statamic\Settings\SettingsForm;
use BirchSeek\Statamic\Webhook\DeliverController;
use BirchSeek\Statamic\Webhook\DeliveryLog;
use Illuminate\Support\Facades\Route;
use Statamic\Events\ResponseCreated;
use Statamic\Providers\AddonServiceProvider;

final class ServiceProvider extends AddonServiceProvider
{
    protected $fieldtypes = [SecretFieldtype::class, InfoFieldtype::class];

    protected $listen = [ResponseCreated::class => [HeadTags::class]];

    protected $translations = false;

    public function register(): void
    {
        parent::register();

        $this->app->scoped(ImageLibrary::class);
        $this->app->bind(DeliveryLog::class, fn () => new DeliveryLog(storage_path('statamic/addons/birchseek')));
    }

    public function bootAddon(): void
    {
        $this->loadTranslationsFrom(__DIR__.'/../lang', 'birchseek');
        $this->registerSettingsBlueprint(fn () => $this->app->make(SettingsForm::class)->blueprint());

        // No session and no CSRF check: the signature proves the sender.
        Route::any(DeliverController::PATH, DeliverController::class)->name('birchseek.deliver');
    }
}
