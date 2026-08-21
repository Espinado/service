<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\RepairOrder;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DemoDataSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $alexander = Client::query()->updateOrCreate(
            ['phone' => '+371 20000001'],
            ['name' => 'Александр Иванов', 'email' => 'alexander@example.com'],
        );

        $toyota = $alexander->vehicles()->updateOrCreate(
            ['license_plate' => 'KH-4821'],
            [
                'vin' => 'SB1BT56L90E123456',
                'make' => 'Toyota',
                'model' => 'Avensis',
                'year' => 2012,
                'transmission' => 'manual',
                'mileage' => 186500,
                'inspection_until' => '2027-04-30',
            ],
        );

        $toyotaRepair = $toyota->repairOrders()->updateOrCreate(
            ['received_at' => '2026-07-15', 'complaint' => 'Плановое техническое обслуживание'],
            [
                'mileage' => 185900,
                'diagnosis' => 'Автомобиль исправен. Требуется замена масла и фильтров.',
                'recommendations' => 'Проверить передние тормозные колодки через 5 000 км.',
                'next_service_mileage' => 195900,
                'status' => RepairOrder::STATUS_DELIVERED,
                'labor_total' => 35,
                'parts_total' => 78,
                'total' => 113,
                'completed_at' => '2026-07-15 15:30:00',
            ],
        );

        $toyotaRepair->works()->updateOrCreate(
            ['description' => 'Замена моторного масла и фильтров'],
            ['quantity' => 1, 'unit_price' => 35, 'total' => 35],
        );

        $toyotaRepair->parts()->updateOrCreate(
            ['name' => 'Моторное масло 5W-30'],
            ['part_number' => 'OIL-5W30', 'quantity' => 5, 'unit_price' => 12, 'total' => 60],
        );

        $toyotaRepair->parts()->updateOrCreate(
            ['name' => 'Масляный фильтр'],
            ['part_number' => 'OF-1042', 'quantity' => 1, 'unit_price' => 18, 'total' => 18],
        );

        $marina = Client::query()->updateOrCreate(
            ['phone' => '+371 20000002'],
            ['name' => 'Марина Петрова', 'email' => 'marina@example.com'],
        );

        $golf = $marina->vehicles()->updateOrCreate(
            ['license_plate' => 'MT-7356'],
            [
                'vin' => 'WVWZZZAUZJW123456',
                'make' => 'Volkswagen',
                'model' => 'Golf',
                'year' => 2018,
                'transmission' => 'automatic',
                'mileage' => 92100,
                'inspection_until' => '2027-01-18',
            ],
        );

        $golfRepair = $golf->repairOrders()->updateOrCreate(
            ['received_at' => '2026-08-05', 'complaint' => 'Скрип при торможении'],
            [
                'mileage' => 92100,
                'diagnosis' => 'Износ передних тормозных колодок.',
                'status' => RepairOrder::STATUS_READY,
                'labor_total' => 45,
                'parts_total' => 64,
                'total' => 109,
                'completed_at' => '2026-08-05 14:00:00',
            ],
        );

        $golfRepair->works()->updateOrCreate(
            ['description' => 'Замена передних тормозных колодок'],
            ['quantity' => 1, 'unit_price' => 45, 'total' => 45],
        );

        $golfRepair->parts()->updateOrCreate(
            ['name' => 'Комплект передних тормозных колодок'],
            ['part_number' => 'BRK-2210', 'quantity' => 1, 'unit_price' => 64, 'total' => 64],
        );

        $sergey = Client::query()->updateOrCreate(
            ['phone' => '+371 20000003'],
            ['name' => 'Сергей Озолс', 'email' => null],
        );

        $sergey->vehicles()->updateOrCreate(
            ['license_plate' => 'NX-2048'],
            [
                'vin' => 'YV1DZ8756C2123456',
                'make' => 'Volvo',
                'model' => 'XC60',
                'year' => 2015,
                'transmission' => 'automatic',
                'mileage' => 143200,
                'inspection_until' => '2027-06-10',
                'notes' => 'Клиент просит предварительно согласовывать дополнительные работы.',
            ],
        );
    }
}
