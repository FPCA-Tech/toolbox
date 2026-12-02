<?php

namespace App\Services;

use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use League\CommonMark\Extension\ExternalLink\ExternalLinkExtension;

class MarkdownRenderer
{
    public function toHtml(?string $markdown): ?HtmlString
    {
        if ($markdown === null || trim($markdown) === '') {
            return null;
        }

        $appHost = parse_url((string) config('app.url', ''), PHP_URL_HOST);
        $internalHosts = is_string($appHost) && $appHost !== '' ? [$appHost] : [];

        $html = Str::markdown(
            string: $markdown,
            options: [
                'html_input' => 'escape',
                'allow_unsafe_links' => false,
                'max_nesting_level' => 20,
                'renderer' => [
                    'soft_break' => "<br>\n",
                ],
                'external_link' => [
                    'internal_hosts' => $internalHosts,
                    'open_in_new_window' => true,
                    'html_class' => '',
                    'nofollow' => '',
                    'noopener' => 'external',
                    'noreferrer' => 'external',
                ],
            ],
            extensions: [
                new ExternalLinkExtension,
            ],
        );

        return new HtmlString(trim($html));
    }
}
