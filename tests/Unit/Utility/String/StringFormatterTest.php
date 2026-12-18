<?php

declare(strict_types=1);

namespace CuyZ\Valinor\Tests\Unit\Utility\String;

use CuyZ\Valinor\Tests\Unit\UnitTestCase;
use CuyZ\Valinor\Utility\String\StringFormatter;
use CuyZ\Valinor\Utility\String\StringFormatterError;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;

use function ini_get;
use function ini_set;

final class StringFormatterTest extends UnitTestCase
{
    #[RequiresPhpExtension('intl')]
    public function test_wrong_intl_format_throws_exception(): void
    {
        $this->expectException(StringFormatterError::class);
        $this->expectExceptionMessage('Message formatter error using `some {wrong.format}`');

        StringFormatter::format('en', 'some {wrong.format}', []);
    }

    #[RequiresPhpExtension('intl')]
    public function test_wrong_intl_format_throws_exception_with_intl_exception(): void
    {
        $oldIni = ini_get('intl.use_exceptions');
        try {
            ini_set('intl.use_exceptions', '1');
            $this->expectException(StringFormatterError::class);
            $this->expectExceptionMessage('Message formatter error using `some {wrong.format}`');

            StringFormatter::format('en', 'some {wrong.format}', []);
        } finally {
            ini_set('intl.use_exceptions', $oldIni);
        }
    }

    #[RequiresPhpExtension('intl')]
    public function test_invalid_utf8_message_body_throws_exception(): void
    {
        $this->expectException(StringFormatterError::class);

        StringFormatter::format('en', "some \xB1 {value}", ['value' => 'foo']);
    }

    #[RequiresPhpExtension('intl')]
    #[DataProvider('parameter_data_provider')]
    public function test_only_invalid_utf8_bytes_are_replaced_in_parameters(string $value, string $expected): void
    {
        self::assertSame("some $expected", StringFormatter::format('en', 'some {value}', ['value' => $value]));
    }

    public static function parameter_data_provider(): iterable
    {
        yield 'invalid byte' => [
            'value' => "foo\xB1bar",
            'expected' => "foo\u{FFFD}bar",
        ];

        yield 'truncated sequence' => [
            'value' => "foo\xE2\x82",
            'expected' => "foo\u{FFFD}",
        ];

        yield 'surrogate' => [
            'value' => "foo\xED\xA0\x80",
            'expected' => "foo\u{FFFD}",
        ];

        yield 'valid multibyte characters' => [
            'value' => "\u{E9}t\u{E9} \u{FFFF} 🦄",
            'expected' => "\u{E9}t\u{E9} \u{FFFF} 🦄",
        ];

        yield 'HTML characters' => [
            'value' => <<<'TXT'
            <a href="#" title='foo'>&amp; &lt; &quot; &#039; &</a>
            TXT,
            'expected' => <<<'TXT'
            <a href="#" title='foo'>&amp; &lt; &quot; &#039; &</a>
            TXT,
        ];
    }

    public function test_wrong_message_body_format_throws_exception(): void
    {
        $this->expectException(StringFormatterError::class);
        $this->expectExceptionMessage('Message formatter error using `some message with {invalid format}`');

        StringFormatter::format('en', 'some message with {invalid format}');
    }
}
