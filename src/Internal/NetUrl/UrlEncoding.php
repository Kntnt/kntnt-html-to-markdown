<?php

declare(strict_types=1);

namespace Kntnt\HtmlToMarkdown\Internal\NetUrl;

/**
 * The part of a URL a string belongs to, which decides how it is escaped.
 *
 * A port of the `encoding` modes in Go's `net/url`. The sets of characters
 * that stay unescaped are Go's own, which differ in places from RFC 3986.
 *
 * @since 0.1.4
 */
enum UrlEncoding
{
    /**
     * A whole path, slashes included.
     *
     * @since 0.1.4
     */
    case Path;

    /**
     * A host name, with or without a port.
     *
     * @since 0.1.4
     */
    case Host;

    /**
     * The zone identifier of an IPv6 address.
     *
     * @since 0.1.4
     */
    case Zone;

    /**
     * A user name or a password.
     *
     * @since 0.1.4
     */
    case UserPassword;

    /**
     * A key or a value in a query, where a space is written as "+".
     *
     * @since 0.1.4
     */
    case QueryComponent;

    /**
     * A fragment.
     *
     * @since 0.1.4
     */
    case Fragment;

    /**
     * Percent-encodes every byte that may not stand as it is in this part.
     *
     * @since 0.1.4
     */
    public function escape(string $value): string
    {
        $escaped = preg_replace_callback(
            '#[^' . $this->permitted() . ']#',
            static fn (array $match): string => '%' . strtoupper(bin2hex($match[0])),
            $value,
        ) ?? $value;

        return $this === self::QueryComponent ? str_replace('%20', '+', $escaped) : $escaped;
    }

    /**
     * Decodes the percent-escapes, or returns null when the value is invalid.
     *
     * A malformed escape is invalid everywhere. A host must also be free of
     * characters that need escaping, and may only escape non-ASCII bytes and
     * the percent sign.
     *
     * @since 0.1.4
     */
    public function unescape(string $value): ?string
    {
        // Reject a percent sign that does not start an escape.
        if (preg_match('#%(?![0-9A-Fa-f]{2})#', $value) === 1) {
            return null;
        }

        // Reject what Go does not accept in a host or a zone.
        if (($this === self::Host || $this === self::Zone) && !$this->isValidHostPart($value)) {
            return null;
        }

        return $this === self::QueryComponent ? urldecode($value) : rawurldecode($value);
    }

    /**
     * Whether a value is already a valid escaping for this part.
     *
     * Go accepts some characters here that {@see escape} would encode, so that
     * a URL which is valid as written keeps its own spelling.
     *
     * @since 0.1.4
     */
    public function isValidEscaping(string $value): bool
    {
        return preg_match('#[^' . $this->permitted() . '!$&\'()*+,;=:@\[\]%]#', $value) === 0;
    }

    /**
     * Whether a host or a zone holds only the characters and the escapes that
     * Go accepts there.
     *
     * @since 0.1.4
     */
    private function isValidHostPart(string $value): bool
    {
        // ASCII characters outside the permitted set must not appear as they are.
        if (preg_match('#[^' . $this->permitted() . '%\x80-\xFF]#', $value) === 1) {
            return false;
        }

        // A host may escape only non-ASCII bytes and the percent sign.
        if ($this === self::Host) {
            return preg_match('#%(?!25)[0-7]#', $value) === 0;
        }

        // A zone may escape only what it could also have written as it is, plus
        // the percent sign and the space.
        preg_match_all('#%[0-9A-Fa-f]{2}#', $value, $matches);
        $escaped = rawurldecode(implode('', $matches[0]));

        return preg_match('#[^' . $this->permitted() . '% ]#', $escaped) === 0;
    }

    /**
     * The characters that stay unescaped, as the body of a PCRE class.
     *
     * @since 0.1.4
     */
    private function permitted(): string
    {
        return 'A-Za-z0-9\-_.~' . match ($this) {
            self::Path => '$&+,/:;=@',
            self::Host, self::Zone => '!"$&\'()*+,:;<=>\[\]',
            self::UserPassword => '$&+,;=',
            self::QueryComponent => '',
            self::Fragment => '!$&()*+,/:;=?@',
        };
    }
}
