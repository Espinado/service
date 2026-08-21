<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\RepairOrder;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class VehicleCardTest extends TestCase
{
    use RefreshDatabase;

    public function test_vehicle_card_keeps_owner_and_repair_history(): void
    {
        $client = Client::query()->create([
            'name' => 'Иван Иванов',
            'phone' => '+371 20000000',
        ]);

        $vehicle = $client->vehicles()->create([
            'license_plate' => 'AB-1234',
            'make' => 'Toyota',
            'model' => 'Avensis',
            'mileage' => 185000,
        ]);

        $repair = $vehicle->repairOrders()->create([
            'received_at' => '2026-08-21',
            'mileage' => 185000,
            'complaint' => 'Посторонний шум в передней подвеске',
        ]);

        $this->assertTrue($vehicle->client->is($client));
        $this->assertTrue($vehicle->repairOrders->first()->is($repair));
        $this->assertSame(RepairOrder::STATUS_IN_PROGRESS, $repair->status);
        $this->assertSame('AB-1234', Vehicle::query()->first()->license_plate);
    }

    public function test_user_can_create_client_and_vehicle_card(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test('vehicles.create')
            ->set('clientName', 'Анна Петрова')
            ->set('clientPhone', '+371 21111111')
            ->set('licensePlate', 'cd-5678')
            ->set('vin', 'WVWZZZ3CZWE123456')
            ->set('make', 'Volkswagen')
            ->set('model', 'Passat')
            ->set('transmission', 'automatic')
            ->set('mileage', '150000')
            ->call('save')
            ->assertHasNoErrors();

        $vehicle = Vehicle::query()->with('client')->firstOrFail();

        $this->assertSame('CD-5678', $vehicle->license_plate);
        $this->assertSame('automatic', $vehicle->transmission);
        $this->assertSame('Анна Петрова', $vehicle->client->name);
    }

    public function test_user_can_search_and_select_existing_client(): void
    {
        $this->actingAs(User::factory()->create());

        $client = Client::query()->create([
            'name' => 'Сергей Орлов',
            'phone' => '+371 23334444',
            'email' => 'sergey@example.com',
        ]);

        Livewire::test('vehicles.create')
            ->set('newClient', false)
            ->set('clientSearch', '2333')
            ->assertSee('Сергей Орлов')
            ->call('selectClient', $client->id)
            ->set('licensePlate', 'GH-3456')
            ->set('make', 'Audi')
            ->set('model', 'A6')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertTrue(Vehicle::query()->firstOrFail()->client->is($client));
    }

    public function test_user_can_add_repair_with_work_and_part(): void
    {
        $this->actingAs(User::factory()->create());

        $client = Client::query()->create([
            'name' => 'Иван Иванов',
            'phone' => '+371 20000000',
        ]);

        $vehicle = $client->vehicles()->create([
            'license_plate' => 'EF-9012',
            'make' => 'Volvo',
            'model' => 'V70',
            'mileage' => 200000,
        ]);

        Livewire::test('repairs.create', ['vehicle' => $vehicle])
            ->set('mileage', '201000')
            ->set('complaint', 'Требуется плановое обслуживание')
            ->set('status', RepairOrder::STATUS_READY)
            ->set('works', [[
                'description' => 'Замена масла',
                'quantity' => 1,
                'unit_price' => 30,
            ]])
            ->set('parts', [[
                'name' => 'Моторное масло',
                'part_number' => '5W30',
                'quantity' => 5,
                'unit_price' => 12,
                'customer_supplied' => false,
            ]])
            ->call('save')
            ->assertHasNoErrors();

        $repair = RepairOrder::query()->with(['works', 'parts'])->firstOrFail();

        $this->assertSame('90.00', $repair->total);
        $this->assertCount(1, $repair->works);
        $this->assertCount(1, $repair->parts);
        $this->assertSame(201000, $vehicle->fresh()->mileage);
    }

    public function test_vehicle_list_can_be_paginated_and_sorted(): void
    {
        foreach (range(1, 12) as $number) {
            $client = Client::query()->create([
                'name' => "Клиент {$number}",
                'phone' => sprintf('+371 2100%04d', $number),
            ]);

            $client->vehicles()->create([
                'license_plate' => sprintf('AA-%04d', $number),
                'make' => 'Toyota',
                'model' => "Model {$number}",
            ]);
        }

        Livewire::test('dashboard')
            ->set('sortField', 'license_plate')
            ->set('sortDirection', 'asc')
            ->assertSee('AA-0001')
            ->assertDontSee('AA-0012')
            ->call('nextPage')
            ->assertSee('AA-0012')
            ->call('sortBy', 'license_plate')
            ->assertSet('sortDirection', 'desc')
            ->assertSee('AA-0012');
    }
}
