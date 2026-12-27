<?php

namespace BirchSeek\Statamic\Webhook;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The public address that BirchSeek posts to: https://example.com/birchseek/deliver
 */
final class DeliverController
{
    public const PATH = 'birchseek/deliver';

    private const MAX_BODY_BYTES = 10 * 1024 * 1024;

    public static function url(): string
    {
        // BirchSeek posts over https only.
        return (string) preg_replace('~^http:~', 'https:', url(self::PATH));
    }

    public function __invoke(Request $request, Receiver $receiver): JsonResponse
    {
        if (! $request->isMethod('POST')) {
            return $this->respond(Answer::error(405, 'Use POST.'), ['Allow' => 'POST']);
        }

        // A longer body is cut, and then its signature is wrong.
        $body = (string) stream_get_contents($request->getContent(true), self::MAX_BODY_BYTES);

        return $this->respond($receiver->handle(
            (string) $request->header('X-BirchSeek-Signature'),
            (string) $request->header('X-BirchSeek-Delivery-Id'),
            $body
        ));
    }

    /**
     * @param  array<string, string>  $headers
     */
    private function respond(Answer $answer, array $headers = []): JsonResponse
    {
        return new JsonResponse(
            $answer->body,
            $answer->status,
            $headers + ['Cache-Control' => 'no-store'],
            JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
        );
    }
}
