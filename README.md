# Filament Editable Text Column

![Filament Editable Text Column by Eii Tech Solutions](docs/images/filament-editable-text-column-banner.png)

[![Latest Version](https://img.shields.io/packagist/v/eii/filament-editable-text-column?style=flat-square&color=blue)](https://packagist.org/packages/eii/filament-editable-text-column)
[![Total Downloads](https://img.shields.io/packagist/dt/eii/filament-editable-text-column?style=flat-square&color=success)](https://packagist.org/packages/eii/filament-editable-text-column)
[![License](https://img.shields.io/packagist/l/eii/filament-editable-text-column?style=flat-square)](https://packagist.org/packages/eii/filament-editable-text-column)
![PHP 8.3+](https://img.shields.io/badge/PHP-8.3%2B-777BB4?style=flat-square&logo=php&logoColor=white)
![Filament 5](https://img.shields.io/badge/Filament-5.x-FDAE4B?style=flat-square)
[![GitHub Stars](https://img.shields.io/github/stars/amit-eiitech/filament-editable-text-column?style=flat-square)](https://github.com/amit-eiitech/filament-editable-text-column)

An editable `TextColumn` for Filament tables that lets users click a cell (with an inline edit icon) to update its value in a modal. Supports plain text input, selectable options, and `->badge()` mode with `BackedEnum` auto-detection.

## Requirements

- PHP 8.3+
- Filament 5.0+

## Installation

```bash
composer require eii/filament-editable-text-column
```

## Usage

### Basic Text Column

Without `->options()`, clicking the column opens a modal with a `TextInput`:

```php
use Eii\FilamentEditableTextColumn\Columns\EditableTextColumn;

EditableTextColumn::make('title')
```

### Selectable Options

Pass an array, `Arrayable`, `BackedEnum` class, or closure to `->options()` to show a `Radio` selector in the modal:

```php
EditableTextColumn::make('status')
    ->options([
        'draft' => 'Draft',
        'published' => 'Published',
    ])
```

### Badge Mode & Enum Casts

Add `->badge()` to display the column and modal options as badges. If the model attribute is cast to a `BackedEnum` (implementing Filament's `HasLabel` / `HasColor`), `->options()` is optional:

```php
EditableTextColumn::make('status')
    ->badge()
```

Or pass the enum class explicitly:

```php
EditableTextColumn::make('status')
    ->options(ContentStatus::class)
    ->badge()
```

### Customization

```php
EditableTextColumn::make('status')
    ->options(ContentStatus::class)
    ->badge()
    ->colors([
        'draft' => 'gray',
        'published' => 'success',
    ])
    ->editable(fn ($record) => ! $record->is_locked)
    ->authorize(true) // uses Gate::allows('update', $record) or pass a Closure
    ->editIcon('heroicon-m-pencil-square')
    ->modalHeading('Change Status')
    ->modalDescription('Select a new status for this record.')
    ->successNotificationTitle('Status updated')
    ->beforeSave(function ($record, $newValue, $oldValue) {
        // runs before saving
    })
    ->afterSave(function ($record, $newValue, $oldValue) {
        // runs after saving
    })
```

## Testing

```bash
composer test
```

## License

This package is open-sourced software licensed under the [MIT License](LICENSE).

---

<img src="https://github.com/amit-eiitech.png" alt="Alt text" width="56">

**Developed and maintained by [Amit Haldar](https://github.com/amit-eiitech)**

From [Eii Tech Solutions](https://eiitechsolutions.com)

If you find this package useful, consider giving it a ⭐ on [GitHub](https://github.com/amit-eiitech/filament-editable-text-column)!
