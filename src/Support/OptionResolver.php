<?php

namespace Eii\FilamentEditableTextColumn\Support;

use BackedEnum;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Str;
use InvalidArgumentException;

class OptionResolver
{
    /**
     * Convert supported option definitions into one consistent structure.
     *
     * @return array<int|string, array{
     *     label: mixed,
     *     color: string|array,
     *     description: ?string,
     *     disabled: bool
     * }>
     */
    public static function resolve(array|Arrayable|string|null $options): array
    {
        if ($options === null) {
            return [];
        }

        if (is_string($options) && enum_exists($options)) {
            return static::resolveEnum($options);
        }

        if ($options instanceof Arrayable) {
            $options = $options->toArray();
        }

        if (! is_array($options)) {
            throw new InvalidArgumentException(
                'Options must be a backed enum class, array, Arrayable, or null.',
            );
        }

        return static::resolveArray($options);
    }

    /**
     * @return array<int|string, array{
     *     label: mixed,
     *     color: string|array,
     *     description: ?string,
     *     disabled: bool
     * }>
     */
    protected static function resolveEnum(string $enumClass): array
    {
        if (! is_subclass_of($enumClass, BackedEnum::class)) {
            throw new InvalidArgumentException(
                "Enum [{$enumClass}] must be a backed enum.",
            );
        }

        $options = [];

        foreach ($enumClass::cases() as $case) {
            $options[$case->value] = [
                'label' => static::enumLabel($case),
                'color' => static::enumColor($case),
                'description' => null,
                'disabled' => false,
            ];
        }

        return $options;
    }

    protected static function enumLabel(BackedEnum $case): string
    {
        if ($case instanceof HasLabel) {
            return $case->getLabel() ?? Str::headline($case->name);
        }

        return Str::headline($case->name);
    }

    protected static function enumColor(BackedEnum $case): string|array
    {
        if ($case instanceof HasColor) {
            return $case->getColor() ?? 'gray';
        }

        return 'gray';
    }

    protected static function resolveArray(array $options): array
    {
        $resolved = [];

        foreach ($options as $value => $option) {
            if (is_array($option)) {
                $resolved[$value] = [
                    'label' => $option['label'] ?? Str::headline((string) $value),
                    'color' => $option['color'] ?? 'gray',
                    'description' => $option['description'] ?? null,
                    'disabled' => (bool) ($option['disabled'] ?? false),
                ];

                continue;
            }

            $resolved[$value] = [
                'label' => $option,
                'color' => 'gray',
                'description' => null,
                'disabled' => false,
            ];
        }

        return $resolved;
    }
}
