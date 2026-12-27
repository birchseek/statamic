<?php

namespace BirchSeek\Statamic\Body;

final class MarkdownBody
{
    /**
     * @param  callable(string, string): ?string  $copyImage  Gives the ID of the asset for a URL and an alt text, or null to keep the URL
     */
    public static function convert(string $markdown, callable $copyImage): string
    {
        return (string) preg_replace_callback(
            '~!\[((?:\\\\.|[^\]\\\\])*)\]\((https://[^\s)]+)~',
            static function (array $match) use ($copyImage): string {
                $asset = $copyImage($match[2], stripslashes($match[1]));

                return $asset ? "![$match[1]](statamic://asset::$asset" : $match[0];
            },
            $markdown
        );
    }
}
