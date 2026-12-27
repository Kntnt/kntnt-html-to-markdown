<?php

declare(strict_types=1);

use Kntnt\HtmlToMarkdown\Converter\UrlResolver;

// Ported from upstream's converter TestDefaultAssembleAbsoluteURL.
test('relative and absolute URLs resolve like upstream', function (string $tagName, string $input, string $domain, string $expected): void {
    expect(UrlResolver::assembleAbsoluteUrl($tagName, $input, $domain))->toBe($expected);
})->with([
    'with whitespaces around' => ['', "  example.com  \n  ", '', 'example.com'],
    'empty fragment' => ['a', '#', '', '#'],
    'fragment' => ['a', '#heading', '', '#heading'],
    'fragment with space' => ['a', '#my heading', '', '#my%20heading'],
    'no domain' => ['a', '/page.html?key=val#hash', '', '/page.html?key=val#hash'],
    'with domain' => ['a', '/page.html?key=val#hash', 'test.com', 'http://test.com/page.html?key=val#hash'],
    'with http domain' => ['a', '/page.html?key=val#hash', 'http://test.com', 'http://test.com/page.html?key=val#hash'],
    'with https domain' => ['a', '/page.html?key=val#hash', 'https://test.com', 'https://test.com/page.html?key=val#hash'],
    'with domain that includes path' => ['a', '/page.html?key=val#hash', 'https://test.com/random_stuff', 'https://test.com/page.html?key=val#hash'],
    'data uri' => ['a', 'data:image/gif;base64,R0lGODlhEAAQAMQAAORHHOVSKudfOulrSOp3WOyDZu6QdvCchPGolfO0o/XBs/fNwfjZ0frl3/zy7////wAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAACH5BAkAABAALAAAAAAQABAAAAVVICSOZGlCQAosJ6mu7fiyZeKqNKToQGDsM8hBADgUXoGAiqhSvp5QAnQKGIgUhwFUYLCVDFCrKUE1lBavAViFIDlTImbKC5Gm2hB0SlBCBMQiB0UjIQA7', 'test.com', 'data:image/gif;base64,R0lGODlhEAAQAMQAAORHHOVSKudfOulrSOp3WOyDZu6QdvCchPGolfO0o/XBs/fNwfjZ0frl3/zy7////wAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAACH5BAkAABAALAAAAAAQABAAAAVVICSOZGlCQAosJ6mu7fiyZeKqNKToQGDsM8hBADgUXoGAiqhSvp5QAnQKGIgUhwFUYLCVDFCrKUE1lBavAViFIDlTImbKC5Gm2hB0SlBCBMQiB0UjIQA7'],
    'data uri (with spaces)' => ['a', "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 56 56' width='56' height='56' %3E%3C/svg%3E", 'test.com', "data:image/svg+xml,%3Csvg%20xmlns='http://www.w3.org/2000/svg'%20viewBox='0%200%2056%2056'%20width='56'%20height='56'%20%3E%3C/svg%3E"],
    'URI scheme' => ['a', 'slack://open?team=abc', 'test.com', 'slack://open?team=abc'],
    'already with http' => ['a', 'http://www.example.com', 'test.com', 'http://www.example.com'],
    'already with https' => ['a', 'https://www.example.com', 'test.com', 'https://www.example.com'],
    'query parameters' => ['', 'https://www.example.com?a=1&c=2&b=3&x=&y', 'test.com', 'https://www.example.com?a=1&c=2&b=3&x=&y'],
    'invalid url with space' => ['', 'https://Open Demo', '', 'https://Open%20Demo'],
    'invalid url with space and brackets' => ['', 'https://Open [foo](uri) Demo', '', 'https://Open%20%5Bfoo%5D%28uri%29%20Demo'],
    'mailto' => ['a', 'mailto:hi@example.com?subject=Mail&cc=someoneelse@example.com', 'test.com', 'mailto:hi@example.com?subject=Mail&cc=someoneelse%40example.com'],
    'invalid url with newline in mailto' => ['a', "mailto:hi@example.com?body=Hello\nJohannes", 'test.com', 'mailto:hi@example.com?body=Hello%0AJohannes'],
    'mailto with already encoded space' => ['a', 'mailto:hi@example.com?subject=Hello%20Johannes', 'test.com', 'mailto:hi@example.com?subject=Hello%20Johannes'],
    'mailto with raw space' => ['a', 'mailto:hi@example.com?subject=Greetings to Johannes', 'test.com', 'mailto:hi@example.com?subject=Greetings%20to%20Johannes'],
    'mailto with german umlaut' => ['a', 'mailto:hi@example.com?subject=Sie können gern einen Screenshot anhängen', 'test.com', 'mailto:hi@example.com?subject=Sie%20k%C3%B6nnen%20gern%20einen%20Screenshot%20anh%C3%A4ngen'],
    'mailto with link' => ['a', 'mailto:hi@example.com?body=Article: www.website.com/page.html', 'test.com', 'mailto:hi@example.com?body=Article%3A%20www.website.com%2Fpage.html'],
    'brackets inside link #1' => ['a', 'foo(and(bar)', '', 'foo%28and%28bar%29'],
    'brackets inside link #2' => ['a', '[foo](uri)', '', '%5Bfoo%5D%28uri%29'],
]);

// Fidelity tests for the hand-ported RFC 3986 §5.2 reference resolution
// (Url::resolveReference). Upstream's fixtures only resolve absolute-path
// references, so these cover the relative-reference and dot-segment paths;
// every expected value is what Go's net/url produces.
test('relative references resolve against the base domain like Go net/url', function (string $tagName, string $input, string $domain, string $expected): void {
    expect(UrlResolver::assembleAbsoluteUrl($tagName, $input, $domain))->toBe($expected);
})->with([
    'relative reference merged onto base path' => ['a', 'baz.html', 'https://test.com/foo/bar', 'https://test.com/foo/baz.html'],
    'current-directory segment is dropped' => ['a', './page.html', 'https://test.com/a/b', 'https://test.com/a/page.html'],
    'parent segment climbs one level' => ['a', '../images/logo.png', 'https://test.com/foo/bar/', 'https://test.com/foo/images/logo.png'],
    'excess parent segments clamp at root' => ['a', '../../../etc', 'https://test.com/a', 'https://test.com/etc'],
    'protocol-relative reference keeps its own authority' => ['a', '//cdn.example.com/lib.js', 'https://test.com', 'https://cdn.example.com/lib.js'],
    'query-only reference replaces the base query' => ['a', '?x=1', 'https://test.com/page', 'https://test.com/page?x=1'],
    'fragment-only reference inherits the base query' => ['a', '#frag', 'https://test.com/p?base=1', 'https://test.com/p?base=1#frag'],
]);

// Fidelity tests for the escaping that Go's net/url applies when it parses a URL
// and writes it back (src/Internal/NetUrl). Every expected value is the output
// of upstream's html2markdown v2.5.3.
test('URLs are parsed and escaped like Go net/url', function (string $tagName, string $input, string $domain, string $expected): void {
    expect(UrlResolver::assembleAbsoluteUrl($tagName, $input, $domain))->toBe($expected);
})->with([
    'non-ASCII path' => ['a', '/å', '', '/%C3%A5'],
    'non-ASCII host, path and fragment' => ['a', 'https://exämple.com/å#ö', '', 'https://ex%C3%A4mple.com/%C3%A5#%C3%B6'],
    'non-ASCII path and query' => ['a', '/sök?q=å ä', '', '/s%C3%B6k?q=%C3%A5%20%C3%A4'],
    'non-ASCII relative path against a domain' => ['a', 'bilder/å.png', 'https://test.com/sidor/om', 'https://test.com/sidor/bilder/%C3%A5.png'],
    'non-ASCII path in the domain' => ['a', 'b.html', 'https://test.com/å/a.html', 'https://test.com/%C3%A5/b.html'],
    'already escaped path is kept' => ['a', '/a%C3%A5/%2F', '', '/a%C3%A5/%2F'],
    'escaped slash is kept in a valid path' => ['a', '/a%2Fb', '', '/a%2Fb'],
    'path with an unsafe character is decoded and re-escaped' => ['a', '/a%2Fb/å', '', '/a/b/%C3%A5'],
    'punctuation outside the path set' => ['a', '/a"b|c^d{e}f`g\\h', '', '/a%22b%7Cc%5Ed%7Be%7Df%60g%5Ch'],
    'malformed escape leaves the URL as written' => ['a', '/å%', '', '/å%'],
    'malformed escape in the fragment leaves the URL as written' => ['a', '/å#%zz', '', '/å#%zz'],
    'second hash belongs to the fragment' => ['a', '/a#b#c', '', '/a#b%23c'],
    'empty fragment is dropped' => ['a', '/page#', '', '/page'],
    'empty query is kept' => ['a', '/page?', '', '/page?'],
    'scheme is lowercased' => ['a', 'HTTPS://Example.com/A', '', 'https://Example.com/A'],
    'opaque part is left alone' => ['a', 'mailto:å@example.com', '', 'mailto:å@example.com'],
    'data URI with an uppercase scheme' => ['a', 'DATA:text/plain,å b', '', 'DATA:text/plain,å%20b'],
    'userinfo is escaped' => ['a', 'https://user:p@ss@example.com/', '', 'https://user:p%40ss@example.com/'],
    'userinfo with non-ASCII is invalid' => ['a', 'https://ü:p@example.com/å', '', 'https://ü:p@example.com/å'],
    'invalid port leaves the URL as written' => ['a', 'https://example.com:80a/å', '', 'https://example.com:80a/å'],
    'second colon in an https host is invalid' => ['a', 'https://example.com:80:90/å', '', 'https://example.com:80:90/å'],
    'IPv6 host' => ['a', 'https://[::1]:8080/å', '', 'https://%5B::1%5D:8080/%C3%A5'],
    'IPv6 host with a zone' => ['a', 'https://[fe80::1%25en0]/å', '', 'https://%5Bfe80::1%25en0%5D/%C3%A5'],
    'IPv4 in brackets is invalid' => ['a', 'https://[1.2.3.4]/å', '', 'https://%5B1.2.3.4%5D/å'],
    'colon in the first relative segment is invalid' => ['a', '1a:b/å', '', '1a:b/å'],
    'absolute URL loses its dot segments against a domain' => ['a', 'https://example.com/a/../b', 'test.com', 'https://example.com/b'],
    'absolute URL keeps its dot segments without a domain' => ['a', 'https://example.com/a/../b', '', 'https://example.com/a/../b'],
    'bare question mark replaces the query and fragment' => ['a', '?', 'https://test.com/p?q=1#f', 'https://test.com/p?'],
    'path that would read as an authority' => ['a', 'https:////example.com', '', 'https:////example.com'],
    'control character leaves the URL as written' => ['a', "/å\x7F", '', "/å\x7F"],
]);

// Ported from upstream's converter TestParseAndEncodeQuery.
test('query strings are re-encoded while preserving order', function (string $input, string $expected): void {
    expect(UrlResolver::parseAndEncodeQuery($input))->toBe($expected);
})->with([
    'empty string' => ['', ''],
    'one pair' => ['a=1', 'a=1'],
    'multiple pairs' => ['a=1&b=2&c=3', 'a=1&b=2&c=3'],
    'keep order of multiple pairs' => ['a=1&c=2&b=3', 'a=1&c=2&b=3'],
    'encode a space' => ['a=hello world&b=hello', 'a=hello+world&b=hello'],
    'value with space is encoded with percent' => ['key=%20', 'key=+'],
    'key with space is encoded with percent' => ['%20=value', '+=value'],
    'key with space is encoded with plus' => ['key=+', 'key=+'],
    'value with space is encoded with plus' => ['+=value', '+=value'],
    'continue on error at value' => ['a=1&b=%&c=hello world', 'a=1&b=%&c=hello+world'],
    'continue on error at key' => ['a=1&%=2&c=hello world', 'a=1&%=2&c=hello+world'],
]);
