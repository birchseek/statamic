<?php

namespace BirchSeek\Statamic\Webhook;

use BirchSeek\Statamic\Article\Article;
use BirchSeek\Statamic\Article\ArticleWriter;
use BirchSeek\Statamic\Settings\Settings;
use BirchSeek\Statamic\Settings\SetupError;
use Illuminate\Support\Facades\Log;

/**
 * Checks a delivery and gives the answer for it. The rules are at https://birchseek.com/docs/webhook/
 */
final class Receiver
{
    private const NAME = 'statamic/1.0.1';

    public function __construct(
        private readonly Settings $settings,
        private readonly ArticleWriter $writer,
        private readonly DeliveryLog $log
    ) {}

    public function handle(string $signature, string $deliveryId, string $body): Answer
    {
        if (! Signature::isValid($signature, $body, $this->settings->secret(), time())) {
            return Answer::error(401, 'The signature is not valid.');
        }

        $payload = json_decode($body, true);

        if (! is_array($payload)) {
            return Answer::error(400, 'The body is not valid JSON.');
        }

        return match ($payload['event'] ?? null) {
            'ping' => Answer::ok(['receiver' => self::NAME]),
            'article.published' => $this->receiveArticle($payload, $deliveryId),
            default => Answer::error(400, 'The event is not known.'),
        };
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function receiveArticle(array $payload, string $deliveryId): Answer
    {
        try {
            $article = Article::fromPayload($payload['article'] ?? null);
        } catch (InvalidPayload $e) {
            return Answer::error(400, $e->getMessage());
        }

        if (($payload['test'] ?? false) === true) {
            try {
                $this->writer->check();
            } catch (SetupError $e) {
                return Answer::error(500, $e->getMessage());
            }

            return Answer::ok(['test' => true]);
        }

        return $this->log->locked(fn () => $this->save($article, $deliveryId));
    }

    private function save(Article $article, string $deliveryId): Answer
    {
        if ($result = $this->log->findResult($deliveryId)) {
            return Answer::ok($result);
        }

        try {
            $result = $this->writer->write($article);
        } catch (\Throwable $e) {
            Log::error('BirchSeek could not save an article', ['exception' => $e]);
            $this->log->addFailure($deliveryId, $article->title, $e->getMessage());

            return Answer::error(500, $e instanceof SetupError ? $e->getMessage() : 'Statamic could not save the article.');
        }

        $this->log->addSuccess($deliveryId, $article->title, $result);

        return Answer::ok($result);
    }
}
