# Filament Resources Test Suite

This test suite provides comprehensive coverage for all Filament resources in the application, including UserResource, TicketResource, and ProjectResource.

## Test Structure

The test suite is organized into several test files:

### Individual Resource Tests

1. **`UserResourceTest.php`** - Tests for the UserResource
2. **`TicketResourceTest.php`** - Tests for the TicketResource  
3. **`ProjectResourceTest.php`** - Tests for the ProjectResource

### Shared Infrastructure

4. **`FilamentResourceBaseTest.php`** - Base test class with common functionality
5. **`FilamentResourcesIntegrationTest.php`** - Integration tests across all resources

## What's Covered

### Core Functionality Tests

#### Resource Configuration
- ✅ Correct model assignment
- ✅ Navigation icon configuration
- ✅ Navigation group assignment (where applicable)
- ✅ Navigation badge functionality

#### CRUD Operations
- ✅ **Create**: Form validation, successful creation, database persistence
- ✅ **Read**: List view, individual record view, table display
- ✅ **Update**: Form validation, successful updates, data persistence
- ✅ **Delete**: Soft delete functionality, proper deletion handling

#### Page Access & Navigation
- ✅ List page accessibility
- ✅ Create page accessibility
- ✅ View page accessibility
- ✅ Edit page accessibility
- ✅ Authentication requirements

### Advanced Features

#### Table Functionality
- ✅ **Search**: Global search across records
- ✅ **Sorting**: Column sorting (ascending/descending)
- ✅ **Filtering**: Resource-specific filters
- ✅ **Bulk Operations**: Multi-record selection and actions
- ✅ **Column Display**: Proper column configuration

#### Form Features
- ✅ **Field Validation**: Required field validation
- ✅ **Custom Validation**: Business logic validation (unique constraints, etc.)
- ✅ **Field Types**: Proper form field configuration
- ✅ **Data Binding**: Form data mapping to models

#### Relationships & Dependencies
- ✅ **Model Relationships**: Proper Eloquent relationship testing
- ✅ **Relation Managers**: ProjectResource tickets relation manager
- ✅ **Cross-Resource Dependencies**: Project-Ticket-User relationships
- ✅ **Hierarchical Data**: Parent-child ticket relationships

### Data Integrity & Business Logic

#### UserResource Specific
- ✅ Email uniqueness validation
- ✅ Active/inactive user status
- ✅ Password handling
- ✅ Project membership relationships
- ✅ Ticket assignment relationships

#### TicketResource Specific
- ✅ Ticket code uniqueness
- ✅ Project association requirements
- ✅ Parent-child ticket hierarchies
- ✅ Circular reference prevention
- ✅ Soft delete functionality
- ✅ Ticket scope implementation

#### ProjectResource Specific
- ✅ Project title uniqueness
- ✅ Navigation badge counting
- ✅ Tickets relation manager
- ✅ Soft delete functionality
- ✅ Multiple relationship types (members, roles, permissions, etc.)

### Integration & Workflow Tests

#### Cross-Resource Workflows
- ✅ Complete project creation → ticket creation workflow
- ✅ User assignment to projects and tickets
- ✅ Navigation between related resources
- ✅ Data consistency across updates

#### Security & Access Control
- ✅ Authentication requirements for all resources
- ✅ Proper redirect behavior for unauthenticated users
- ✅ FilamentUser interface implementation

## Running the Tests

### Prerequisites

Ensure you have the following set up:

1. **Database**: Tests use in-memory SQLite database (configured in `phpunit.xml`)
2. **Factories**: All model factories must be properly configured
3. **Filament Testing Package**: Included with Filament v4

### Run All Tests

```bash
# Run all tests
php artisan test

# Run only Filament resource tests
php artisan test tests/Feature/UserResourceTest.php
php artisan test tests/Feature/TicketResourceTest.php
php artisan test tests/Feature/ProjectResourceTest.php
php artisan test tests/Feature/FilamentResourcesIntegrationTest.php
```

### Run Specific Test Categories

```bash
# Run only integration tests
php artisan test tests/Feature/FilamentResourcesIntegrationTest.php

# Run tests for a specific resource
php artisan test tests/Feature/UserResourceTest.php

# Run a specific test method
php artisan test --filter test_can_create_user
```

### Run with Coverage

```bash
# Generate test coverage report
php artisan test --coverage
```

## Test Dependencies

### Required Models and Factories

The tests require the following models to have proper factories:

- `User` (with UserFactory)
- `Project` (with ProjectFactory)
- `Ticket` (with TicketFactory)
- `ProjectStatus` (with ProjectStatusFactory)
- `ProjectLabel` (with ProjectLabelFactory)
- `ProjectMember` (with ProjectMemberFactory)
- `TicketStaff` (with TicketStaffFactory)
- `ProjectRole` (with ProjectRoleFactory)
- `ProjectPermission` (with ProjectPermissionFactory)

### Required Relationships

Ensure the following Eloquent relationships are properly defined:

#### User Model
- `projectMembers()` - HasMany to ProjectMember
- `ticketStaffs()` - HasMany to TicketStaff

#### Project Model
- `tickets()` - HasMany to Ticket
- `members()` - HasMany to ProjectMember
- `statuses()` - HasMany to ProjectStatus
- `labels()` - HasMany to ProjectLabel
- `roles()` - HasMany to ProjectRole
- `permissions()` - HasMany to ProjectPermission

#### Ticket Model
- `project()` - BelongsTo Project
- `parent()` - BelongsTo Ticket
- `children()` - HasMany to Ticket
- `projectStatus()` - BelongsTo ProjectStatus
- `projectLabel()` - BelongsTo ProjectLabel
- `staff()` - HasMany to TicketStaff

## Debugging Failed Tests

### Common Issues

1. **Missing Factories**: Ensure all model factories are created and properly configured
2. **Relationship Issues**: Verify Eloquent relationships are correctly defined
3. **Validation Rules**: Check that form validation rules match test expectations
4. **Database Migration**: Ensure all required tables and columns exist

### Debugging Commands

```bash
# Run tests with detailed output
php artisan test --verbose

# Run a single test with debugging
php artisan test --filter test_method_name --stop-on-failure

# Check database schema
php artisan migrate:status
php artisan migrate:fresh --seed  # Reset database with test data
```

## Extending the Tests

### Adding New Tests

To add tests for new functionality:

1. **New Resource**: Create a new test file following the pattern `{Resource}Test.php`
2. **Extend Base Class**: Use `FilamentResourceBaseTest` for common functionality
3. **Follow Conventions**: Use descriptive test method names starting with `test_`

### Example New Test

```php
public function test_new_functionality(): void
{
    // Arrange
    $data = $this->createTestData();
    
    // Act
    $result = $this->performAction($data);
    
    // Assert
    $this->assertExpectedOutcome($result);
}
```

### Test Naming Conventions

- Use descriptive names: `test_can_create_user_with_valid_data`
- Group related tests: `test_user_validation_*`
- Use underscores for readability: `test_navigation_badge_updates_correctly`

## Performance Considerations

### Database Transactions
- Tests use `RefreshDatabase` trait for clean state
- Each test runs in a transaction that's rolled back

### Factory Optimization
- Use `create()` only when database persistence is needed
- Use `make()` for in-memory objects when possible
- Batch create records when testing bulk operations

## Maintenance

### Regular Updates
1. Update tests when adding new Filament resource features
2. Add tests for new validation rules or business logic
3. Update integration tests when relationships change

### Continuous Integration
These tests are designed to run in CI/CD pipelines:
- No external dependencies required
- Uses in-memory database
- Predictable test data through factories
- Comprehensive coverage of critical paths

---

## Test Statistics

- **Total Test Methods**: 100+
- **Resources Covered**: 3 (User, Ticket, Project)
- **Integration Scenarios**: 12+
- **CRUD Operations**: Full coverage for all resources
- **Relationship Testing**: Complete relationship matrix
- **Security Testing**: Authentication and authorization
- **UI Testing**: Form validation, table operations, navigation

This comprehensive test suite ensures that all Filament resources function correctly individually and work together seamlessly as part of the complete application.