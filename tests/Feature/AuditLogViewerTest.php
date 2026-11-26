<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AuditLogViewerTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $operator;
    protected User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin Auditor',
            'email' => 'admin.audit@cargotrace.app',
            'password' => bcrypt('password'),
            'role' => 'admin',
        ]);

        $this->operator = User::create([
            'name' => 'Operator Duty',
            'email' => 'operator.audit@cargotrace.app',
            'password' => bcrypt('password'),
            'role' => 'operator',
        ]);

        $this->customer = User::create([
            'name' => 'Customer Observer',
            'email' => 'customer.audit@cargotrace.app',
            'password' => bcrypt('password'),
            'role' => 'customer',
        ]);
    }

    public function test_guest_is_redirected_to_login_from_audit_logs(): void
    {
        $response = $this->get('/audit-logs');
        $response->assertRedirect('/login');
    }

    public function test_operator_and_customer_are_forbidden_from_audit_logs(): void
    {
        $this->actingAs($this->operator);
        $this->get('/audit-logs')->assertForbidden();

        $this->actingAs($this->customer);
        $this->get('/audit-logs')->assertForbidden();
    }

    public function test_admin_can_view_audit_logs_and_stats(): void
    {
        $this->actingAs($this->admin);

        AuditLog::create([
            'user_id' => $this->admin->id,
            'action' => 'shipment.created',
            'auditable_type' => 'App\Models\Shipment',
            'auditable_id' => 1,
            'old_values' => null,
            'new_values' => ['shipment_number' => 'CT-2026-TEST01'],
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PHPUnit Test Agent',
        ]);

        $response = $this->get('/audit-logs');
        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('AuditLogs/Index')
            ->has('logs.data', 1)
            ->has('stats')
            ->has('stats.total_logs')
            ->has('stats.total_mutations_today')
            ->has('stats.unique_actors_count')
            ->has('stats.critical_exceptions_count')
            ->has('filters')
        );
    }

    public function test_admin_can_filter_audit_logs_by_action_and_search(): void
    {
        $this->actingAs($this->admin);

        AuditLog::create([
            'user_id' => $this->admin->id,
            'action' => 'shipment.status_changed',
            'auditable_type' => 'App\Models\Shipment',
            'auditable_id' => 10,
            'old_values' => ['current_status' => 'CREATED'],
            'new_values' => ['current_status' => 'IN_TRANSIT'],
            'ip_address' => '192.168.1.50',
            'user_agent' => 'Browser Alpha',
        ]);

        AuditLog::create([
            'user_id' => $this->admin->id,
            'action' => 'user.created',
            'auditable_type' => 'App\Models\User',
            'auditable_id' => 20,
            'old_values' => null,
            'new_values' => ['email' => 'new.user@cargotrace.app'],
            'ip_address' => '10.0.0.1',
            'user_agent' => 'Browser Beta',
        ]);

        // Filter by action
        $resAction = $this->get('/audit-logs?action=shipment.status_changed');
        $resAction->assertOk();
        $resAction->assertInertia(fn (Assert $page) => $page
            ->component('AuditLogs/Index')
            ->has('logs.data', 1)
            ->where('logs.data.0.action', 'shipment.status_changed')
        );

        // Filter by search actor IP or name
        $resSearch = $this->get('/audit-logs?search=192.168.1.50');
        $resSearch->assertOk();
        $resSearch->assertInertia(fn (Assert $page) => $page
            ->component('AuditLogs/Index')
            ->has('logs.data', 1)
            ->where('logs.data.0.ip_address', '192.168.1.50')
        );
    }
}
