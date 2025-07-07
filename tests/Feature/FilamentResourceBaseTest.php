<?php

namespace Tests\Feature;

use App\Models\User;
use Filament\Testing\TestsActions;
use Filament\Testing\TestsPages;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

abstract class FilamentResourceBaseTest extends TestCase
{
    use RefreshDatabase, TestsActions, TestsPages;

    protected User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->adminUser = $this->createAdminUser();
        $this->actingAs($this->adminUser);
    }

    /**
     * Create an admin user for testing
     */
    protected function createAdminUser(): User
    {
        return User::factory()->create([
            'email' => 'admin@example.com',
            'name' => 'Admin User',
            'active' => true,
        ]);
    }

    /**
     * Test that a resource has the correct model
     */
    protected function assertResourceHasModel(string $resourceClass, string $modelClass): void
    {
        $this->assertEquals($modelClass, $resourceClass::getModel());
    }

    /**
     * Test that a resource has a navigation icon
     */
    protected function assertResourceHasNavigationIcon(string $resourceClass): void
    {
        $this->assertNotNull($resourceClass::getNavigationIcon());
    }

    /**
     * Test that all standard CRUD pages are accessible
     */
    protected function assertCrudPagesAccessible(string $resourceClass, $record = null): void
    {
        // List page
        $this->get($resourceClass::getUrl('index'))
            ->assertSuccessful();

        // Create page
        $this->get($resourceClass::getUrl('create'))
            ->assertSuccessful();

        if ($record) {
            // View page
            $this->get($resourceClass::getUrl('view', ['record' => $record]))
                ->assertSuccessful();

            // Edit page
            $this->get($resourceClass::getUrl('edit', ['record' => $record]))
                ->assertSuccessful();
        }
    }

    /**
     * Test that resource pages are protected by authentication
     */
    protected function assertRequiresAuthentication(string $resourceClass, $record = null): void
    {
        auth()->logout();

        $this->get($resourceClass::getUrl('index'))
            ->assertRedirect('/admin/login');

        $this->get($resourceClass::getUrl('create'))
            ->assertRedirect('/admin/login');

        if ($record) {
            $this->get($resourceClass::getUrl('view', ['record' => $record]))
                ->assertRedirect('/admin/login');

            $this->get($resourceClass::getUrl('edit', ['record' => $record]))
                ->assertRedirect('/admin/login');
        }
    }

    /**
     * Test basic form validation for required fields
     */
    protected function assertFormValidation(string $pageClass, array $invalidData, array $expectedErrors): void
    {
        $test = \Livewire\Livewire::test($pageClass)
            ->fillForm($invalidData);

        if (method_exists($pageClass, 'create')) {
            $test->call('create');
        } else {
            $test->call('save');
        }

        $test->assertHasFormErrors($expectedErrors);
    }

    /**
     * Test that a table can be searched
     */
    protected function assertTableSearchable(string $listPageClass, array $searchableRecords, string $searchTerm, array $expectedVisible, array $expectedHidden = []): void
    {
        \Livewire\Livewire::test($listPageClass)
            ->searchTable($searchTerm)
            ->assertCanSeeTableRecords($expectedVisible)
            ->assertCanNotSeeTableRecords($expectedHidden);
    }

    /**
     * Test that a table can be sorted
     */
    protected function assertTableSortable(string $listPageClass, array $records, string $column): void
    {
        $sortedRecords = collect($records)->sortBy($column);
        $sortedRecordsDesc = collect($records)->sortByDesc($column);

        \Livewire\Livewire::test($listPageClass)
            ->sortTable($column)
            ->assertCanSeeTableRecords($sortedRecords->values()->toArray(), inOrder: true)
            ->sortTable($column, 'desc')
            ->assertCanSeeTableRecords($sortedRecordsDesc->values()->toArray(), inOrder: true);
    }

    /**
     * Test that required form fields exist
     */
    protected function assertFormFieldsExist(string $pageClass, array $fields): void
    {
        $test = \Livewire\Livewire::test($pageClass);

        foreach ($fields as $field) {
            $test->assertFormFieldExists($field);
        }
    }

    /**
     * Test that required table columns exist
     */
    protected function assertTableColumnsExist(string $listPageClass, array $columns): void
    {
        $test = \Livewire\Livewire::test($listPageClass);

        foreach ($columns as $column) {
            $test->assertTableColumnExists($column);
        }
    }

    /**
     * Create a test record with factory
     */
    protected function createTestRecord(string $modelClass, array $attributes = [])
    {
        return $modelClass::factory()->create($attributes);
    }

    /**
     * Create multiple test records with factory
     */
    protected function createTestRecords(string $modelClass, int $count, array $attributes = [])
    {
        return $modelClass::factory()->count($count)->create($attributes);
    }
}