# Filament Editable Text Column

![Filament Editable Text Column by Eii Tech Solutions](docs/images/filament-editable-text-column-banner.png)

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

The MIT License (MIT). Please see [LICENSE](LICENSE) for more information.
