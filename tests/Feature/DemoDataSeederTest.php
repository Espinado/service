<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\RepairOrder;
use App\Models\Vehicle;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoDataSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_data_contains_eight_vehicles_without_duplicates(): void
    {
        $this->seed(DemoDataSeeder::class);
        $this->seed(DemoDataSeeder::class);

        $this->assertSame(8, Client::query()->count());
        $this->assertSame(8, Vehicle::query()->count());
        $this->assertSame(7, RepairOrder::query()->count());
    }
}
