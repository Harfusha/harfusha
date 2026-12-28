<?php
declare(strict_types=1);

namespace App\Test\Unit;

use App\Support\HttpConditionalResponder;
use PHPUnit\Framework\TestCase;

final class HttpConditionalResponderTest extends TestCase
{
    public function testValidEntityTagListsAndGzipAlias(): void
    {
        $raw = str_repeat('a', 64);
        $tag = '"' . $raw . '"';
        foreach ([
            '*',
            " \t* \t",
            $tag,
            'W/' . $tag,
            '"' . $raw . '-gzip"',
            'W/"' . $raw . '-gzip"',
            '"another,*,opaque", ' . $tag,
            'W/"another,opaque", ' . $tag,
            ',, ' . $tag . ",\t,",
        ] as $value) {
            self::assertTrue(HttpConditionalResponder::matches($value, $raw), $value);
        }
        self::assertTrue(HttpConditionalResponder::matches('"a,b"', 'a,b'));
        self::assertTrue(HttpConditionalResponder::matches("W/\"\xFF,*\"", "\xFF,*"));
    }

    public function testQuotedWildcardAndMalformedListsNeverMatch(): void
    {
        $raw = str_repeat('a', 64);
        $tag = '"' . $raw . '"';
        foreach ([
            '"proxy,*,opaque"',
            'W/"proxy,*,opaque"',
            '"*,other"',
            '""',
            '"other"',
            ', ,',
            '',
            $tag . ', *',
            '*, ' . $tag,
            '*, "other"',
            ', *,',
            $tag . ' "other"',
            $tag . ', malformed',
            $tag . ', "unterminated',
            'malformed, ' . $tag,
            'W/ ' . $tag,
            'w/' . $tag,
            "\"control\tcharacter\", " . $tag,
            "\"line\nbreak\", " . $tag,
        ] as $value) {
            self::assertFalse(HttpConditionalResponder::matches($value, $raw), $value);
        }
    }
}
