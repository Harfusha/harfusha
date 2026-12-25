<?php
declare(strict_types=1);

namespace App\Test\Unit;

use App\Support\Language;
use DOMDocument;
use DOMXPath;
use PHPUnit\Framework\TestCase;

final class PublicThemeControlsTest extends TestCase
{
    private function render(string $locale): string
    {
        $view = new class {
            public function fetch(string $name): string
            {
                return '<article>Fixture content</article>';
            }

            public function render(string $locale): string
            {
                $lang = new Language($locale);
                $title = 'Fixture';
                $description = 'Fixture description';
                $route = '/';
                ob_start();
                try {
                    require dirname(__DIR__, 2) . '/templates/layout/default.php';
                    return (string)ob_get_contents();
                } finally {
                    ob_end_clean();
                }
            }
        };
        return $view->render($locale);
    }

    public function testThemeControlsHaveClearMobileLabelAndAreProgressivelyEnhanced(): void
    {
        foreach (['cs' => 'Světlý motiv', 'en' => 'Light theme'] as $locale => $label) {
            $dom = new DOMDocument();
            $previous = libxml_use_internal_errors(true);
            try {
                self::assertTrue($dom->loadHTML('<?xml encoding="UTF-8">' . $this->render($locale)));
            } finally {
                libxml_clear_errors();
                libxml_use_internal_errors($previous);
            }
            $xpath = new DOMXPath($dom);
            $toggles = $xpath->query('//button[@data-theme-toggle]');
            self::assertNotFalse($toggles);
            self::assertSame(2, $toggles->length);
            foreach ($toggles as $toggle) {
                self::assertInstanceOf(\DOMElement::class, $toggle);
                self::assertTrue($toggle->hasAttribute('hidden'), 'A server-rendered control must not promise a JS-only action.');
                self::assertSame($label, $toggle->getAttribute('aria-label'));
                self::assertFalse($toggle->hasAttribute('aria-pressed'), 'The browser preference is not known before enhancement.');
            }
            $mobile = $xpath->query('//details[contains(@class,"mobile-menu")]//button[@data-theme-toggle]')->item(0);
            self::assertInstanceOf(\DOMElement::class, $mobile);
            self::assertStringContainsString($label, $mobile->textContent);
            $links = $xpath->query('//details[contains(@class,"mobile-menu")]//a[@hreflang]');
            self::assertNotFalse($links);
            self::assertSame(1, $links->length);
            $languageLink = $links->item(0);
            self::assertInstanceOf(\DOMElement::class, $languageLink);
            self::assertFalse($languageLink->hasAttribute('hidden'), 'The real language link remains usable without JS.');
        }
        $css = file_get_contents(dirname(__DIR__, 2) . '/webroot/assets/css/portfolio.css');
        self::assertIsString($css);
        self::assertMatchesRegularExpression('/\.mobile-menu nav \.theme-toggle\s*\{[^}]*min-height:\s*44px/s', $css);
        self::assertMatchesRegularExpression('/@media \(prefers-color-scheme: light\)\s*\{\s*:root:not\(\[data-theme="dark"\]\) body\[data-language\]\s*\{\s*color-scheme:\s*light;/s', $css);
    }
}
