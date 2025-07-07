<?php

namespace Tests\Feature;

use App\Filament\Resources\Projects\ProjectResource;
use App\Filament\Resources\Tickets\TicketResource;
use App\Filament\Resources\Users\UserResource;
use App\Models\Project;
use App\Models\ProjectLabel;
use App\Models\ProjectMember;
use App\Models\ProjectStatus;
use App\Models\Ticket;
use App\Models\TicketStaff;
use App\Models\User;
use Livewire\Livewire;

class FilamentResourcesIntegrationTest extends FilamentResourceBaseTest
{
    public function test_complete_project_workflow(): void
    {
        // Step 1: Create a project
        $projectData = [
            'title' => 'E-commerce Platform',
            'description' => 'Complete e-commerce solution with admin panel',
        ];

        Livewire::test(ProjectResource\Pages\CreateProject::class)
            ->fillForm($projectData)
            ->call('create')
            ->assertHasNoFormErrors();

        $project = Project::where('title', 'E-commerce Platform')->first();
        $this->assertNotNull($project);

        // Step 2: Create project status and label
        $status = ProjectStatus::factory()->create([
            'project_id' => $project->id,
            'name' => 'In Progress',
        ]);

        $label = ProjectLabel::factory()->create([
            'project_id' => $project->id,
            'name' => 'Feature',
        ]);

        // Step 3: Create a ticket for this project
        $ticketData = [
            'title' => 'Implement User Authentication',
            'description' => 'Add login and registration functionality',
            'code' => 'ECOM-001',
            'project_id' => $project->id,
            'project_status_id' => $status->id,
            'project_label_id' => $label->id,
        ];

        Livewire::test(TicketResource\Pages\CreateTicket::class)
            ->fillForm($ticketData)
            ->call('create')
            ->assertHasNoFormErrors();

        $ticket = Ticket::where('code', 'ECOM-001')->first();
        $this->assertNotNull($ticket);
        $this->assertEquals($project->id, $ticket->project_id);

        // Step 4: Verify project shows in navigation badge
        $this->assertEquals('1', ProjectResource::getNavigationBadge());

        // Step 5: Verify ticket appears in project's tickets relation manager
        Livewire::test(ProjectResource\RelationManagers\TicketsRelationManager::class, [
            'ownerRecord' => $project,
            'pageClass' => ProjectResource\Pages\EditProject::class,
        ])
            ->assertCanSeeTableRecords([$ticket]);
    }

    public function test_user_project_ticket_relationships(): void
    {
        // Create a user
        $userData = [
            'name' => 'John Developer',
            'email' => 'john@example.com',
            'password' => 'password123',
            'active' => true,
        ];

        Livewire::test(UserResource\Pages\CreateUser::class)
            ->fillForm($userData)
            ->call('create')
            ->assertHasNoFormErrors();

        $user = User::where('email', 'john@example.com')->first();

        // Create a project
        $project = Project::factory()->create(['title' => 'Mobile App']);

        // Add user as project member
        ProjectMember::factory()->create([
            'user_id' => $user->id,
            'project_id' => $project->id,
        ]);

        // Create a ticket
        $ticket = Ticket::factory()->create(['project_id' => $project->id]);

        // Assign user to ticket
        TicketStaff::factory()->create([
            'user_id' => $user->id,
            'ticket_id' => $ticket->id,
        ]);

        // Verify relationships
        $this->assertTrue($user->projectMembers->contains('project_id', $project->id));
        $this->assertTrue($user->ticketStaffs->contains('ticket_id', $ticket->id));
        $this->assertTrue($project->members->contains('user_id', $user->id));
        $this->assertTrue($ticket->staff->contains('user_id', $user->id));
    }

    public function test_cross_resource_navigation(): void
    {
        $project = Project::factory()->create();
        $user = User::factory()->create();
        $ticket = Ticket::factory()->create(['project_id' => $project->id]);

        // Test navigation between resources
        $userListUrl = UserResource::getUrl('index');
        $projectListUrl = ProjectResource::getUrl('index');
        $ticketListUrl = TicketResource::getUrl('index');

        $this->get($userListUrl)->assertSuccessful();
        $this->get($projectListUrl)->assertSuccessful();
        $this->get($ticketListUrl)->assertSuccessful();

        // Test view pages
        $this->get(UserResource::getUrl('view', ['record' => $user]))->assertSuccessful();
        $this->get(ProjectResource::getUrl('view', ['record' => $project]))->assertSuccessful();
        $this->get(TicketResource::getUrl('view', ['record' => $ticket]))->assertSuccessful();
    }

    public function test_hierarchical_ticket_structure(): void
    {
        $project = Project::factory()->create();

        // Create parent ticket
        $parentTicketData = [
            'title' => 'User Management Module',
            'description' => 'Complete user management functionality',
            'code' => 'USER-000',
            'project_id' => $project->id,
        ];

        Livewire::test(TicketResource\Pages\CreateTicket::class)
            ->fillForm($parentTicketData)
            ->call('create')
            ->assertHasNoFormErrors();

        $parentTicket = Ticket::where('code', 'USER-000')->first();

        // Create child tickets
        $childTickets = [
            [
                'title' => 'User Registration',
                'description' => 'Implement user registration form',
                'code' => 'USER-001',
                'parent_id' => $parentTicket->id,
                'project_id' => $project->id,
            ],
            [
                'title' => 'User Login',
                'description' => 'Implement user login functionality',
                'code' => 'USER-002',
                'parent_id' => $parentTicket->id,
                'project_id' => $project->id,
            ],
        ];

        foreach ($childTickets as $childTicketData) {
            Livewire::test(TicketResource\Pages\CreateTicket::class)
                ->fillForm($childTicketData)
                ->call('create')
                ->assertHasNoFormErrors();
        }

        // Verify parent-child relationships
        $this->assertEquals(2, $parentTicket->children()->count());
        
        $childTicket = Ticket::where('code', 'USER-001')->first();
        $this->assertEquals($parentTicket->id, $childTicket->parent->id);
    }

    public function test_bulk_operations_across_resources(): void
    {
        // Create multiple users
        $users = User::factory()->count(3)->create();

        // Test bulk selection and operations on users
        Livewire::test(UserResource\Pages\ListUsers::class)
            ->selectTableRecords($users->pluck('id')->toArray())
            ->assertTableRecordsSelected($users->pluck('id')->toArray());

        // Create multiple projects
        $projects = Project::factory()->count(3)->create();

        // Test bulk operations on projects
        Livewire::test(ProjectResource\Pages\ListProjects::class)
            ->selectTableRecords($projects->pluck('id')->toArray())
            ->callTableBulkAction('delete')
            ->assertHasNoTableActionErrors();

        // Verify soft delete
        foreach ($projects as $project) {
            $this->assertSoftDeleted($project);
        }
    }

    public function test_search_functionality_across_resources(): void
    {
        // Create test data
        $user = User::factory()->create(['name' => 'Alice Smith']);
        $project = Project::factory()->create(['title' => 'Social Network']);
        $ticket = Ticket::factory()->create([
            'title' => 'Friend Request Feature',
            'project_id' => $project->id,
        ]);

        // Test search in users
        Livewire::test(UserResource\Pages\ListUsers::class)
            ->searchTable('Alice')
            ->assertCanSeeTableRecords([$user]);

        // Test search in projects
        Livewire::test(ProjectResource\Pages\ListProjects::class)
            ->searchTable('Social')
            ->assertCanSeeTableRecords([$project]);

        // Test search in tickets
        Livewire::test(TicketResource\Pages\ListTickets::class)
            ->searchTable('Friend Request')
            ->assertCanSeeTableRecords([$ticket]);
    }

    public function test_filtering_across_related_resources(): void
    {
        // Create projects
        $webProject = Project::factory()->create(['title' => 'Web Application']);
        $mobileProject = Project::factory()->create(['title' => 'Mobile Application']);

        // Create tickets for different projects
        $webTicket = Ticket::factory()->create([
            'title' => 'Web Feature',
            'project_id' => $webProject->id,
        ]);
        $mobileTicket = Ticket::factory()->create([
            'title' => 'Mobile Feature',
            'project_id' => $mobileProject->id,
        ]);

        // Test filtering tickets by project
        Livewire::test(TicketResource\Pages\ListTickets::class)
            ->filterTable('project', $webProject->id)
            ->assertCanSeeTableRecords([$webTicket])
            ->assertCanNotSeeTableRecords([$mobileTicket]);
    }

    public function test_data_consistency_across_resources(): void
    {
        $project = Project::factory()->create(['title' => 'Test Project']);
        $ticket = Ticket::factory()->create(['project_id' => $project->id]);

        // Update project and ensure ticket relationship remains intact
        Livewire::test(ProjectResource\Pages\EditProject::class, [
            'record' => $project->getRouteKey(),
        ])
            ->fillForm(['title' => 'Updated Test Project'])
            ->call('save')
            ->assertHasNoFormErrors();

        $ticket->refresh();
        $this->assertEquals($project->id, $ticket->project_id);
        $this->assertEquals('Updated Test Project', $ticket->project->title);
    }

    public function test_resource_permissions_and_access_control(): void
    {
        $project = Project::factory()->create();
        $user = User::factory()->create();
        $ticket = Ticket::factory()->create(['project_id' => $project->id]);

        // Test that all resources require authentication
        $this->assertRequiresAuthentication(UserResource::class, $user);
        $this->assertRequiresAuthentication(ProjectResource::class, $project);
        $this->assertRequiresAuthentication(TicketResource::class, $ticket);
    }

    public function test_navigation_badge_accuracy(): void
    {
        // Initially no projects
        $this->assertEquals('0', ProjectResource::getNavigationBadge());

        // Create projects and verify badge updates
        Project::factory()->count(2)->create();
        $this->assertEquals('2', ProjectResource::getNavigationBadge());

        // Soft delete a project and verify badge updates
        $project = Project::first();
        $project->delete();
        $this->assertEquals('1', ProjectResource::getNavigationBadge());
    }

    public function test_complete_crud_cycle_for_all_resources(): void
    {
        // Test User CRUD
        $this->assertCompleteCrudCycle(
            UserResource::class,
            ['name' => 'Test User', 'email' => 'test@example.com', 'password' => 'password', 'active' => true],
            ['name' => 'Updated User']
        );

        // Test Project CRUD
        $this->assertCompleteCrudCycle(
            ProjectResource::class,
            ['title' => 'Test Project', 'description' => 'Test Description'],
            ['title' => 'Updated Project']
        );

        // Test Ticket CRUD (requires project)
        $project = Project::factory()->create();
        $this->assertCompleteCrudCycle(
            TicketResource::class,
            ['title' => 'Test Ticket', 'description' => 'Test Description', 'code' => 'TEST-001', 'project_id' => $project->id],
            ['title' => 'Updated Ticket']
        );
    }

    private function assertCompleteCrudCycle(string $resourceClass, array $createData, array $updateData): void
    {
        $pageNamespace = str_replace('Resource', '', $resourceClass) . '\Pages';
        $createPageClass = $pageNamespace . '\Create' . class_basename($resourceClass);
        $editPageClass = $pageNamespace . '\Edit' . class_basename($resourceClass);
        $listPageClass = $pageNamespace . '\List' . str_replace('Resource', '', class_basename($resourceClass));

        // Create
        Livewire::test($createPageClass)
            ->fillForm($createData)
            ->call('create')
            ->assertHasNoFormErrors();

        // Find the created record
        $modelClass = $resourceClass::getModel();
        $record = $modelClass::latest()->first();
        $this->assertNotNull($record);

        // Read (List)
        Livewire::test($listPageClass)
            ->assertCanSeeTableRecords([$record]);

        // Update
        Livewire::test($editPageClass, ['record' => $record->getRouteKey()])
            ->fillForm($updateData)
            ->call('save')
            ->assertHasNoFormErrors();

        // Verify update
        foreach ($updateData as $key => $value) {
            $this->assertEquals($value, $record->fresh()->$key);
        }

        // Delete (soft delete if supported)
        if (in_array('Illuminate\Database\Eloquent\SoftDeletes', class_uses($record))) {
            Livewire::test($editPageClass, ['record' => $record->getRouteKey()])
                ->callAction(\Filament\Actions\DeleteAction::class);
            $this->assertSoftDeleted($record);
        }
    }
}