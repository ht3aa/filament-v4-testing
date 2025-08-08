<?php

use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\Hash;
use function Pest\Livewire\livewire;


it('say edit action is visible', function () {
    $user = User::create([
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => Hash::make('password'),
    ]);

    livewire(ListUsers::class)
        ->assertActionExists(TestAction::make('edit')->table($user));
});

it('say edit action is not visible', function () {
    $user = User::create([
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => Hash::make('password'),
    ]);

    livewire(ListUsers::class)
        ->assertActionDoesNotExist(TestAction::make('edit')->table($user));
});
