<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BootstrapAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        foreach (['BOOTSTRAP_ADMIN_NAME', 'BOOTSTRAP_ADMIN_EMAIL', 'BOOTSTRAP_ADMIN_PASSWORD'] as $key) {
            putenv($key);
        }

        parent::tearDown();
    }

    public function test_deployment_secrets_create_one_admin_with_a_hashed_password(): void
    {
        $this->setBootstrapCredentials();

        $this->artisan('cargotrace:bootstrap-admin', ['--from-env' => true])->assertExitCode(0);

        $admin = User::sole();
        $this->assertSame('admin', $admin->role);
        $this->assertTrue(Hash::check('LongSecurePass123!', $admin->password));
    }

    public function test_an_existing_admin_cannot_be_replaced_or_duplicated(): void
    {
        $existing = User::factory()->create(['role' => 'admin']);
        $this->setBootstrapCredentials();

        $this->artisan('cargotrace:bootstrap-admin', ['--from-env' => true])->assertExitCode(0);

        $this->assertSame($existing->id, User::sole()->id);
    }

    public function test_invalid_deployment_password_does_not_create_an_admin(): void
    {
        $this->setBootstrapCredentials('password');

        $this->artisan('cargotrace:bootstrap-admin', ['--from-env' => true])->assertExitCode(1);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_missing_deployment_secrets_do_not_create_an_admin(): void
    {
        $this->artisan('cargotrace:bootstrap-admin', ['--from-env' => true])->assertExitCode(1);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_existing_customer_email_is_not_promoted_to_admin(): void
    {
        User::factory()->create(['email' => 'initial-admin@example.test', 'role' => 'customer']);
        $this->setBootstrapCredentials();

        $this->artisan('cargotrace:bootstrap-admin', ['--from-env' => true])->assertExitCode(1);

        $this->assertSame('customer', User::sole()->role);
    }

    private function setBootstrapCredentials(string $password = 'LongSecurePass123!'): void
    {
        putenv('BOOTSTRAP_ADMIN_NAME=Initial Administrator');
        putenv('BOOTSTRAP_ADMIN_EMAIL=initial-admin@example.test');
        putenv('BOOTSTRAP_ADMIN_PASSWORD='.$password);
    }
}
