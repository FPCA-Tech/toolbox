<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PreventCrawlerIndexing
{
    public const ROBOTS_HEADER = 'noindex, nofollow, noarchive, nosnippet, noai, noimageai';

    /**
     * Known AI crawler, scraper, and automated agent user-agent tokens.
     *
     * @var list<string>
     */
    private const BLOCKED_AI_USER_AGENTS = [
        'gptbot',
        'oai-searchbot',
        'chatgpt-user',
        'claudebot',
        'claude-web',
        'claude-searchbot',
        'claude-user',
        'anthropic-ai',
        'google-extended',
        'googleother',
        'applebot-extended',
        'perplexitybot',
        'perplexity-user',
        'meta-externalagent',
        'meta-externalfetcher',
        'facebookbot',
        'ccbot',
        'bytespider',
        'amazonbot',
        'cohere-ai',
        'diffbot',
        'ai2bot',
        'mistralai-user',
        'duckassistbot',
        'youbot',
        'timpibot',
        'omgilibot',
        'imagesiftbot',
        'scrapy',
    ];

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($this->isBlockedAiCrawler($request->userAgent())) {
            return response('Automated crawling is not permitted.', Response::HTTP_FORBIDDEN, [
                'Content-Type' => 'text/plain; charset=UTF-8',
                'X-Robots-Tag' => self::ROBOTS_HEADER,
            ]);
        }

        $response = $next($request);
        $response->headers->set('X-Robots-Tag', self::ROBOTS_HEADER);

        return $response;
    }

    private function isBlockedAiCrawler(?string $userAgent): bool
    {
        if ($userAgent === null || $userAgent === '') {
            return false;
        }

        $normalized = strtolower($userAgent);

        foreach (self::BLOCKED_AI_USER_AGENTS as $token) {
            if (str_contains($normalized, $token)) {
                return true;
            }
        }

        return false;
    }
}
