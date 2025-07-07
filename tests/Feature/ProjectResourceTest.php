<?php

namespace Tests\Feature;

use App\Filament\Resources\Projects\ProjectResource;
use App\Models\Project;
use App\Models\ProjectLabel;
use App\Models\ProjectMember;
use App\Models\ProjectPermission;
use App\Models\ProjectRole;
use App\Models\ProjectStatus;
use App\Models\Ticket;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Testing\TestsActions;
use Filament\Testing\TestsPages;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProjectResourceTest extends TestCase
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

    public function test_project_resource_has_correct_model(): void
    {
        $this->assertEquals(Project::class, ProjectResource::getModel());
    }

    public function test_project_resource_has_navigation_icon(): void
    {
        $this->assertNotNull(ProjectResource::getNavigationIcon());
    }

    public function test_project_resource_has_navigation_group(): void
    {
        $this->assertEquals('Projects', ProjectResource::getNavigationGroup());
    }

    public function test_can_access_project_list_page(): void
    {
        $this->get(ProjectResource::getUrl('index'))
            ->assertSuccessful();
    }

    public function test_can_list_projects(): void
    {
        $projects = Project::factory()->count(5)->create();

        Livewire::test(ProjectResource\Pages\ListProjects::class)
            ->assertCanSeeTableRecords($projects);
    }

    public function test_navigation_badge_shows_project_count(): void
    {
        Project::factory()->count(3)->create();
        
        $badge = ProjectResource::getNavigationBadge();
        
        $this->assertEquals('3', $badge);
    }

    public function test_can_access_project_create_page(): void
    {
        $this->get(ProjectResource::getUrl('create'))
            ->assertSuccessful();
    }

    public function test_can_create_project(): void
    {
        $projectData = [
            'title' => 'Test Project',
            'description' => 'This is a test project description',
        ];

        Livewire::test(ProjectResource\Pages\CreateProject::class)
            ->fillForm($projectData)
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('projects', [
            'title' => 'Test Project',
            'description' => 'This is a test project description',
        ]);
    }

    public function test_can_validate_project_creation(): void
    {
        Livewire::test(ProjectResource\Pages\CreateProject::class)
            ->fillForm([
                'title' => '',
                'description' => '',
            ])
            ->call('create')
            ->assertHasFormErrors(['title', 'description']);
    }

    public function test_can_access_project_view_page(): void
    {
        $project = Project::factory()->create();

        $this->get(ProjectResource::getUrl('view', ['record' => $project]))
            ->assertSuccessful();
    }

    public function test_can_view_project(): void
    {
        $project = Project::factory()->create([
            'title' => 'Test Project View',
            'description' => 'Test description',
        ]);

        Livewire::test(ProjectResource\Pages\ViewProject::class, [
            'record' => $project->getRouteKey(),
        ])
            ->assertFormSet([
                'title' => 'Test Project View',
                'description' => 'Test description',
            ]);
    }

    public function test_can_access_project_edit_page(): void
    {
        $project = Project::factory()->create();

        $this->get(ProjectResource::getUrl('edit', ['record' => $project]))
            ->assertSuccessful();
    }

    public function test_can_edit_project(): void
    {
        $project = Project::factory()->create();
        $newData = [
            'title' => 'Updated Project Title',
            'description' => 'Updated description',
        ];

        Livewire::test(ProjectResource\Pages\EditProject::class, [
            'record' => $project->getRouteKey(),
        ])
            ->fillForm($newData)
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'title' => 'Updated Project Title',
            'description' => 'Updated description',
        ]);
    }

    public function test_can_validate_project_edit(): void
    {
        $project = Project::factory()->create();

        Livewire::test(ProjectResource\Pages\EditProject::class, [
            'record' => $project->getRouteKey(),
        ])
            ->fillForm([
                'title' => '',
                'description' => '',
            ])
            ->call('save')
            ->assertHasFormErrors(['title', 'description']);
    }

    public function test_can_soft_delete_project(): void
    {
        $project = Project::factory()->create();

        Livewire::test(ProjectResource\Pages\EditProject::class, [
            'record' => $project->getRouteKey(),
        ])
            ->callAction(DeleteAction::class)
            ->assertActionExists(DeleteAction::class);

        $this->assertSoftDeleted($project);
    }

    public function test_can_search_projects(): void
    {
        $projectA = Project::factory()->create(['title' => 'E-commerce Platform']);
        $projectB = Project::factory()->create(['title' => 'Mobile App']);

        Livewire::test(ProjectResource\Pages\ListProjects::class)
            ->searchTable('E-commerce')
            ->assertCanSeeTableRecords([$projectA])
            ->assertCanNotSeeTableRecords([$projectB]);
    }

    public function test_can_sort_projects(): void
    {
        $projects = Project::factory()->count(3)->create();

        Livewire::test(ProjectResource\Pages\ListProjects::class)
            ->sortTable('title')
            ->assertCanSeeTableRecords($projects->sortBy('title'), inOrder: true)
            ->sortTable('title', 'desc')
            ->assertCanSeeTableRecords($projects->sortByDesc('title'), inOrder: true);
    }

    public function test_project_list_displays_correct_columns(): void
    {
        $project = Project::factory()->create([
            'title' => 'Test Project',
            'description' => 'Test description',
        ]);

        Livewire::test(ProjectResource\Pages\ListProjects::class)
            ->assertTableColumnExists('title')
            ->assertTableColumnExists('description');
    }

    public function test_project_form_has_required_fields(): void
    {
        Livewire::test(ProjectResource\Pages\CreateProject::class)
            ->assertFormFieldExists('title')
            ->assertFormFieldExists('description');
    }

    public function test_project_has_tickets_relation_manager(): void
    {
        $relations = ProjectResource::getRelations();
        
        $this->assertContains(
            ProjectResource\RelationManagers\TicketsRelationManager::class,
            $relations
        );
    }

    public function test_can_access_tickets_relation_manager(): void
    {
        $project = Project::factory()->create();
        $tickets = Ticket::factory()->count(3)->create(['project_id' => $project->id]);

        Livewire::test(ProjectResource\RelationManagers\TicketsRelationManager::class, [
            'ownerRecord' => $project,
            'pageClass' => ProjectResource\Pages\EditProject::class,
        ])
            ->assertCanSeeTableRecords($tickets);
    }

    public function test_can_create_ticket_through_relation_manager(): void
    {
        $project = Project::factory()->create();

        $ticketData = [
            'title' => 'New Ticket via Relation Manager',
            'description' => 'Ticket created through relation manager',
            'code' => 'RM-001',
        ];

        Livewire::test(ProjectResource\RelationManagers\TicketsRelationManager::class, [
            'ownerRecord' => $project,
            'pageClass' => ProjectResource\Pages\EditProject::class,
        ])
            ->callTableAction('create', data: $ticketData)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseHas('tickets', [
            'title' => 'New Ticket via Relation Manager',
            'project_id' => $project->id,
        ]);
    }

    public function test_project_relationships_work_correctly(): void
    {
        $project = Project::factory()->create();
        
        // Test roles relationship
        $role = ProjectRole::factory()->create(['project_id' => $project->id]);
        $this->assertTrue($project->roles->contains($role));

        // Test permissions relationship
        $permission = ProjectPermission::factory()->create(['project_id' => $project->id]);
        $this->assertTrue($project->permissions->contains($permission));

        // Test members relationship
        $member = ProjectMember::factory()->create(['project_id' => $project->id]);
        $this->assertTrue($project->members->contains($member));

        // Test tickets relationship
        $ticket = Ticket::factory()->create(['project_id' => $project->id]);
        $this->assertTrue($project->tickets->contains($ticket));

        // Test statuses relationship
        $status = ProjectStatus::factory()->create(['project_id' => $project->id]);
        $this->assertTrue($project->statuses->contains($status));

        // Test labels relationship
        $label = ProjectLabel::factory()->create(['project_id' => $project->id]);
        $this->assertTrue($project->labels->contains($label));
    }

    public function test_project_relationships_are_defined(): void
    {
        $project = Project::factory()->create();
        
        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Relations\HasMany::class, $project->roles());
        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Relations\HasMany::class, $project->permissions());
        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Relations\HasMany::class, $project->members());
        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Relations\HasMany::class, $project->tickets());
        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Relations\HasMany::class, $project->statuses());
        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Relations\HasMany::class, $project->labels());
        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Relations\HasMany::class, $project->labelsStatuses());
    }

    public function test_unique_title_validation(): void
    {
        $existingProject = Project::factory()->create(['title' => 'Unique Project']);

        Livewire::test(ProjectResource\Pages\CreateProject::class)
            ->fillForm([
                'title' => 'Unique Project',
                'description' => 'Different description',
            ])
            ->call('create')
            ->assertHasFormErrors(['title']);
    }

    public function test_can_filter_projects_by_status(): void
    {
        $activeProject = Project::factory()->create(['title' => 'Active Project']);
        $deletedProject = Project::factory()->create(['title' => 'Deleted Project']);
        $deletedProject->delete(); // Soft delete

        Livewire::test(ProjectResource\Pages\ListProjects::class)
            ->assertCanSeeTableRecords([$activeProject])
            ->assertCanNotSeeTableRecords([$deletedProject]);
    }

    public function test_project_soft_deletes_work_correctly(): void
    {
        $project = Project::factory()->create();
        
        $project->delete();
        
        $this->assertSoftDeleted($project);
        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'title' => $project->title,
        ]);
        $this->assertNotNull($project->fresh()->deleted_at);
    }

    public function test_navigation_badge_updates_when_projects_change(): void
    {
        // Initially no projects
        $this->assertEquals('0', ProjectResource::getNavigationBadge());
        
        // Create a project
        Project::factory()->create();
        $this->assertEquals('1', ProjectResource::getNavigationBadge());
        
        // Create more projects
        Project::factory()->count(2)->create();
        $this->assertEquals('3', ProjectResource::getNavigationBadge());
    }

    public function test_can_bulk_delete_projects(): void
    {
        $projects = Project::factory()->count(3)->create();

        Livewire::test(ProjectResource\Pages\ListProjects::class)
            ->selectTableRecords($projects->pluck('id')->toArray())
            ->callTableBulkAction('delete')
            ->assertHasNoTableActionErrors();

        foreach ($projects as $project) {
            $this->assertSoftDeleted($project);
        }
    }

    public function test_project_pages_are_correctly_configured(): void
    {
        $pages = ProjectResource::getPages();
        
        $this->assertArrayHasKey('index', $pages);
        $this->assertArrayHasKey('create', $pages);
        $this->assertArrayHasKey('view', $pages);
        $this->assertArrayHasKey('edit', $pages);
        
        $this->assertEquals(ProjectResource\Pages\ListProjects::class, $pages['index']::class);
        $this->assertEquals(ProjectResource\Pages\CreateProject::class, $pages['create']::class);
        $this->assertEquals(ProjectResource\Pages\ViewProject::class, $pages['view']::class);
        $this->assertEquals(ProjectResource\Pages\EditProject::class, $pages['edit']::class);
    }

    public function test_cannot_access_without_authentication(): void
    {
        auth()->logout();

        $this->get(ProjectResource::getUrl('index'))
            ->assertRedirect('/admin/login');
    }

    public function test_project_model_uses_soft_deletes(): void
    {
        $project = new Project();
        
        $this->assertContains('Illuminate\Database\Eloquent\SoftDeletes', class_uses($project));
    }

    public function test_project_fillable_attributes(): void
    {
        $project = new Project();
        
        $this->assertEquals(['title', 'description'], $project->getFillable());
    }

    public function test_project_hidden_attributes(): void
    {
        $project = new Project();
        
        $this->assertEquals([
            'id',
            'created_at',
            'updated_at',
            'deleted_at'
        ], $project->getHidden());
    }
}