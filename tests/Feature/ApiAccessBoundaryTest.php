<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiAccessBoundaryTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_registration_creates_customer_and_returns_201(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'New Customer',
            'email' => 'new.customer@example.test',
            'password' => 'password123',
        ]);

        $response->assertCreated()->assertJsonPath('data.user.role', 'customer');
        $this->assertDatabaseHas('users', [
            'email' => 'new.customer@example.test',
            'role' => 'customer',
        ]);
    }

    public function test_public_registration_rejects_requested_admin_role_with_422(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'Unauthorized Admin',
            'email' => 'unauthorized@example.test',
            'password' => 'password123',
            'role' => 'admin',
        ]);

        $response->assertUnprocessable()->assertJsonValidationErrors('role');
        $this->assertDatabaseMissing('users', ['email' => 'unauthorized@example.test']);
    }

    public function test_operator_cannot_create_carrier_or_location_via_api(): void
    {
        $operator = User::create([
            'name' => 'Operator',
            'email' => 'operator@example.test',
            'password' => 'password123',
            'role' => 'operator',
        ]);

        $this->actingAs($operator);

        $this->postJson('/api/carriers', [
            'code' => 'NEWCARRIER',
            'name' => 'New Carrier',
            'transport_mode' => 'SEA',
        ])->assertForbidden();

        $this->postJson('/api/locations', [
            'code' => 'NEWPORT',
            'name' => 'New Port',
            'city' => 'Jakarta',
            'country' => 'Indonesia',
            'type' => 'PORT',
            'latitude' => -6.1,
            'longitude' => 106.8,
        ])->assertForbidden();

        $this->assertDatabaseMissing('carriers', ['code' => 'NEWCARRIER']);
        $this->assertDatabaseMissing('locations', ['code' => 'NEWPORT']);
    }

    public function test_customer_cannot_create_carrier_or_location_via_api(): void
    {
        $customer = User::create([
            'name' => 'Customer',
            'email' => 'customer@example.test',
            'password' => 'password123',
            'role' => 'customer',
        ]);

        $this->actingAs($customer);

        $this->postJson('/api/carriers', [
            'code' => 'CUSTOMERCARRIER',
            'name' => 'Customer Carrier',
            'transport_mode' => 'SEA',
        ])->assertForbidden();

        $this->postJson('/api/locations', [
            'code' => 'CUSTOMERPORT',
            'name' => 'Customer Port',
            'city' => 'Jakarta',
            'country' => 'Indonesia',
            'type' => 'PORT',
            'latitude' => -6.1,
            'longitude' => 106.8,
        ])->assertForbidden();

        $this->assertDatabaseMissing('carriers', ['code' => 'CUSTOMERCARRIER']);
        $this->assertDatabaseMissing('locations', ['code' => 'CUSTOMERPORT']);
    }
}
