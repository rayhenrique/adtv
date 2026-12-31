<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Str;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

class HtmlSanitizerService
{
    private const HTML_TAG_PATTERN = '/<\/?[a-z][a-z0-9]*(?:\s[^>]*)?\/?>/i';

    private const MARKDOWN_PATTERN = '/(?:^|\n)\s{0,3}(?:#{1,6}\s+\S|>\s+\S|(?:[-*+]|\d+\.)\s+\S)|\*\*[^*\n]+\*\*|__[^_\n]+__|(?<!\*)\*[^*\n]+\*(?!\*)|\[[^\]]+\]\(https?:\/\/[^)\s]+\)/';

    private readonly HtmlSanitizer $sanitizer;

    public function __construct()
    {
        $config = (new HtmlSanitizerConfig)
            ->allowSafeElements()
            ->allowRelativeLinks()
            ->allowRelativeMedias()
            ->allowLinkSchemes(['https', 'http', 'mailto', 'tel'])
            ->allowMediaSchemes(['https', 'http'])
            ->allowElement('iframe', ['src', 'title', 'width', 'height', 'allow', 'allowfullscreen', 'loading', 'referrerpolicy'])
            ->allowAttribute('class', '*')
            ->allowAttribute('target', 'a')
            ->allowAttribute('rel', 'a')
            ->forceAttribute('a', 'rel', 'noopener noreferrer')
            ->dropElement('script')
            ->dropElement('style')
            ->dropElement('object')
            ->dropElement('embed')
            ->dropElement('form')
            ->dropElement('input')
            ->dropElement('button');

        $this->sanitizer = new HtmlSanitizer($config);
    }

    public function sanitize(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        $input = trim($html);

        if ($this->isPureMarkdown($input)) {
            $input = $this->convertMarkdownToHtml($input);
        }

        $sanitized = $this->sanitizer->sanitize($input);
        $sanitized = $this->normalizeAnchorTargets($sanitized);

        // Restrict iframes strictly to official YouTube embed URLs
        $sanitized = preg_replace_callback(
            '/<iframe\b[^>]*>.*?<\/iframe>/is',
            static function (array $matches): string {
                $iframe = $matches[0];

                if (preg_match('/\bsrc=["\'](https:\/\/(?:www\.)?(?:youtube\.com|youtube-nocookie\.com)\/embed\/[A-Za-z0-9_-]{6,32}[^"\']*)["\']/i', $iframe) === 1) {
                    return $iframe;
                }

                return '';
            },
            $sanitized,
        ) ?? $sanitized;

        return trim($sanitized);
    }

    public function isPureMarkdown(string $content): bool
    {
        if (preg_match(self::HTML_TAG_PATTERN, $content) === 1) {
            return false;
        }

        return preg_match(self::MARKDOWN_PATTERN, $content) === 1;
    }

    private function convertMarkdownToHtml(string $markdown): string
    {
        $converted = Str::markdown($markdown, [
            'html_input' => 'escape',
            'allow_unsafe_links' => false,
        ]);

        // Keep editorial heading hierarchy consistent with H2/H3
        $converted = preg_replace('/<h1\b[^>]*>/i', '<h2>', $converted) ?? $converted;
        $converted = preg_replace('/<\/h1>/i', '</h2>', $converted) ?? $converted;
        $converted = preg_replace('/<h[4-6]\b[^>]*>/i', '<h3>', $converted) ?? $converted;
        $converted = preg_replace('/<\/h[4-6]>/i', '</h3>', $converted) ?? $converted;

        return $converted;
    }

    private function normalizeAnchorTargets(string $html): string
    {
        return preg_replace_callback(
            '/<a\b([^>]*)>/i',
            static function (array $matches): string {
                $attrs = $matches[1];

                // Strip any target attribute other than _blank
                $attrs = preg_replace('/\s+target=["\'](?!_blank["\'])[^"\']*["\']/i', '', $attrs) ?? $attrs;

                $isExternalHttp = preg_match('/\bhref=["\']https?:\/\//i', $attrs) === 1;
                $hasTargetBlank = preg_match('/\btarget=["\']_blank["\']/i', $attrs) === 1;

                if ($isExternalHttp && ! $hasTargetBlank) {
                    $attrs .= ' target="_blank"';
                }

                return '<a'.$attrs.'>';
            },
            $html,
        ) ?? $html;
    }
}
