<?php

declare(strict_types=1);

namespace Kntnt\HtmlToMarkdown\Internal\NetUrl;

/**
 * A parsed URL that writes itself back the way Go's `net/url` does.
 *
 * A port of the parts of `url.URL` that upstream's `converter/url.go` relies
 * on: `Parse`, `ResolveReference` and `String`. Go decodes the components on
 * parsing and escapes them again on writing. This class does both on parsing
 * and holds each component in its written form, which gives the same result.
 *
 * It follows Go 1.27, the version upstream's v2.5.3 binaries are built with.
 *
 * @since 0.1.4
 */
final class Url
{
    /**
     * @since 0.1.4
     *
     * @param string $scheme The scheme in lower case, or "" when there is none.
     * @param string $opaque What follows the scheme when it is not a path, as in "mailto:".
     * @param ?string $userInfo The user name and password, or null when there is no "@".
     * @param string $host The host and port, or "" when there is none.
     * @param string $path The path.
     * @param bool $hasNoAuthority Whether a scheme is followed directly by a path, as in "file:/a".
     * @param bool $hasEmptyQuery Whether the URL ends in a bare "?".
     * @param string $rawQuery The query as written.
     * @param string $fragment The fragment, or "" when there is none.
     */
    private function __construct(
        public private(set) string $scheme = '',
        private string $opaque = '',
        private ?string $userInfo = null,
        public private(set) string $host = '',
        private string $path = '',
        private bool $hasNoAuthority = false,
        private bool $hasEmptyQuery = false,
        public private(set) string $rawQuery = '',
        private string $fragment = '',
    ) {
    }

    /**
     * Parses a URL or a relative reference, or returns null when it is invalid.
     *
     * @since 0.1.4
     */
    public static function parse(string $rawUrl): ?self
    {
        [$rest, $rawFragment] = self::cut($rawUrl, '#');

        // Reject control characters and a missing scheme before a colon.
        if (preg_match('#[\x00-\x1F\x7F]|^:#', $rest) === 1) {
            return null;
        }

        $url = new self();

        // Split off the scheme.
        if (preg_match('#^([A-Za-z][A-Za-z0-9+.\-]*):#', $rest, $matches) === 1) {
            $url->scheme = strtolower($matches[1]);
            $rest = substr($rest, strlen($matches[0]));
        }

        // Split off the query, and remember a bare "?" since it is written back.
        $url->hasEmptyQuery = str_ends_with($rest, '?') && substr_count($rest, '?') === 1;
        [$rest, $url->rawQuery] = self::cut($rest, '?');

        // Take the fragment, which must hold valid escapes.
        $fragment = self::normalize($rawFragment, UrlEncoding::Fragment);
        if ($fragment === null) {
            return null;
        }
        $url->fragment = $fragment;

        // Without a leading slash, a scheme makes the rest opaque. In a relative
        // reference, a colon in the first segment would read as a scheme.
        if (!str_starts_with($rest, '/')) {
            if ($url->scheme !== '') {
                $url->opaque = $rest;

                return $url;
            }
            if (str_contains(self::cut($rest, '/')[0], ':')) {
                return null;
            }
        }

        // Split off the authority. Three slashes start one only after a scheme.
        if (str_starts_with($rest, '//') && ($url->scheme !== '' || !str_starts_with($rest, '///'))) {
            $length = strcspn($rest, '/', 2);
            if (!$url->parseAuthority(substr($rest, 2, $length))) {
                return null;
            }
            $rest = substr($rest, 2 + $length);
        } elseif ($url->scheme !== '') {
            $url->hasNoAuthority = true;
        }

        // What remains is the path, which must hold valid escapes.
        $path = self::normalize($rest, UrlEncoding::Path);
        if ($path === null) {
            return null;
        }
        $url->path = $path;

        return $url;
    }

    /**
     * Returns a copy with another query, written exactly as given.
     *
     * @since 0.1.4
     */
    public function withRawQuery(string $rawQuery): self
    {
        $url = clone $this;
        $url->rawQuery = $rawQuery;

        return $url;
    }

    /**
     * Resolves a reference against this URL, which must have a host.
     *
     * An absolute reference stays itself but loses its dot segments.
     *
     * @since 0.1.4
     */
    public function resolveReference(self $reference): self
    {
        $url = clone $reference;

        // A reference with a scheme or an authority of its own replaces the base.
        if ($reference->scheme !== '' || $reference->host !== '' || $reference->userInfo !== null) {
            $url->scheme = $reference->scheme !== '' ? $reference->scheme : $this->scheme;
            $url->path = self::resolvePath($reference->path, '');

            return $url;
        }

        // A reference with neither path nor query inherits the query, and the
        // fragment too when it has none.
        if ($reference->path === '' && !$reference->hasEmptyQuery && $reference->rawQuery === '') {
            $url->rawQuery = $this->rawQuery;
            if ($reference->fragment === '') {
                $url->fragment = $this->fragment;
            }
        }

        $url->scheme = $this->scheme;
        $url->host = $this->host;
        $url->userInfo = $this->userInfo;
        $url->path = self::resolvePath($this->path, $reference->path);

        return $url;
    }

    /**
     * Writes the URL.
     *
     * @since 0.1.4
     */
    public function toString(): string
    {
        $result = $this->scheme !== '' ? $this->scheme . ':' : '';
        $result .= $this->opaque !== '' ? $this->opaque : $this->hierarchicalPart();

        // Write the query and the fragment when there is something to write.
        if ($this->hasEmptyQuery || $this->rawQuery !== '') {
            $result .= '?' . $this->rawQuery;
        }
        if ($this->fragment !== '') {
            $result .= '#' . $this->fragment;
        }

        return $result;
    }

    /**
     * Writes the authority and the path, so that they read back as the same
     * authority and path.
     *
     * @since 0.1.4
     */
    private function hierarchicalPart(): string
    {
        // Without an authority, escape a leading slash that would start one, and
        // keep a colon in the first relative segment from reading as a scheme.
        if ($this->host === '' && $this->userInfo === null) {
            if ($this->hasNoAuthority) {
                return str_starts_with($this->path, '//') ? '%2F' . substr($this->path, 1) : $this->path;
            }
            if ($this->scheme !== '') {
                return $this->path !== '' ? '//' . $this->path : '';
            }

            return str_contains(self::cut($this->path, '/')[0], ':') ? './' . $this->path : $this->path;
        }

        // A host is always followed by a rooted path.
        $userInfo = $this->userInfo !== null ? $this->userInfo . '@' : '';
        $separator = $this->host !== '' && $this->path !== '' && !str_starts_with($this->path, '/') ? '/' : '';

        return '//' . $userInfo . $this->host . $separator . $this->path;
    }

    /**
     * Reads the user information and the host, or returns false when either is
     * invalid.
     *
     * @since 0.1.4
     */
    private function parseAuthority(string $authority): bool
    {
        // The last "@" ends the user information, so a password may contain one.
        $at = strrpos($authority, '@');
        $host = $this->parseHost($at === false ? $authority : substr($authority, $at + 1));
        if ($host === null) {
            return false;
        }
        $this->host = UrlEncoding::Host->escape($host);
        if ($at === false) {
            return true;
        }

        // Go accepts only these characters in the user information.
        $userInfo = substr($authority, 0, $at);
        if (preg_match('#^[A-Za-z0-9\-._:~!$&\'()*+,;=%@]*$#D', $userInfo) !== 1) {
            return false;
        }

        // Escape the user name and the password separately.
        $parts = [];
        foreach (explode(':', $userInfo, 2) as $part) {
            $decoded = UrlEncoding::UserPassword->unescape($part);
            if ($decoded === null) {
                return false;
            }
            $parts[] = UrlEncoding::UserPassword->escape($decoded);
        }
        $this->userInfo = implode(':', $parts);

        return true;
    }

    /**
     * Decodes a host with an optional port, or returns null when it is invalid.
     *
     * @since 0.1.4
     */
    private function parseHost(string $host): ?string
    {
        // A bracket may only open an IPv6 address at the very start.
        $bracket = strrpos($host, '[');
        if ($bracket !== false) {
            return $bracket === 0 ? self::parseIpLiteral($host) : null;
        }

        // Go allows a list of hosts with ports, except for the web's schemes.
        $isWeb = $this->scheme === 'http' || $this->scheme === 'https';
        $colon = $isWeb ? strpos($host, ':') : strrpos($host, ':');
        if ($colon !== false && !self::isPort(substr($host, $colon))) {
            return null;
        }

        return UrlEncoding::Host->unescape($host);
    }

    /**
     * Decodes a bracketed IPv6 address with an optional zone and port, or
     * returns null when it is invalid.
     *
     * @since 0.1.4
     */
    private static function parseIpLiteral(string $host): ?string
    {
        // Split at the closing bracket; only a port may follow it.
        $end = strrpos($host, ']');
        if ($end === false || !self::isPort(substr($host, $end + 1))) {
            return null;
        }

        // Decode the address and the zone, which "%25" introduces.
        $address = substr($host, 1, $end - 1);
        $zoneStart = strpos($address, '%25');
        $zone = $zoneStart === false ? '' : UrlEncoding::Zone->unescape(substr($address, $zoneStart));
        $address = $zoneStart === false ? $address : substr($address, 0, $zoneStart);

        // The address must be IPv6, and a zone must have a name.
        if ($zone === null || $zone === '%' || filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) === false) {
            return null;
        }

        return '[' . $address . $zone . ']' . substr($host, $end + 1);
    }

    /**
     * Whether the value is empty or a colon followed by digits, if any.
     *
     * @since 0.1.4
     */
    private static function isPort(string $value): bool
    {
        return preg_match('#^(?::[0-9]*)?$#D', $value) === 1;
    }

    /**
     * Turns a path or a fragment into the form Go writes, or returns null when
     * it holds a malformed escape.
     *
     * A value that is valid as written is kept. Any other is decoded and then
     * escaped as a whole, which also changes the escapes it already had.
     *
     * @since 0.1.4
     */
    private static function normalize(string $value, UrlEncoding $encoding): ?string
    {
        $decoded = $encoding->unescape($value);

        // Go writes the path "*" as it is, however it was spelled.
        return match (true) {
            $decoded === null => null,
            $decoded === '*' && $encoding === UrlEncoding::Path => '*',
            $encoding->isValidEscaping($value) => $value,
            default => $encoding->escape($decoded),
        };
    }

    /**
     * Merges a reference path onto a base path and removes the dot segments.
     *
     * The result starts with a slash unless both paths are empty.
     *
     * @since 0.1.4
     */
    private static function resolvePath(string $base, string $reference): string
    {
        // Replace what follows the last slash of the base, unless the reference
        // is empty or rooted.
        $full = match (true) {
            $reference === '' => $base,
            str_starts_with($reference, '/') => $reference,
            default => substr($base, 0, (int) strrpos('/' . $base, '/')) . $reference,
        };
        if ($full === '') {
            return '';
        }

        // Rebuild the path segment by segment. No separator is written before
        // the first segment, since the result already starts with a slash.
        $result = '/';
        $isFirst = true;
        $segments = explode('/', $full);
        foreach ($segments as $segment) {
            if ($segment === '.') {
                $isFirst = false;
            } elseif ($segment === '..') {
                $slash = strrpos($result, '/', 1);
                $result = $slash === false ? '/' : substr($result, 0, $slash);
                $isFirst = $result === '/';
            } else {
                $result .= ($isFirst ? '' : '/') . $segment;
                $isFirst = false;
            }
        }

        // A trailing dot segment names a directory.
        if (in_array(end($segments), ['.', '..'], true)) {
            $result .= '/';
        }

        // A rooted path begins with an empty segment, which doubles the slash.
        return str_starts_with($result, '//') ? substr($result, 1) : $result;
    }

    /**
     * Splits a string at the first separator; the second part is "" without one.
     *
     * @since 0.1.4
     *
     * @param non-empty-string $separator
     *
     * @return array{string, string}
     */
    private static function cut(string $value, string $separator): array
    {
        $parts = explode($separator, $value, 2);

        return [$parts[0], $parts[1] ?? ''];
    }
}
