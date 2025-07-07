<?php

namespace Tests\Feature;

use App\Filament\Resources\Tickets\TicketResource;
use App\Models\Project;
use App\Models\ProjectLabel;
use App\Models\ProjectStatus;
use App\Models\Ticket;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Testing\TestsActions;
use Filament\Testing\TestsPages;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TicketResourceTest extends TestCase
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

    public function test_ticket_resource_has_correct_model(): void
    {
        $this->assertEquals(Ticket::class, TicketResource::getModel());
    }

    public function test_ticket_resource_has_navigation_icon(): void
    {
        $this->assertNotNull(TicketResource::getNavigationIcon());
    }

    public function test_can_access_ticket_list_page(): void
    {
        $this->get(TicketResource::getUrl('index'))
            ->assertSuccessful();
    }

    public function test_can_list_tickets(): void
    {
        $project = Project::factory()->create();
        $tickets = Ticket::factory()->count(5)->create(['project_id' => $project->id]);

        Livewire::test(TicketResource\Pages\ListTickets::class)
            ->assertCanSeeTableRecords($tickets);
    }

    public function test_can_access_ticket_create_page(): void
    {
        $this->get(TicketResource::getUrl('create'))
            ->assertSuccessful();
    }

    public function test_can_create_ticket(): void
    {
        $project = Project::factory()->create();
        $status = ProjectStatus::factory()->create(['project_id' => $project->id]);
        $label = ProjectLabel::factory()->create(['project_id' => $project->id]);

        $ticketData = [
            'title' => 'Test Ticket',
            'description' => 'This is a test ticket description',
            'code' => 'TEST-001',
            'project_id' => $project->id,
            'project_status_id' => $status->id,
            'project_label_id' => $label->id,
        ];

        Livewire::test(TicketResource\Pages\CreateTicket::class)
            ->fillForm($ticketData)
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('tickets', [
            'title' => 'Test Ticket',
            'description' => 'This is a test ticket description',
            'code' => 'TEST-001',
            'project_id' => $project->id,
        ]);
    }

    public function test_can_validate_ticket_creation(): void
    {
        Livewire::test(TicketResource\Pages\CreateTicket::class)
            ->fillForm([
                'title' => '',
                'description' => '',
                'code' => '',
            ])
            ->call('create')
            ->assertHasFormErrors(['title', 'description', 'code']);
    }

    public function test_can_create_child_ticket(): void
    {
        $project = Project::factory()->create();
        $parentTicket = Ticket::factory()->create(['project_id' => $project->id]);

        $childTicketData = [
            'title' => 'Child Ticket',
            'description' => 'This is a child ticket',
            'code' => 'CHILD-001',
            'parent_id' => $parentTicket->id,
            'project_id' => $project->id,
        ];

        Livewire::test(TicketResource\Pages\CreateTicket::class)
            ->fillForm($childTicketData)
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('tickets', [
            'title' => 'Child Ticket',
            'parent_id' => $parentTicket->id,
        ]);
    }

    public function test_can_access_ticket_view_page(): void
    {
        $project = Project::factory()->create();
        $ticket = Ticket::factory()->create(['project_id' => $project->id]);

        $this->get(TicketResource::getUrl('view', ['record' => $ticket]))
            ->assertSuccessful();
    }

    public function test_can_view_ticket(): void
    {
        $project = Project::factory()->create();
        $ticket = Ticket::factory()->create([
            'title' => 'Test Ticket View',
            'description' => 'Test description',
            'project_id' => $project->id,
        ]);

        Livewire::test(TicketResource\Pages\ViewTicket::class, [
            'record' => $ticket->getRouteKey(),
        ])
            ->assertFormSet([
                'title' => 'Test Ticket View',
                'description' => 'Test description',
            ]);
    }

    public function test_can_access_ticket_edit_page(): void
    {
        $project = Project::factory()->create();
        $ticket = Ticket::factory()->create(['project_id' => $project->id]);

        $this->get(TicketResource::getUrl('edit', ['record' => $ticket]))
            ->assertSuccessful();
    }

    public function test_can_edit_ticket(): void
    {
        $project = Project::factory()->create();
        $ticket = Ticket::factory()->create(['project_id' => $project->id]);
        
        $newData = [
            'title' => 'Updated Ticket Title',
            'description' => 'Updated description',
            'code' => 'UPD-001',
        ];

        Livewire::test(TicketResource\Pages\EditTicket::class, [
            'record' => $ticket->getRouteKey(),
        ])
            ->fillForm($newData)
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('tickets', [
            'id' => $ticket->id,
            'title' => 'Updated Ticket Title',
            'description' => 'Updated description',
            'code' => 'UPD-001',
        ]);
    }

    public function test_can_validate_ticket_edit(): void
    {
        $project = Project::factory()->create();
        $ticket = Ticket::factory()->create(['project_id' => $project->id]);

        Livewire::test(TicketResource\Pages\EditTicket::class, [
            'record' => $ticket->getRouteKey(),
        ])
            ->fillForm([
                'title' => '',
                'description' => '',
            ])
            ->call('save')
            ->assertHasFormErrors(['title', 'description']);
    }

    public function test_can_soft_delete_ticket(): void
    {
        $project = Project::factory()->create();
        $ticket = Ticket::factory()->create(['project_id' => $project->id]);

        Livewire::test(TicketResource\Pages\EditTicket::class, [
            'record' => $ticket->getRouteKey(),
        ])
            ->callAction(DeleteAction::class)
            ->assertActionExists(DeleteAction::class);

        $this->assertSoftDeleted($ticket);
    }

    public function test_can_search_tickets(): void
    {
        $project = Project::factory()->create();
        $ticketA = Ticket::factory()->create([
            'title' => 'Bug Fix Ticket',
            'project_id' => $project->id,
        ]);
        $ticketB = Ticket::factory()->create([
            'title' => 'Feature Request',
            'project_id' => $project->id,
        ]);

        Livewire::test(TicketResource\Pages\ListTickets::class)
            ->searchTable('Bug Fix')
            ->assertCanSeeTableRecords([$ticketA])
            ->assertCanNotSeeTableRecords([$ticketB]);
    }

    public function test_can_sort_tickets(): void
    {
        $project = Project::factory()->create();
        $tickets = Ticket::factory()->count(3)->create(['project_id' => $project->id]);

        Livewire::test(TicketResource\Pages\ListTickets::class)
            ->sortTable('title')
            ->assertCanSeeTableRecords($tickets->sortBy('title'), inOrder: true)
            ->sortTable('title', 'desc')
            ->assertCanSeeTableRecords($tickets->sortByDesc('title'), inOrder: true);
    }

    public function test_can_filter_tickets_by_project(): void
    {
        $projectA = Project::factory()->create(['title' => 'Project A']);
        $projectB = Project::factory()->create(['title' => 'Project B']);
        
        $ticketA = Ticket::factory()->create(['project_id' => $projectA->id]);
        $ticketB = Ticket::factory()->create(['project_id' => $projectB->id]);

        Livewire::test(TicketResource\Pages\ListTickets::class)
            ->filterTable('project', $projectA->id)
            ->assertCanSeeTableRecords([$ticketA])
            ->assertCanNotSeeTableRecords([$ticketB]);
    }

    public function test_unique_code_validation(): void
    {
        $project = Project::factory()->create();
        $existingTicket = Ticket::factory()->create([
            'code' => 'DUPLICATE-001',
            'project_id' => $project->id,
        ]);

        Livewire::test(TicketResource\Pages\CreateTicket::class)
            ->fillForm([
                'title' => 'New Ticket',
                'description' => 'New description',
                'code' => 'DUPLICATE-001',
                'project_id' => $project->id,
            ])
            ->call('create')
            ->assertHasFormErrors(['code']);
    }

    public function test_ticket_list_displays_correct_columns(): void
    {
        $project = Project::factory()->create();
        $ticket = Ticket::factory()->create([
            'title' => 'Test Ticket',
            'code' => 'TEST-001',
            'project_id' => $project->id,
        ]);

        Livewire::test(TicketResource\Pages\ListTickets::class)
            ->assertTableColumnExists('title')
            ->assertTableColumnExists('code')
            ->assertTableColumnExists('project_id');
    }

    public function test_ticket_form_has_required_fields(): void
    {
        Livewire::test(TicketResource\Pages\CreateTicket::class)
            ->assertFormFieldExists('title')
            ->assertFormFieldExists('description')
            ->assertFormFieldExists('code')
            ->assertFormFieldExists('project_id');
    }

    public function test_ticket_relationships_work_correctly(): void
    {
        $project = Project::factory()->create();
        $status = ProjectStatus::factory()->create(['project_id' => $project->id]);
        $label = ProjectLabel::factory()->create(['project_id' => $project->id]);
        
        $parentTicket = Ticket::factory()->create(['project_id' => $project->id]);
        $childTicket = Ticket::factory()->create([
            'parent_id' => $parentTicket->id,
            'project_id' => $project->id,
            'project_status_id' => $status->id,
            'project_label_id' => $label->id,
        ]);

        // Test parent-child relationship
        $this->assertEquals($parentTicket->id, $childTicket->parent->id);
        $this->assertTrue($parentTicket->children->contains($childTicket));

        // Test project relationship
        $this->assertEquals($project->id, $childTicket->project->id);

        // Test status relationship
        $this->assertEquals($status->id, $childTicket->projectStatus->id);

        // Test label relationship
        $this->assertEquals($label->id, $childTicket->projectLabel->id);
    }

    public function test_cannot_create_circular_parent_child_relationship(): void
    {
        $project = Project::factory()->create();
        $parentTicket = Ticket::factory()->create(['project_id' => $project->id]);
        $childTicket = Ticket::factory()->create([
            'parent_id' => $parentTicket->id,
            'project_id' => $project->id,
        ]);

        // Try to make parent a child of its own child (circular reference)
        Livewire::test(TicketResource\Pages\EditTicket::class, [
            'record' => $parentTicket->getRouteKey(),
        ])
            ->fillForm([
                'parent_id' => $childTicket->id,
            ])
            ->call('save')
            ->assertHasFormErrors(['parent_id']);
    }

    public function test_tickets_are_scoped_correctly(): void
    {
        // This tests the TicketScope applied to the model
        $project = Project::factory()->create();
        $activeTicket = Ticket::factory()->create(['project_id' => $project->id]);
        $deletedTicket = Ticket::factory()->create(['project_id' => $project->id]);
        
        $deletedTicket->delete(); // Soft delete

        $visibleTickets = Ticket::all();
        
        $this->assertTrue($visibleTickets->contains($activeTicket));
        $this->assertFalse($visibleTickets->contains($deletedTicket));
    }

    public function test_ticket_staff_relationship(): void
    {
        $project = Project::factory()->create();
        $ticket = Ticket::factory()->create(['project_id' => $project->id]);
        
        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Relations\HasMany::class, $ticket->staff());
    }

    public function test_cannot_access_without_authentication(): void
    {
        auth()->logout();

        $this->get(TicketResource::getUrl('index'))
            ->assertRedirect('/admin/login');
    }
}