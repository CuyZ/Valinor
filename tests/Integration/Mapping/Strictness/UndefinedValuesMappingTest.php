<?php

declare(strict_types=1);

namespace CuyZ\Valinor\Tests\Integration\Mapping\Strictness;

use CuyZ\Valinor\Mapper\MappingError;
use CuyZ\Valinor\Tests\Integration\IntegrationTestCase;
use PHPUnit\Framework\Attributes\TestWith;
use stdClass;

use function count;

final class UndefinedValuesMappingTest extends IntegrationTestCase
{
    #[TestWith(['type' => 'array{foo: string, bar: array<string>}', 'value' => ['foo' => 'foo'], 'expected' => ['foo' => 'foo', 'bar' => []]])]
    #[TestWith(['type' => 'array{foo: string, bar: array<string>}', 'value' => ['foo' => 'foo', 'bar' => null], 'expected' => ['foo' => 'foo', 'bar' => []]])]
    #[TestWith(['type' => 'array{foo: string, bar: list<string>}', 'value' => ['foo' => 'foo'], 'expected' => ['foo' => 'foo', 'bar' => []]])]
    #[TestWith(['type' => 'array{foo: string, bar: list<string>}', 'value' => ['foo' => 'foo', 'bar' => null], 'expected' => ['foo' => 'foo', 'bar' => []]])]
    public function test_array_types_can_accept_undefined_values(string $type, mixed $value, mixed $expected): void
    {
        try {
            $result = $this
                ->mapperBuilder()
                ->allowUndefinedValues()
                ->mapper()
                ->map($type, $value);

            self::assertSame($expected, $result);
        } catch (MappingError $error) {
            $this->mappingFail($error);
        }
    }

    public function test_null_value_for_class_fills_it_with_empty_array(): void
    {
        try {
            $this
                ->mapperBuilder()
                ->allowUndefinedValues()
                ->mapper()
                ->map(stdClass::class, null);

            self::expectNotToPerformAssertions();
        } catch (MappingError $error) {
            $this->mappingFail($error);
        }
    }

    #[TestWith([['other' => 42], null])]
    #[TestWith(['Jane', 'Jane'])]
    public function test_single_nullable_scalar_with_superfluous_keys(mixed $source, ?string $expected): void
    {
        $class = new class (null) {
            public function __construct(public ?string $name) {}
        };

        try {
            $result = $this->mapperBuilder()
                ->allowUndefinedValues()
                ->allowSuperfluousKeys()
                ->mapper()
                ->map($class::class, $source);

            self::assertSame($expected, $result->name);
        } catch (MappingError $error) {
            $this->mappingFail($error);
        }
    }

    public function test_single_nullable_scalar_still_accepts_an_array_through_a_converter(): void
    {
        $class = new class (null) {
            public function __construct(public ?int $size) {}
        };

        try {
            $result = $this->mapperBuilder()
                ->allowUndefinedValues()
                ->allowSuperfluousKeys()
                ->registerConverter(
                    /** @param list<string> $value */
                    static fn (array $value): int => count($value),
                )
                ->mapper()
                ->map($class::class, ['a', 'b']);

            self::assertSame(2, $result->size);
        } catch (MappingError $error) {
            $this->mappingFail($error);
        }
    }

    public function test_null_value_for_single_property_class_uses_property_default(): void
    {
        $class = new class () {
            public function __construct(public string $value = 'default') {}
        };

        try {
            $result = $this->mapperBuilder()
                ->allowUndefinedValues()
                ->mapper()
                ->map($class::class, null);

            self::assertSame('default', $result->value);
        } catch (MappingError $error) {
            $this->mappingFail($error);
        }
    }

    public function test_null_value_for_interface_with_no_properties_needed_fills_it_with_empty_array(): void
    {
        try {
            $result = $this->mapperBuilder()
                ->infer(SomeInterfaceForClassWithNoProperties::class, fn () => SomeClassWithNoProperties::class)
                ->allowUndefinedValues()
                ->mapper()
                ->map(SomeInterfaceForClassWithNoProperties::class, null);

            self::assertInstanceOf(SomeClassWithNoProperties::class, $result);
        } catch (MappingError $error) {
            $this->mappingFail($error);
        }
    }

    public function test_non_null_value_for_interface_with_single_argument_is_kept_when_undefined_values_are_allowed(): void
    {
        try {
            $result = $this->mapperBuilder()
                ->infer(
                    SomeInterfaceForClassWithSingleArgument::class,
                    /** @return class-string<SomeClassWithSingleArgumentA>|class-string<SomeClassWithSingleArgumentB> */
                    fn (string $type) => $type === 'a'
                        ? SomeClassWithSingleArgumentA::class
                        : SomeClassWithSingleArgumentB::class,
                )
                ->allowUndefinedValues()
                ->mapper()
                ->map(SomeInterfaceForClassWithSingleArgument::class, 'a');

            self::assertInstanceOf(SomeClassWithSingleArgumentA::class, $result);
            self::assertSame('a', $result->type);
        } catch (MappingError $error) {
            $this->mappingFail($error);
        }
    }

    public function test_missing_value_for_nullable_property_fills_it_with_null(): void
    {
        $class = new class () {
            public string $foo;

            public ?string $bar;
        };

        try {
            $result = $this->mapperBuilder()
                ->infer(SomeInterfaceForClassWithNoProperties::class, fn () => SomeClassWithNoProperties::class)
                ->allowUndefinedValues()
                ->mapper()
                ->map($class::class, ['foo' => 'foo']);

            self::assertSame('foo', $result->foo);
            self::assertSame(null, $result->bar);
        } catch (MappingError $error) {
            $this->mappingFail($error);
        }
    }

    public function test_missing_value_for_nullable_shaped_array_element_fills_it_with_null(): void
    {
        try {
            $result = $this->mapperBuilder()
                ->infer(SomeInterfaceForClassWithNoProperties::class, fn () => SomeClassWithNoProperties::class)
                ->allowUndefinedValues()
                ->mapper()
                ->map(
                    'array{foo: string, bar: ?string}',
                    ['foo' => 'foo'],
                );

            self::assertSame('foo', $result['foo']);
            self::assertSame(null, $result['bar']);
        } catch (MappingError $error) {
            $this->mappingFail($error);
        }
    }

    public function test_non_empty_list_does_not_accept_null_when_undefined_values_are_allowed(): void
    {
        try {
            $this->mapperBuilder()
                ->allowUndefinedValues()
                ->mapper()
                ->map('array{values: non-empty-list<string>}', []);
        } catch (MappingError $exception) {
            self::assertMappingErrors($exception, [
                'values' => '[value_is_empty_list] Cannot be empty and must be filled with a value matching `non-empty-list<string>`.',
            ]);
        }
    }

    public function test_array_type_does_not_accept_null_when_undefined_values_are_not_allowed(): void
    {
        try {
            $this
                ->mapperBuilder()
                ->mapper()
                ->map('array<string>', null);
        } catch (MappingError $exception) {
            self::assertMappingErrors($exception, [
                '*root*' => '[value_is_not_iterable] Cannot be empty and must be filled with a value matching `array<string>`.',
            ]);
        }
    }

    public function test_list_type_does_not_accept_null_when_undefined_values_are_not_allowed(): void
    {
        try {
            $this
                ->mapperBuilder()
                ->mapper()
                ->map('list<string>', null);
        } catch (MappingError $exception) {
            self::assertMappingErrors($exception, [
                '*root*' => '[value_is_not_iterable] Cannot be empty and must be filled with a value matching `list<string>`.',
            ]);
        }
    }
}

interface SomeInterfaceForClassWithNoProperties {}

final class SomeClassWithNoProperties implements SomeInterfaceForClassWithNoProperties {}

interface SomeInterfaceForClassWithSingleArgument {}

final class SomeClassWithSingleArgumentA implements SomeInterfaceForClassWithSingleArgument
{
    public function __construct(public string $type) {}
}

final class SomeClassWithSingleArgumentB implements SomeInterfaceForClassWithSingleArgument
{
    public function __construct(public string $type) {}
}
