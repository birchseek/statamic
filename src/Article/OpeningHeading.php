<?php

namespace BirchSeek\Statamic\Article;

/**
 * The body of an article starts with its title as an h1. The site prints the title itself.
 */
final class OpeningHeading
{
    public static function removeFromHtml(string $html, string $title): string
    {
        $found = preg_match('~^\s*<h1\b[^>]*>(.*?)</h1>\s*~is', $html, $match);

        return $found && self::isSame(strip_tags($match[1]), $title) ? substr($html, strlen($match[0])) : $html;
    }

    public static function removeFromMarkdown(string $markdown, string $title): string
    {
        $found = preg_match('~^\s*#[ \t]+(\S[^\r\n]*?)(?:[ \t]+#+)?[ \t]*(?:[\r\n]+|\z)~', $markdown, $match);

        return $found && self::isSame($match[1], $title) ? substr($markdown, strlen($match[0])) : $markdown;
    }

    private static function isSame(string $heading, string $title): bool
    {
        return self::normalize($heading) === self::normalize($title);
    }

    private static function normalize(string $text): string
    {
        return mb_strtolower(trim(html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    }
}
