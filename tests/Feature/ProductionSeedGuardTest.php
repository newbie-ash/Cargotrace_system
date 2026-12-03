<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use LogicException;
use Tests\TestCase;

class ProductionSeedGuardTest extends TestCase
{
    public function test_demo_seeder_rejects_production_before_writing_data(): void
    {
        app()->detectEnvironment(fn () => 'production');

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('Demo data with public credentials cannot be seeded in production.');

        (new DatabaseSeeder)->run();
    }
}
