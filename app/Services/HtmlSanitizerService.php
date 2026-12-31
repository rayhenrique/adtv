<?php

declare(strict_types=1);

namespace App\Services;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

class HtmlSanitizerService
{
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

        $sanitized = $this->sanitizer->sanitize($html);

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
}
