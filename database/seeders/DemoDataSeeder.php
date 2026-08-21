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
            ['complaint' => 'Плановое техническое обслуживание'],
            [
                'received_at' => '2026-07-15',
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
            ['complaint' => 'Скрип при торможении'],
            [
                'received_at' => '2026-08-05',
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

        $additionalVehicles = [
            [
                'client' => ['name' => 'Елена Смирнова', 'phone' => '+371 20000004', 'email' => 'elena@example.com'],
                'vehicle' => ['license_plate' => 'LP-4589', 'vin' => 'WBA3D31070F123456', 'make' => 'BMW', 'model' => '320d', 'year' => 2016, 'transmission' => 'automatic', 'mileage' => 128400, 'inspection_until' => '2027-03-22'],
                'repair' => ['date' => '2026-06-18', 'mileage' => 127800, 'complaint' => 'Не работает кондиционер', 'diagnosis' => 'Недостаточное давление хладагента.', 'work' => 'Диагностика и заправка кондиционера', 'work_price' => 55, 'part' => 'Хладагент R134a', 'part_number' => 'R134A', 'part_quantity' => 1, 'part_price' => 38],
            ],
            [
                'client' => ['name' => 'Николай Калныньш', 'phone' => '+371 20000005', 'email' => 'nikolajs@example.com'],
                'vehicle' => ['license_plate' => 'RC-1122', 'vin' => 'TMBJG7NE5J0123456', 'make' => 'Škoda', 'model' => 'Octavia', 'year' => 2019, 'transmission' => 'manual', 'mileage' => 76400, 'inspection_until' => '2027-08-03'],
                'repair' => ['date' => '2026-07-28', 'mileage' => 76050, 'complaint' => 'Плановая замена тормозной жидкости', 'diagnosis' => 'Срок эксплуатации жидкости превышен.', 'work' => 'Замена тормозной жидкости', 'work_price' => 32, 'part' => 'Тормозная жидкость DOT 4', 'part_number' => 'DOT4-1L', 'part_quantity' => 1, 'part_price' => 14],
            ],
            [
                'client' => ['name' => 'Дмитрий Соколов', 'phone' => '+371 20000006', 'email' => null],
                'vehicle' => ['license_plate' => 'JB-9087', 'vin' => 'WDD2120021A123456', 'make' => 'Mercedes-Benz', 'model' => 'E 220', 'year' => 2014, 'transmission' => 'automatic', 'mileage' => 214700, 'inspection_until' => '2026-12-14'],
                'repair' => ['date' => '2026-08-09', 'mileage' => 214700, 'complaint' => 'Вибрация при движении', 'diagnosis' => 'Нарушена балансировка передних колёс.', 'work' => 'Балансировка четырёх колёс', 'work_price' => 40, 'part' => 'Балансировочные грузики', 'part_number' => 'WG-SET', 'part_quantity' => 1, 'part_price' => 8],
            ],
            [
                'client' => ['name' => 'Ольга Берзиня', 'phone' => '+371 20000007', 'email' => 'olga@example.com'],
                'vehicle' => ['license_plate' => 'HP-6614', 'vin' => 'SHSRE6750DU123456', 'make' => 'Honda', 'model' => 'CR-V', 'year' => 2013, 'transmission' => 'automatic', 'mileage' => 167300, 'inspection_until' => '2027-02-09'],
                'repair' => ['date' => '2026-08-12', 'mileage' => 167300, 'complaint' => 'Стук в задней подвеске', 'diagnosis' => 'Изношены втулки заднего стабилизатора.', 'work' => 'Замена втулок заднего стабилизатора', 'work_price' => 48, 'part' => 'Комплект втулок стабилизатора', 'part_number' => 'STB-CRV-2', 'part_quantity' => 1, 'part_price' => 26],
            ],
            [
                'client' => ['name' => 'Андрей Кузнецов', 'phone' => '+371 20000008', 'email' => 'andrey@example.com'],
                'vehicle' => ['license_plate' => 'KV-3205', 'vin' => 'WF0XXXTTGXG123456', 'make' => 'Ford', 'model' => 'Transit', 'year' => 2017, 'transmission' => 'manual', 'mileage' => 238900, 'inspection_until' => '2027-05-26'],
                'repair' => ['date' => '2026-08-18', 'mileage' => 238900, 'complaint' => 'Автомобиль плохо заводится', 'diagnosis' => 'Низкая ёмкость аккумулятора.', 'work' => 'Проверка и замена аккумулятора', 'work_price' => 25, 'part' => 'Аккумулятор 95 Ah', 'part_number' => 'BAT-95AH', 'part_quantity' => 1, 'part_price' => 135],
            ],
        ];

        foreach ($additionalVehicles as $data) {
            $client = Client::query()->updateOrCreate(
                ['phone' => $data['client']['phone']],
                ['name' => $data['client']['name'], 'email' => $data['client']['email']],
            );

            $vehicle = $client->vehicles()->updateOrCreate(
                ['license_plate' => $data['vehicle']['license_plate']],
                $data['vehicle'],
            );

            $repairData = $data['repair'];
            $partTotal = $repairData['part_quantity'] * $repairData['part_price'];
            $repair = $vehicle->repairOrders()->updateOrCreate(
                ['complaint' => $repairData['complaint']],
                [
                    'received_at' => $repairData['date'],
                    'mileage' => $repairData['mileage'],
                    'diagnosis' => $repairData['diagnosis'],
                    'status' => RepairOrder::STATUS_DELIVERED,
                    'labor_total' => $repairData['work_price'],
                    'parts_total' => $partTotal,
                    'total' => $repairData['work_price'] + $partTotal,
                    'completed_at' => $repairData['date'].' 16:00:00',
                ],
            );

            $repair->works()->updateOrCreate(
                ['description' => $repairData['work']],
                ['quantity' => 1, 'unit_price' => $repairData['work_price'], 'total' => $repairData['work_price']],
            );

            $repair->parts()->updateOrCreate(
                ['name' => $repairData['part']],
                [
                    'part_number' => $repairData['part_number'],
                    'quantity' => $repairData['part_quantity'],
                    'unit_price' => $repairData['part_price'],
                    'total' => $partTotal,
                ],
            );
        }
    }
}
