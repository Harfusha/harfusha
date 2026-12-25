<?php
declare(strict_types=1);

namespace App\Test\Unit;

use App\Support\Language;
use DOMDocument;
use DOMXPath;
use PHPUnit\Framework\TestCase;

final class TypeSafetyProgressiveTemplateTest extends TestCase
{
    public function testBothRealSignaturesRemainAvailableWithoutJavascript(): void
    {
        foreach (['en', 'cs'] as $locale) {
            $lang = new Language($locale);
            ob_start();
            try {
                require dirname(__DIR__, 2) . '/templates/element/lab_typesafety.php';
                $html = (string)ob_get_contents();
            } finally {
                ob_end_clean();
            }
            $dom = new DOMDocument();
            $previous = libxml_use_internal_errors(true);
            try {
                self::assertTrue($dom->loadHTML('<?xml encoding="UTF-8">' . $html));
            } finally {
                libxml_clear_errors();
                libxml_use_internal_errors($previous);
            }
            $xpath = new DOMXPath($dom);
            self::assertSame(1, $xpath->query('//*[@data-ts-controls and @hidden]')->length);
            self::assertSame(2, $xpath->query('//*[@data-ts-panel and not(@hidden)]')->length);
            foreach (['before', 'after'] as $mode) {
                $panelId = 'type-safety-panel-' . $mode;
                self::assertSame(1, $xpath->query('//*[@id="' . $panelId . '" and @data-ts-panel="' . $mode . '"]')->length);
                self::assertSame(1, $xpath->query('//button[@data-ts-tab="' . $mode . '" and @aria-controls="' . $panelId . '"]')->length);
            }
            $before = $xpath->query('//*[@data-ts-panel="before"]//code')->item(0)->textContent;
            $after = $xpath->query('//*[@data-ts-panel="after"]//code')->item(0)->textContent;
            self::assertStringContainsString('function fetchTable', $before);
            self::assertStringContainsString('@return ($alias is class-string<T> ? T : \Cake\ORM\Table)', $after);
            self::assertStringContainsString('https://github.com/cakephp/cakephp/pull/18957', $html);
            self::assertStringContainsString($locale === 'en' ? 'Open merged PR' : 'Otevřít přijatý PR', $html);
        }
    }
}
