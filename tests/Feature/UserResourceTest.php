<?php

namespace Tests\Feature;

use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Testing\TestsActions;
use Filament\Testing\TestsPages;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class UserResourceTest extends TestCase
{
    use RefreshDatabase, TestsActions, TestsPages;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create an admin user for testing
        $this->adminUser = User::factory()->create([
            'email' => 'admin@example.com',
            'active' => true,
        ]);
        
        $this->actingAs($this->adminUser);
    }

    public function test_user_resource_has_correct_model(): void
    {
        $this->assertEquals(User::class, UserResource::getModel());
    }

    public function test_user_resource_has_navigation_icon(): void
    {
        $this->assertNotNull(UserResource::getNavigationIcon());
    }

    public function test_can_access_user_list_page(): void
    {
        $this->get(UserResource::getUrl('index'))
            ->assertSuccessful();
    }

    public function test_can_list_users(): void
    {
        $users = User::factory()->count(10)->create();

        Livewire::test(UserResource\Pages\ListUsers::class)
            ->assertCanSeeTableRecords($users);
    }

    public function test_can_access_user_create_page(): void
    {
        $this->get(UserResource::getUrl('create'))
            ->assertSuccessful();
    }

    public function test_can_create_user(): void
    {
        $userData = [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => 'password123',
            'active' => true,
        ];

        Livewire::test(UserResource\Pages\CreateUser::class)
            ->fillForm($userData)
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('users', [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'active' => true,
        ]);
    }

    public function test_can_validate_user_creation(): void
    {
        Livewire::test(UserResource\Pages\CreateUser::class)
            ->fillForm([
                'name' => '',
                'email' => 'invalid-email',
                'password' => '',
            ])
            ->call('create')
            ->assertHasFormErrors(['name', 'email', 'password']);
    }

    public function test_can_access_user_view_page(): void
    {
        $user = User::factory()->create();

        $this->get(UserResource::getUrl('view', ['record' => $user]))
            ->assertSuccessful();
    }

    public function test_can_view_user(): void
    {
        $user = User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        Livewire::test(UserResource\Pages\ViewUser::class, [
            'record' => $user->getRouteKey(),
        ])
            ->assertFormSet([
                'name' => 'Test User',
                'email' => 'test@example.com',
            ]);
    }

    public function test_can_access_user_edit_page(): void
    {
        $user = User::factory()->create();

        $this->get(UserResource::getUrl('edit', ['record' => $user]))
            ->assertSuccessful();
    }

    public function test_can_edit_user(): void
    {
        $user = User::factory()->create();
        $newData = [
            'name' => 'Updated Name',
            'email' => 'updated@example.com',
            'active' => false,
        ];

        Livewire::test(UserResource\Pages\EditUser::class, [
            'record' => $user->getRouteKey(),
        ])
            ->fillForm($newData)
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Updated Name',
            'email' => 'updated@example.com',
            'active' => false,
        ]);
    }

    public function test_can_validate_user_edit(): void
    {
        $user = User::factory()->create();

        Livewire::test(UserResource\Pages\EditUser::class, [
            'record' => $user->getRouteKey(),
        ])
            ->fillForm([
                'name' => '',
                'email' => 'invalid-email',
            ])
            ->call('save')
            ->assertHasFormErrors(['name', 'email']);
    }

    public function test_can_delete_user(): void
    {
        $user = User::factory()->create();

        Livewire::test(UserResource\Pages\EditUser::class, [
            'record' => $user->getRouteKey(),
        ])
            ->callAction(DeleteAction::class)
            ->assertActionExists(DeleteAction::class);

        $this->assertModelMissing($user);
    }

    public function test_can_search_users(): void
    {
        $userA = User::factory()->create(['name' => 'John Doe']);
        $userB = User::factory()->create(['name' => 'Jane Smith']);

        Livewire::test(UserResource\Pages\ListUsers::class)
            ->searchTable('John')
            ->assertCanSeeTableRecords([$userA])
            ->assertCanNotSeeTableRecords([$userB]);
    }

    public function test_can_sort_users(): void
    {
        $users = User::factory()->count(3)->create();

        Livewire::test(UserResource\Pages\ListUsers::class)
            ->sortTable('name')
            ->assertCanSeeTableRecords($users->sortBy('name'), inOrder: true)
            ->sortTable('name', 'desc')
            ->assertCanSeeTableRecords($users->sortByDesc('name'), inOrder: true);
    }

    public function test_can_filter_users_by_active_status(): void
    {
        $activeUser = User::factory()->create(['active' => true]);
        $inactiveUser = User::factory()->create(['active' => false]);

        Livewire::test(UserResource\Pages\ListUsers::class)
            ->filterTable('active', true)
            ->assertCanSeeTableRecords([$activeUser])
            ->assertCanNotSeeTableRecords([$inactiveUser]);
    }

    public function test_unique_email_validation(): void
    {
        $existingUser = User::factory()->create(['email' => 'existing@example.com']);

        Livewire::test(UserResource\Pages\CreateUser::class)
            ->fillForm([
                'name' => 'New User',
                'email' => 'existing@example.com',
                'password' => 'password123',
            ])
            ->call('create')
            ->assertHasFormErrors(['email']);
    }

    public function test_user_list_displays_correct_columns(): void
    {
        $user = User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        Livewire::test(UserResource\Pages\ListUsers::class)
            ->assertTableColumnExists('name')
            ->assertTableColumnExists('email')
            ->assertTableColumnExists('active');
    }

    public function test_user_form_has_required_fields(): void
    {
        Livewire::test(UserResource\Pages\CreateUser::class)
            ->assertFormFieldExists('name')
            ->assertFormFieldExists('email')
            ->assertFormFieldExists('password')
            ->assertFormFieldExists('active');
    }

    public function test_cannot_access_without_authentication(): void
    {
        auth()->logout();

        $this->get(UserResource::getUrl('index'))
            ->assertRedirect('/admin/login');
    }

    public function test_user_relationships_are_accessible(): void
    {
        $user = User::factory()->create();
        
        // Test that relationships are defined
        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Relations\HasMany::class, $user->projectMembers());
        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Relations\HasMany::class, $user->ticketStaffs());
    }
}