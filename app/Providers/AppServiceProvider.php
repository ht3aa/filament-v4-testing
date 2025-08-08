<?php

namespace App\Providers;

use Filament\Forms\Components\DatePicker;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        DatePicker::configureUsing(function (DatePicker $component) {
            $component
                ->displayFormat('d-m-Y')
                ->native(false)
                ->placeholder('Select a date')
                ->required();
        });


        Table::configureUsing(function (Table $component) {
            $component
                ->pushFilters([
                    Filter::make('created_at')
                        ->schema([
                            DatePicker::make('created_at')
                                ->label('Created at')
                                ->native(false)
                                ->placeholder('Select a date')
                                ->required(),
                        ])
                        ->label('Created at')
                ]);
        });
    }
}
