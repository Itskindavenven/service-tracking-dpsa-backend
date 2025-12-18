
# Next Steps & Todo List

## 1. Immediate Fixes (High Priority)

### Fix Unit Test Failures (`RoleDoesNotExist`)
The recent test run failed because the testing database was not seeded with the required Roles and Permissions. The application uses `spatie/laravel-permission`, and the tests expect roles like `QC`, `Marketing`, `Studio`, `Keuangan`, `Superuser`, `PPIC`, etc., to exist.

**Error Message:**
> `Spatie\Permission\Exceptions\RoleDoesNotExist: There is no role named 'QC' for guard 'web'.`

**Solution:**
You need to ensure the `RoleSeeder` (or `DatabaseSeeder`) is executed before the tests run.

**Option A (Recommended): Global Fix**
Modify `service-tracking/tests/TestCase.php` to seed the database automatically for every test.

```php
// service-tracking/tests/TestCase.php
protected function setUp(): void
{
    parent::setUp();
    // Run the DatabaseSeeder to create Roles, Permissions, and default Users
    $this->seed(); 
}
```

**Option B: Fix per Test Class**
Add the `$seed` property to specific test classes (e.g., `tests/Feature/DeliveryFlowTest.php`).

```php
class DeliveryFlowTest extends TestCase
{
    use RefreshDatabase;
    protected $seed = true; // Runs DatabaseSeeder automatically
    // ...
}
```

## 2. Docker Testing Instructions
Since you requested how to run tests in Docker without executing them manually right now, here is the reference:

**Run All Tests:**
```bash
docker-compose exec app php artisan test
```

**Run Specific Test File:**
```bash
docker-compose exec app php artisan test tests/Feature/DeliveryFlowTest.php
```

**Run Specific Test Method (Filter):**
```bash
docker-compose exec app php artisan test --filter qc_can_pass_project
```

## 3. Future Roadmap
- [ ] **Fix Logic Errors**: After fixing the Role errors, some tests might still fail due to logic or data issues. Review the output again.
- [ ] **Stress Testing**: Continue with the planned K6 stress tests.
- [ ] **Documentation**: Update `UNIT_TESTING.md` to include the Docker commands permanently.
