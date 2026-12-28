<?php
declare(strict_types=1);

namespace App\Support;

use Cake\Http\Response;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Shared RFC 9110 conditional response handling (ETag / If-None-Match)
 * for JSON API, sitemap XML, and RSS feeds.
 */
final class HttpConditionalResponder
{
    /**
     * Initialize static utility boundary.
     */
    private function __construct()
    {
    }

    /**
     * Attach ETag, Vary, Cache-Control, and Content-Type, returning 304 when
     * If-None-Match matches (exact, weak W/, wildcard *, or mod_deflate -gzip).
     */
    public static function respond(
        ServerRequestInterface $request,
        Response $response,
        string $body,
        string $contentType,
        string $cacheControl,
    ): Response {
        $etag = '"' . hash('sha256', $body) . '"';
        $prepared = $response
            ->withHeader('Content-Type', $contentType)
            ->withHeader('ETag', $etag)
            ->withHeader('Cache-Control', $cacheControl)
            ->withHeader('Vary', 'Accept-Encoding');

        $ifNoneMatch = trim($request->getHeaderLine('If-None-Match'), " \t");
        if ($ifNoneMatch !== '' && self::matches($ifNoneMatch, trim($etag, '"'))) {
            return $prepared->withStatus(304)->withStringBody('');
        }

        return $prepared->withStringBody($body);
    }

    /**
     * Check whether an If-None-Match header matches the raw opaque tag.
     */
    public static function matches(string $headerValue, string $rawEtag): bool
    {
        if (trim($headerValue, " \t") === '*') {
            return true;
        }

        // A comma (or *) inside a quoted opaque tag is data, not a list
        // separator (or wildcard). Walk complete entity-tags and validate the
        // entire list before reusing a cached response.
        $offset = 0;
        $length = strlen($headerValue);
        $matched = false;
        while ($offset < $length) {
            // HTTP recipients tolerate empty list elements and optional whitespace.
            $offset += strspn($headerValue, " \t,", $offset);
            if ($offset === $length) {
                break;
            }
            if (preg_match(
                '~\G(?:W/)?"([\x21\x23-\x7E\x80-\xFF]*)"[ \t]*(?:,|\z)~',
                $headerValue,
                $parts,
                0,
                $offset,
            ) !== 1) {
                return false;
            }
            $offset += strlen($parts[0]);
            $unquoted = $parts[1];
            if (str_ends_with($unquoted, '-gzip')) {
                $unquoted = substr($unquoted, 0, -5);
            }
            $matched = $matched || hash_equals($rawEtag, $unquoted);
        }

        return $matched;
    }
}
