<?php

namespace Eii\FilamentEditableTextColumn;

use Illuminate\Support\ServiceProvider;

class EditableTextColumnServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadViewsFrom(
            __DIR__ . '/../resources/views',
            'eii-editable-text-column',
        );
    }
}
