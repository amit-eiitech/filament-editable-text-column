<?php

namespace Eii\FilamentEditableTextColumn\Columns;

use BackedEnum;
use Closure;
use Eii\FilamentEditableTextColumn\Support\OptionResolver;
use Filament\Actions\Action;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Enums\IconPosition;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

class EditableTextColumn extends TextColumn
{
    protected array|Arrayable|string|Closure|null $editableOptions = null;

    protected array|Closure $customColors = [];

    protected bool|Closure $isEditable = true;

    /**
     * false = no additional policy check.
     * true = use the model's "update" policy.
     * Closure = custom authorization callback.
     */
    protected bool|Closure $authorization = false;

    protected string|Closure|null $editModalHeading = null;

    protected string|Closure|null $editModalDescription = null;

    protected string|Closure $notificationTitle = 'Updated successfully';

    protected ?Closure $beforeSave = null;

    protected ?Closure $afterSave = null;

    protected string $editIcon = 'heroicon-m-pencil-square';

    protected function setUp(): void
    {
        parent::setUp();

        $this->formatStateUsing(
            fn(mixed $state, ?Model $record): mixed => $this->hasEditableOptions($record)
                ? $this->getOptionLabel($state, $record)
                : $state,
        );

        $this->color(
            fn(mixed $state, ?Model $record): string|array|null => $this->hasEditableOptions($record) && $this->isBadge()
                ? $this->getOptionColor($state, $record)
                : null,
        );

        $this->icon(
            fn(?Model $record): ?string => $this->canEditRecord($record) ? $this->editIcon : null,
        );

        $this->iconPosition(IconPosition::After);

        $this->action($this->getEditAction());
    }

    /**
     * Accepts a backed enum class, array, Arrayable, or closure returning
     * one of those supported types.
     */
    public function options(array|Arrayable|string|Closure|null $options): static
    {
        $this->editableOptions = $options;

        return $this;
    }

    public function colors(array|Closure $colors): static
    {
        $this->customColors = $colors;

        return $this;
    }

    public function editable(bool|Closure $condition = true): static
    {
        $this->isEditable = $condition;

        return $this;
    }

    public function authorize(bool|Closure $condition = true): static
    {
        $this->authorization = $condition;

        return $this;
    }

    public function modalHeading(string|Closure|null $heading): static
    {
        $this->editModalHeading = $heading;

        return $this;
    }

    public function modalDescription(string|Closure|null $description): static
    {
        $this->editModalDescription = $description;

        return $this;
    }

    public function successNotificationTitle(string|Closure $title): static
    {
        $this->notificationTitle = $title;

        return $this;
    }

    public function beforeSave(?Closure $callback): static
    {
        $this->beforeSave = $callback;

        return $this;
    }

    public function afterSave(?Closure $callback): static
    {
        $this->afterSave = $callback;

        return $this;
    }

    public function editIcon(string $icon): static
    {
        $this->editIcon = $icon;

        return $this;
    }

    public function hasEditableOptions(?Model $record = null): bool
    {
        return $this->getEditableOptions($record) !== [];
    }

    /**
     * Resolve all option sources into the package's normalized structure.
     */
    public function getEditableOptions(?Model $record = null): array
    {
        $options = $this->evaluate(
            $this->editableOptions,
            ['record' => $record],
        );

        if ($options === null && $record !== null) {
            $options = $this->resolveEnumCastFromRecord($record);
        }

        $resolved = OptionResolver::resolve($options);

        $colors = $this->evaluate(
            $this->customColors,
            ['record' => $record],
        );

        foreach ($resolved as $value => &$option) {
            if (is_array($colors) && array_key_exists($value, $colors)) {
                $option['color'] = $colors[$value];
            }
        }

        unset($option);

        return $resolved;
    }

    protected function resolveEnumCastFromRecord(Model $record): ?string
    {
        $cast = $record->getCasts()[$this->getName()] ?? null;

        if (is_string($cast) && is_subclass_of($cast, BackedEnum::class)) {
            return $cast;
        }

        $state = $record->getAttribute($this->getName());

        return $state instanceof BackedEnum ? $state::class : null;
    }

    protected function getCurrentOption(mixed $state, ?Model $record = null): ?array
    {
        if ($state instanceof BackedEnum) {
            $state = $state->value;
        }

        $options = $this->getEditableOptions($record);

        return $options[$state] ?? null;
    }

    protected function getOptionLabel(mixed $state, ?Model $record = null): string
    {
        $option = $this->getCurrentOption($state, $record);

        if ($option !== null) {
            return (string) $option['label'];
        }

        if ($state instanceof BackedEnum) {
            $state = $state->value;
        }

        return Str::headline((string) $state);
    }

    protected function getOptionColor(mixed $state, ?Model $record = null): string|array
    {
        return $this->getCurrentOption($state, $record)['color'] ?? 'gray';
    }

    protected function canEditRecord(?Model $record): bool
    {
        if (! $record) {
            return false;
        }

        if (! $this->evaluate($this->isEditable, ['record' => $record])) {
            return false;
        }

        if ($this->authorization === false) {
            return true;
        }

        if ($this->authorization instanceof Closure) {
            return (bool) $this->evaluate(
                $this->authorization,
                ['record' => $record],
            );
        }

        return Gate::allows('update', $record);
    }

    protected function getEditAction(): Action
    {
        return Action::make('editText_' . Str::camel($this->getName()))
            ->icon($this->editIcon)
            ->iconButton()
            ->color('gray')
            ->tooltip('Edit')
            ->modalWidth('lg')
            ->visible(fn(?Model $record): bool => $this->canEditRecord($record))
            ->modalHeading(
                fn(?Model $record): string => $this->evaluate(
                    $this->editModalHeading,
                    ['record' => $record],
                ) ?? 'Update ' . Str::headline($this->getName()),
            )
            ->modalDescription(
                fn(?Model $record): ?string => $this->evaluate(
                    $this->editModalDescription,
                    ['record' => $record],
                ),
            )
            ->fillForm(fn(Model $record): array => [
                'value' => $this->getStoredValue($record),
            ])
            ->schema(function (Model $record): array {
                if ($this->hasEditableOptions($record)) {
                    return [
                        Radio::make('value')
                            ->label('Available options')
                            ->options(function () use ($record): array {
                                $options = $this->getEditableOptions($record);

                                return collect($options)
                                    ->mapWithKeys(function (array $option, $value): array {
                                        if (! $this->isBadge()) {
                                            return [(string) $value => $option['label']];
                                        }

                                        $html = view(
                                            'eii-editable-text-column::components.option',
                                            [
                                                'label' => $option['label'],
                                                'color' => $option['color'],
                                            ],
                                        )->render();

                                        return [(string) $value => new HtmlString($html)];
                                    })
                                    ->all();
                            })
                            ->descriptions(function () use ($record): array {
                                return collect($this->getEditableOptions($record))
                                    ->filter(fn(array $option): bool => filled($option['description']))
                                    ->mapWithKeys(fn(array $option, $value): array => [
                                        (string) $value => $option['description'],
                                    ])
                                    ->all();
                            })
                            ->disableOptionWhen(function ($value) use ($record): bool {
                                return $this->findOption($this->getEditableOptions($record), $value)['disabled']
                                    ?? false;
                            })
                            ->required(),
                    ];
                }

                return [
                    TextInput::make('value')
                        ->label(Str::headline($this->getName()))
                        ->required(),
                ];
            })
            ->action(function (array $data, Model $record): void {
                $this->saveValue($record, $data['value']);
            });
    }

    protected function getStoredValue(Model $record): mixed
    {
        $value = $record->getAttribute($this->getName());

        return $value instanceof BackedEnum ? $value->value : $value;
    }

    /**
     * Match submitted radio values to original option keys. Radio values are
     * strings, so this also preserves integer-backed enum / option values.
     */
    protected function findOption(array $options, mixed $submittedValue): ?array
    {
        foreach ($options as $key => $option) {
            if ((string) $key === (string) $submittedValue) {
                return $option;
            }
        }

        return null;
    }

    protected function findOriginalKey(array $options, mixed $submittedValue): int|string|null
    {
        foreach ($options as $key => $option) {
            if ((string) $key === (string) $submittedValue) {
                return $key;
            }
        }

        return null;
    }

    protected function saveValue(Model $record, mixed $submittedValue): void
    {
        abort_unless($this->canEditRecord($record), 403);

        if ($this->hasEditableOptions($record)) {
            $options = $this->getEditableOptions($record);
            $key = $this->findOriginalKey($options, $submittedValue);

            abort_if($key === null, 422);

            $option = $options[$key];

            abort_if($option['disabled'], 422);

            $valueToSave = $key;
        } else {
            $valueToSave = $submittedValue;
        }

        $oldValue = $this->getStoredValue($record);

        if ($this->beforeSave) {
            ($this->beforeSave)($record, $valueToSave, $oldValue);
        }

        $record->setAttribute($this->getName(), $valueToSave);
        $record->save();

        if ($this->afterSave) {
            ($this->afterSave)($record, $valueToSave, $oldValue);
        }

        Notification::make()
            ->title($this->evaluate(
                $this->notificationTitle,
                ['record' => $record],
            ))
            ->success()
            ->send();
    }
}
