<?php

namespace BirchSeek\Statamic\Media;

use BirchSeek\Statamic\Settings\Settings;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Statamic\Contracts\Assets\Asset;
use Statamic\Contracts\Assets\AssetContainer;
use Statamic\Facades;

/**
 * Copies images from BirchSeek into the folder "birchseek" of an asset container.
 */
final class ImageLibrary
{
    private const HOST = 'api.birchseek.com';

    private const FOLDER = 'birchseek';

    private const EXTENSIONS = [
        'image/webp' => 'webp',
        'image/png' => 'png',
        'image/jpeg' => 'jpg',
        'image/gif' => 'gif',
        'image/avif' => 'avif',
    ];

    private const MAX_BYTES = 10 * 1024 * 1024;

    private const TIMEOUT_SECONDS = 10;

    // BirchSeek waits 30 seconds for the answer.
    private const TOTAL_SECONDS = 20;

    private ?float $deadline = null;

    public function __construct(private readonly Settings $settings) {}

    /**
     * @param  string  $sha256  The hash of the file when it is known, or an empty string
     * @param  string  $container  The container of the field, or an empty string for the one in the settings
     * @return ?Asset Null when the URL is not a BirchSeek image or the copy failed
     */
    public function copy(string $url, string $sha256, string $alt, string $container): ?Asset
    {
        if (! self::isAllowed($url)) {
            return null;
        }

        $this->deadline ??= microtime(true) + self::TOTAL_SECONDS;

        try {
            $container = $this->container($container);

            return $this->find($container, $sha256) ?? $this->store($container, $this->download($url), $alt);
        } catch (\Throwable $e) {
            Log::warning("BirchSeek could not copy the image $url", ['exception' => $e]);

            return null;
        }
    }

    public static function isAllowed(string $url): bool
    {
        $parts = parse_url($url);

        return is_array($parts)
            && ($parts['scheme'] ?? '') === 'https'
            && ($parts['host'] ?? '') === self::HOST
            && ! isset($parts['port'])
            && ! isset($parts['user']);
    }

    private function container(string $handle): AssetContainer
    {
        return Facades\AssetContainer::find($handle ?: $this->settings->text('container'))
            ?? Facades\AssetContainer::all()->first()
            ?? throw new \RuntimeException('The site has no asset container.');
    }

    private function find(AssetContainer $container, string $sha256): ?Asset
    {
        foreach ($sha256 === '' ? [] : self::EXTENSIONS as $extension) {
            if ($asset = $container->asset(self::FOLDER."/$sha256.$extension")) {
                return $asset;
            }
        }

        return null;
    }

    private function download(string $url): string
    {
        if (microtime(true) > $this->deadline) {
            throw new \RuntimeException('There is no time left for this delivery.');
        }

        $response = Http::withoutRedirecting()
            ->timeout(self::TIMEOUT_SECONDS)
            ->accept(implode(', ', array_keys(self::EXTENSIONS)))
            ->withOptions(['progress' => static function (int $total, int $received): void {
                if ($received > self::MAX_BYTES) {
                    throw new \RuntimeException('The file is larger than 10 MB.');
                }
            }])
            ->get($url);

        if ($response->status() !== 200) {
            throw new \RuntimeException('HTTP status '.$response->status());
        }

        return $response->body();
    }

    private function store(AssetContainer $container, string $bytes, string $alt): Asset
    {
        $type = getimagesizefromstring($bytes)['mime'] ?? '';
        $extension = self::EXTENSIONS[$type] ?? throw new \RuntimeException('The file is not an allowed image type.');
        $sha256 = hash('sha256', $bytes);

        if ($asset = $this->find($container, $sha256)) {
            return $asset;
        }

        $path = self::FOLDER."/$sha256.$extension";
        $container->disk()->put($path, $bytes);
        $asset = $container->makeAsset($path);
        $asset->set('alt', $alt);
        $asset->save();

        return $asset;
    }
}
