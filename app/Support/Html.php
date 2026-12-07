<?php

namespace App\Support;

/**
 * Very small, dependency-free HTML cleaner for the rich-text-ish content that
 * staff type into plain textareas (articles, announcements, organization text).
 *
 * There is no HTML purifier package installed in this project, so instead of
 * pretending to be a full sanitizer this class is deliberately conservative:
 * everything that is not on the allow-list below is dropped, tags are re-emitted
 * from scratch (attribute values are re-escaped), and dangerous schemes
 * (javascript:, data:, vbscript:) never survive.
 *
 * Content saved through this helper is stored already clean, so the database can
 * be rendered with `{!! !!}` without re-running the filter. Views still re-run it
 * for defence in depth when the row was created outside the admin forms
 * (e.g. the demo seeder).
 */
class Html
{
    /** Tags a staff member may use. Anything else is flattened to plain text. */
    private const ALLOWED_TAGS = [
        'p' => [], 'br' => [], 'strong' => [], 'b' => [], 'em' => [], 'i' => [], 'u' => [],
        's' => [], 'ul' => [], 'ol' => [], 'li' => [], 'blockquote' => [],
        'h3' => [], 'h4' => [], 'h5' => [], 'hr' => [], 'a' => ['href', 'title', 'target', 'rel'],
    ];

    /** Clean untrusted HTML coming from a form field. */
    public static function sanitize(?string $html): string
    {
        $html = trim((string) $html);

        if ($html === '') {
            return '';
        }

        // Decode entities that were double-escaped by a paste from another CMS, then
        // work on the raw markup so `<script>` cannot hide behind &lt;script&gt;.
        $html = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $html = self::stripDangerousBlocks($html);
        $html = strip_tags($html, implode('', array_map(
            fn (string $tag) => "<{$tag}>",
            array_keys(self::ALLOWED_TAGS)
        )));

        return self::balanceTags(self::rebuildTags($html));
    }

    /**
     * Drop closing tags whose opening twin was removed by the filter (a dropped
     * `<a href="javascript:…">` would otherwise leave a stray `</a>`).
     */
    private static function balanceTags(string $html): string
    {
        foreach (array_keys(self::ALLOWED_TAGS) as $tag) {
            $quoted = preg_quote($tag, '#');

            $opens = (int) preg_match_all('/<' . $quoted . '(?=[\s>])/i', $html);
            $closers = (int) preg_match_all('/<\/' . $quoted . '\s*>/i', $html);

            while ($closers > $opens) {
                $html = preg_replace('/(.*)<\/' . $quoted . '\s*>(?!.*<\/' . $quoted . '\s*>)/is', '$1', $html, 1) ?? $html;
                $closers--;
            }
        }

        return $html;
    }

    /**
     * Plain text preview/excerpt built from cleaned content.
     */
    public static function toText(?string $html, int $limit = 500): string
    {
        $text = preg_replace('/<(?:br|hr)\s*\/?>/i', ' ', (string) self::sanitize($html)) ?? '';
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = trim(preg_replace('/\s+/u', ' ', $text) ?? '');

        return mb_strimwidth($text, 0, $limit, '…');
    }

    /** Remove whole elements that must never exist, including their inner text. */
    private static function stripDangerousBlocks(string $html): string
    {
        $removals = ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'svg', 'math', 'link', 'meta', 'base'];

        foreach ($removals as $tag) {
            $html = preg_replace('#<' . $tag . '\b[^>]*>.*?</' . $tag . '\s*>#is', ' ', $html) ?? $html;
            $html = preg_replace('#<' . $tag . '\b[^>]*/?>#is', ' ', $html) ?? $html;
        }

        return $html;
    }

    /**
     * Walk the surviving tags and re-render them from the allow-list, so an
     * attribute that was not whitelisted (onclick, style, src on a bad host …)
     * is silently dropped instead of being trusted.
     */
    private static function rebuildTags(string $html): string
    {
        return preg_replace_callback(
            '#</?([a-z0-9]+)([^>]*)>#i',
            function (array $match): string {
                $tag = strtolower($match[1]);

                if (! array_key_exists($tag, self::ALLOWED_TAGS)) {
                    return '';
                }

                if (str_starts_with($match[0], '</')) {
                    return "</{$tag}>";
                }

                if (in_array($tag, ['br', 'hr'], true)) {
                    return "<{$tag}>";
                }

                if ($tag !== 'a') {
                    // p, ul, ol, li, strong, … carry no attributes at all.
                    return "<{$tag}>";
                }

                $attributes = self::parseAttributes($match[2]);
                $href = self::safeUrl($attributes['href'] ?? '');

                if ($href === '') {
                    return '';
                }

                $title = $attributes['title'] ?? '';
                $blank = stripos($attributes['target'] ?? '', '_blank') !== false;

                return '<a href="' . htmlspecialchars($href, ENT_QUOTES, 'UTF-8') . '"'
                    . ($title !== '' ? ' title="' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '"' : '')
                    . ($blank ? ' target="_blank"' : '')
                    . ' rel="noopener noreferrer nofollow">';
            },
            $html
        ) ?? '';
    }

    /** @return array<string, string> only whitelisted attribute names survive */
    private static function parseAttributes(string $raw): array
    {
        $out = [];
        $allowed = self::ALLOWED_TAGS['a'];

        preg_match_all('/([a-z0-9-]+)\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s"\']+))/i', $raw, $matches, PREG_SET_ORDER);

        foreach ($matches as $m) {
            $key = strtolower($m[1]);

            if (! in_array($key, $allowed, true)) {
                continue;
            }

            $value = $m[2] ?? '';
            $value = $value !== '' ? $value : ($m[3] ?? '');
            $value = $value !== '' ? $value : ($m[4] ?? '');

            $out[$key] = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }

        return $out;
    }

    /** Only http(s)/mailto links survive. */
    private static function safeUrl(string $url): string
    {
        $url = trim(preg_replace('/[\x00-\x1F\x7F]/u', '', $url) ?? '');

        if ($url === '' || preg_match('/^(?:javascript|vbscript|data|file|gopher)\s*:/i', $url)) {
            return '';
        }

        if (preg_match('#^/[^/\\\\]#', $url) || str_starts_with($url, '#')) {
            return $url;
        }

        return preg_match('#^https?://#i', $url) ? $url : '';
    }
}
