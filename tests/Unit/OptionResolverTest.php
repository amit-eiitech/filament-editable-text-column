<?php

namespace Eii\FilamentEditableTextColumn\Tests\Unit;

use Eii\FilamentEditableTextColumn\Support\OptionResolver;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;
use PHPUnit\Framework\TestCase;

enum ExampleStatus: string implements HasLabel, HasColor
{
    case Pending = 'pending';
    case Completed = 'completed';

    public function getLabel(): ?string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Completed => 'Completed',
        };
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Completed => 'success',
        };
    }
}

class OptionResolverTest extends TestCase
{
    public function test_it_resolves_backed_enum_options(): void
    {
        $options = OptionResolver::resolve(ExampleStatus::class);

        self::assertSame('Pending', $options['pending']['label']);
        self::assertSame('warning', $options['pending']['color']);
        self::assertSame('Completed', $options['completed']['label']);
        self::assertSame('success', $options['completed']['color']);
    }

    public function test_it_resolves_simple_array_options(): void
    {
        $options = OptionResolver::resolve([
            'draft' => 'Draft',
            'published' => 'Published',
        ]);

        self::assertSame('Draft', $options['draft']['label']);
        self::assertSame('gray', $options['draft']['color']);
    }

    public function test_it_resolves_configured_array_options(): void
    {
        $options = OptionResolver::resolve([
            'pending' => [
                'label' => 'Pending',
                'color' => 'warning',
                'description' => 'Awaiting approval',
                'disabled' => true,
            ],
        ]);

        self::assertSame('warning', $options['pending']['color']);
        self::assertSame('Awaiting approval', $options['pending']['description']);
        self::assertTrue($options['pending']['disabled']);
    }

    public function test_it_returns_an_empty_array_for_null(): void
    {
        self::assertSame([], OptionResolver::resolve(null));
    }

    public function test_it_generates_a_label_for_plain_enum_cases(): void
    {
        $options = OptionResolver::resolve(PlainStatus::class);

        self::assertSame('In Progress', $options['in_progress']['label']);
        self::assertSame('gray', $options['in_progress']['color']);
    }
}

enum PlainStatus: string
{
    case InProgress = 'in_progress';
}
