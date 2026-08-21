<?php

use App\Models\Client;
use App\Models\RepairOrder;
use App\Models\Vehicle;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public string $search = '';

    #[Computed]
    public function stats(): array
    {
        return [
            'clients' => Client::query()->count(),
            'vehicles' => Vehicle::query()->whereNull('archived_at')->count(),
            'active_repairs' => RepairOrder::query()->where('status', RepairOrder::STATUS_IN_PROGRESS)->count(),
        ];
    }

    #[Computed]
    public function vehicles()
    {
        $search = trim($this->search);

        return Vehicle::query()
            ->with('client')
            ->whereNull('archived_at')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query
                        ->where('license_plate', 'like', "%{$search}%")
                        ->orWhere('vin', 'like', "%{$search}%")
                        ->orWhere('make', 'like', "%{$search}%")
                        ->orWhere('model', 'like', "%{$search}%")
                        ->orWhereHas('client', function ($query) use ($search) {
                            $query
                                ->where('name', 'like', "%{$search}%")
                                ->orWhere('phone', 'like', "%{$search}%");
                        });
                });
            })
            ->latest()
            ->limit(10)
            ->get();
    }

    public function logout(): void
    {
        Auth::logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();

        $this->redirectRoute('login', navigate: true);
    }
};
?>

<div class="min-h-screen">
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-4 sm:px-6 lg:px-8">
            <div>
                <p class="text-xs font-semibold uppercase tracking-widest text-blue-600">Автосервис</p>
                <h1 class="text-xl font-bold">Карточки автомобилей</h1>
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ route('vehicles.create') }}" wire:navigate class="btn-primary">+ Автомобиль</a>
                <button wire:click="logout" class="rounded-lg px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">
                    Выйти
                </button>
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <section class="grid gap-4 sm:grid-cols-3">
            <article class="rounded-2xl bg-white p-5 shadow-sm">
                <p class="text-sm text-slate-500">Клиентов</p>
                <p class="mt-2 text-3xl font-bold">{{ $this->stats['clients'] }}</p>
            </article>
            <article class="rounded-2xl bg-white p-5 shadow-sm">
                <p class="text-sm text-slate-500">Автомобилей</p>
                <p class="mt-2 text-3xl font-bold">{{ $this->stats['vehicles'] }}</p>
            </article>
            <article class="rounded-2xl bg-white p-5 shadow-sm">
                <p class="text-sm text-slate-500">Сейчас в работе</p>
                <p class="mt-2 text-3xl font-bold text-blue-600">{{ $this->stats['active_repairs'] }}</p>
            </article>
        </section>

        <section class="mt-8 overflow-hidden rounded-2xl bg-white shadow-sm">
            <div class="border-b border-slate-200 p-5 sm:flex sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-lg font-bold">Автомобили</h2>
                    <p class="text-sm text-slate-500">Поиск по номеру, VIN, владельцу или телефону</p>
                </div>

                <input wire:model.live.debounce.300ms="search" type="search" placeholder="Начните вводить…"
                    class="mt-4 w-full rounded-xl border border-slate-300 px-4 py-2.5 outline-none focus:border-blue-500 focus:ring-4 focus:ring-blue-100 sm:mt-0 sm:w-80">
            </div>

            @if ($this->vehicles->isEmpty())
                <div class="px-5 py-16 text-center text-slate-500">
                    {{ $search ? 'Ничего не найдено.' : 'Автомобилей пока нет.' }}
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-5 py-3">Номер</th>
                                <th class="px-5 py-3">Автомобиль</th>
                                <th class="px-5 py-3">Владелец</th>
                                <th class="px-5 py-3">Пробег</th>
                                <th class="px-5 py-3">Техосмотр до</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($this->vehicles as $vehicle)
                                <tr wire:key="vehicle-{{ $vehicle->id }}" class="hover:bg-slate-50">
                                    <td class="px-5 py-4 font-bold">
                                        <a href="{{ route('vehicles.show', $vehicle) }}" wire:navigate class="text-blue-600 hover:underline">
                                            {{ $vehicle->license_plate }}
                                        </a>
                                    </td>
                                    <td class="px-5 py-4">{{ $vehicle->make }} {{ $vehicle->model }}</td>
                                    <td class="px-5 py-4">
                                        <div>{{ $vehicle->client->name }}</div>
                                        <div class="text-slate-500">{{ $vehicle->client->phone }}</div>
                                    </td>
                                    <td class="px-5 py-4">{{ $vehicle->mileage ? number_format($vehicle->mileage, 0, ',', ' ') . ' км' : '—' }}</td>
                                    <td class="px-5 py-4">{{ $vehicle->inspection_until?->format('d.m.Y') ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </main>
</div>