<?php
declare(strict_types=1);

namespace Modules\Blog;

use DateTimeImmutable;
use DateTimeZone;
use Zi\Response;

final class Feed
{
    public static function render(string $url, string $locale, string $title, string $description, array $posts): Response
    {
        $xml = static fn(string $value): string => htmlspecialchars($value, ENT_XML1 | ENT_QUOTES | ENT_DISALLOWED | ENT_SUBSTITUTE, 'UTF-8');
        $body = '<?xml version="1.0" encoding="UTF-8"?><rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom"><channel>';
        $body .= '<title>' . $xml($title) . '</title><link>' . $xml($url) . '</link><description>' . $xml($description)
            . '</description><language>' . $xml($locale) . '</language><atom:link href="' . $xml($url . '/feed.xml')
            . '" rel="self" type="application/rss+xml"/>';
        $utc = new DateTimeZone('UTC');
        foreach ($posts as $post) {
            $published = new DateTimeImmutable($post['published_at'], $utc);
            $body .= '<item><title>' . $xml($post['title']) . '</title><link>' . $xml($url . '/' . $post['slug'])
                . '</link><guid isPermaLink="false">' . $xml($post['id']) . '</guid><pubDate>'
                . $published->format(DATE_RSS) . '</pubDate>';
            if ($post['summary'] !== '') {
                // Readers can interpret an item description as HTML. Keep editorial text literal.
                $body .= '<description>' . $xml($xml($post['summary'])) . '</description>';
            }
            $body .= '</item>';
        }
        return new Response($body . '</channel></rss>', 200, ['Content-Type' => 'application/rss+xml; charset=utf-8',
            'Cache-Control' => 'no-cache']);
    }
}
