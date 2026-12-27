<?php

declare(strict_types=1);

namespace Kntnt\HtmlToMarkdown\Converter;

use Kntnt\HtmlToMarkdown\Internal\NetUrl\Url;
use Kntnt\HtmlToMarkdown\Internal\NetUrl\UrlEncoding;
use Kntnt\HtmlToMarkdown\Internal\TextUtils\TextUtils;

/**
 * Turns the URLs found in links and images into Markdown-safe absolute URLs.
 *
 * This ports upstream's `converter/url.go`. The parts of Go's `net/url` that it
 * relies on are ported in {@see Url}, so the output is identical to Go's with
 * no external dependency. The converter therefore needs no PHP-8.5-only
 * `Uri\Rfc3986\Uri` and runs on PHP 8.4.
 *
 * @since 0.1.0
 */
final class UrlResolver
{
    /**
     * Characters that must be percent-encoded so the URL survives Markdown.
     *
     * Spaces would break link recognition; brackets and parentheses would be
     * read as link syntax; angle brackets as autolink/HTML.
     *
     * @since 0.1.0
     *
     * @var array<string, string>
     */
    private const array PERCENT_ENCODING = [
        ' ' => '%20',
        '[' => '%5B',
        ']' => '%5D',
        '(' => '%28',
        ')' => '%29',
        '<' => '%3C',
        '>' => '%3E',
    ];

    /**
     * Resolves a raw URL (from an `href`/`src`) to an absolute, safe URL.
     *
     * The domain — when given — turns relative URLs into absolute ones. Data
     * URIs and URLs that Go cannot parse keep their spelling, apart from the
     * characters that would break the Markdown.
     *
     * @since 0.1.0
     */
    public static function assembleAbsoluteUrl(string $tagName, string $rawUrl, string $domain): string
    {
        $rawUrl = TextUtils::trimSpace($rawUrl);

        // Go's url.Parse cannot tell an empty fragment from no fragment, so a
        // lone "#" is preserved verbatim rather than round-tripped.
        if ($rawUrl === '#') {
            return $rawUrl;
        }

        // Improve the odds of a successful parse: real newlines/tabs in an
        // attribute value are encoded first.
        $rawUrl = str_replace(["\n", "\t"], ['%0A', '%09'], $rawUrl);

        // Nothing more can be done with an invalid URL, and a data URI (e.g. an
        // inline base64 image) must not have its body rewritten; just make them
        // Markdown-safe.
        $url = Url::parse($rawUrl);
        if ($url === null || $url->scheme === 'data') {
            return self::percentEncode($rawUrl);
        }

        // Re-encode the query while preserving the original parameter order,
        // then prefer "%20" over "+" for spaces (better for mailto links).
        $url = $url->withRawQuery(str_replace('+', '%20', self::parseAndEncodeQuery($url->rawQuery)));

        // Resolve against the base domain when one is given.
        $url = self::parseBaseDomain($domain)?->resolveReference($url) ?? $url;

        return self::percentEncode($url->toString());
    }

    /**
     * Re-encodes a raw query string component by component, keeping order.
     *
     * @since 0.1.0
     */
    public static function parseAndEncodeQuery(string $rawQuery): string
    {
        if ($rawQuery === '') {
            return '';
        }

        $parts = explode('&', $rawQuery);
        $encodedParts = [];
        foreach ($parts as $part) {
            $split = explode('=', $part, 2);

            if (count($split) === 1) {
                $encodedParts[] = self::decodeAndEncode($split[0]);
            } elseif ($split[1] === '') {
                $encodedParts[] = self::decodeAndEncode($split[0]) . '=';
            } else {
                $encodedParts[] = self::decodeAndEncode($split[0]) . '=' . self::decodeAndEncode($split[1]);
            }
        }

        return implode('&', $encodedParts);
    }

    /**
     * Decodes then re-encodes a query token; on a decode error, the original
     * token is kept untouched (matching Go's `QueryUnescape` failure path).
     *
     * @since 0.1.0
     */
    private static function decodeAndEncode(string $original): string
    {
        $decoded = UrlEncoding::QueryComponent->unescape($original);

        return $decoded === null ? $original : UrlEncoding::QueryComponent->escape($decoded);
    }

    /**
     * Parses a base domain, adding an `http://` scheme when the raw value is
     * just a host (e.g. "test.com").
     *
     * Returns null when the value yields no host, matching Go's
     * `parseBaseDomain`.
     *
     * @since 0.1.0
     */
    private static function parseBaseDomain(string $rawDomain): ?Url
    {
        if ($rawDomain === '') {
            return null;
        }

        // Accept the value as given when it has a host; otherwise retry with a
        // fallback scheme, so that a bare host is read as one.
        foreach ([$rawDomain, 'http://' . $rawDomain] as $candidate) {
            $url = Url::parse($candidate);
            if ($url !== null && $url->host !== '') {
                return $url;
            }
        }

        return null;
    }

    /**
     * Percent-encodes the Markdown-unsafe characters in the final URL string.
     *
     * @since 0.1.0
     */
    private static function percentEncode(string $url): string
    {
        return strtr($url, self::PERCENT_ENCODING);
    }
}
