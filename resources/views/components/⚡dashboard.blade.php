<?php

use App\Models\Client;
use App\Models\RepairOrder;
use App\Models\Vehicle;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    private const SORT_FIELDS = [
        'license_plate',
        'make',
        'client',
        'mileage',
        'inspection_until',
        'created_at',
    ];

    public string $search = '';
    public string $sortField = 'created_at';
    public string $sortDirection = 'desc';
    public int $perPage = 10;

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedPerPage(): void
    {
        if (! in_array($this->perPage, [10, 25, 50], true)) {
            $this->perPage = 10;
        }

        $this->resetPage();
    }

    public function updatedSortField(): void
    {
        if (! in_array($this->sortField, self::SORT_FIELDS, true)) {
            $this->sortField = 'created_at';
        }

        $this->sortDirection = 'asc';
        $this->resetPage();
    }

    public function sortBy(string $field): void
    {
        abort_unless(in_array($field, self::SORT_FIELDS, true), 400);

        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField = $field;
            $this->sortDirection = 'asc';
        }

        $this->resetPage();
    }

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
        $sortField = in_array($this->sortField, self::SORT_FIELDS, true)
            ? $this->sortField
            : 'created_at';
        $sortDirection = $this->sortDirection === 'asc' ? 'asc' : 'desc';
        $perPage = in_array($this->perPage, [10, 25, 50], true) ? $this->perPage : 10;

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
            ->when(
                $sortField === 'client',
                fn ($query) => $query->orderBy(
                    Client::query()
                        ->select('name')
                        ->whereColumn('clients.id', 'vehicles.client_id'),
                    $sortDirection,
                ),
                fn ($query) => $query->orderBy($sortField, $sortDirection),
            )
            ->paginate($perPage);
    }

};
?>

<div class="min-h-screen">
    <header class="sticky top-14 z-10 border-b border-slate-200 bg-white/95 backdrop-blur lg:top-0">
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-3 px-3 py-3 sm:px-6 sm:py-4 lg:px-8">
            <div>
                <p class="text-[10px] font-semibold uppercase tracking-widest text-blue-600 sm:text-xs">Автосервис</p>
                <h1 class="text-base font-bold sm:text-xl">Карточки автомобилей</h1>
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ route('vehicles.create') }}" wire:navigate class="btn-primary whitespace-nowrap px-3 py-2.5 text-sm sm:px-5 sm:py-3 sm:text-base">
                    <span class="sm:hidden">+ Добавить</span>
                    <span class="hidden sm:inline">+ Автомобиль</span>
                </a>
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-7xl px-3 py-4 sm:px-6 sm:py-8 lg:px-8">
        <div class="sticky top-[7.125rem] z-[5] -mx-3 bg-slate-100 px-3 sm:top-[8.125rem] sm:-mx-6 sm:px-6 lg:top-[4.5rem] lg:-mx-8 lg:px-8">
            <section class="grid grid-cols-3 gap-2 sm:gap-4">
                <article class="rounded-xl bg-white p-3 shadow-sm sm:rounded-2xl sm:p-5">
                    <p class="text-sm font-medium text-slate-500">Клиентов</p>
                    <p class="mt-1 text-2xl font-bold sm:mt-2 sm:text-3xl">{{ $this->stats['clients'] }}</p>
                </article>
                <article class="rounded-xl bg-white p-3 shadow-sm sm:rounded-2xl sm:p-5">
                    <p class="text-sm font-medium text-slate-500">Авто</p>
                    <p class="mt-1 text-2xl font-bold sm:mt-2 sm:text-3xl">{{ $this->stats['vehicles'] }}</p>
                </article>
                <article class="rounded-xl bg-white p-3 shadow-sm sm:rounded-2xl sm:p-5">
                    <p class="text-sm font-medium text-slate-500">В работе</p>
                    <p class="mt-1 text-2xl font-bold text-blue-600 sm:mt-2 sm:text-3xl">{{ $this->stats['active_repairs'] }}</p>
                </article>
            </section>

            <section class="mt-4 overflow-hidden rounded-t-2xl bg-white shadow-sm sm:mt-8">
                <div class="border-b border-slate-200 p-4 sm:flex sm:items-center sm:justify-between sm:p-5">
                    <div>
                        <h2 class="text-lg font-bold">Автомобили</h2>
                        <p class="text-sm text-slate-500">Поиск по номеру, VIN, владельцу или телефону</p>
                    </div>

                    <input wire:model.live.debounce.300ms="search" type="search" placeholder="Номер, VIN, владелец…"
                        class="mt-4 w-full rounded-xl border border-slate-300 px-4 py-2.5 outline-none focus:border-blue-500 focus:ring-4 focus:ring-blue-100 sm:mt-0 sm:w-80">
                </div>

                <div class="flex items-center gap-2 border-b border-slate-100 p-3 md:hidden">
                    <select wire:model.live="sortField" class="field-input py-2.5 text-sm">
                        <option value="created_at">По дате добавления</option>
                        <option value="license_plate">По номеру</option>
                        <option value="make">По автомобилю</option>
                        <option value="client">По владельцу</option>
                        <option value="mileage">По пробегу</option>
                        <option value="inspection_until">По техосмотру</option>
                    </select>
                    <button wire:click="sortBy('{{ $sortField }}')" type="button"
                        class="shrink-0 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-lg"
                        aria-label="Изменить направление сортировки">
                        {{ $sortDirection === 'asc' ? '↑' : '↓' }}
                    </button>
                </div>
            </section>
        </div>

        <section class="overflow-hidden rounded-b-2xl bg-white shadow-sm">
            @if ($this->vehicles->isEmpty())
                <div class="px-5 py-16 text-center text-slate-500">
                    {{ $search ? 'Ничего не найдено.' : 'Автомобилей пока нет.' }}
                </div>
            @else
                <div class="hidden overflow-x-auto md:block">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                @foreach ([
                                    'license_plate' => 'Номер',
                                    'make' => 'Автомобиль',
                                    'client' => 'Владелец',
                                    'mileage' => 'Пробег',
                                    'inspection_until' => 'Техосмотр до',
                                ] as $field => $label)
                                    <th class="px-5 py-3">
                                        <button wire:click="sortBy('{{ $field }}')" type="button" class="flex items-center gap-1 hover:text-blue-600">
                                            {{ $label }}
                                            @if ($sortField === $field)
                                                <span>{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span>
                                            @endif
                                        </button>
                                    </th>
                                @endforeach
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

                <div class="divide-y divide-slate-100 md:hidden" wire:loading.class="opacity-50">
                    @foreach ($this->vehicles as $vehicle)
                        <a href="{{ route('vehicles.show', $vehicle) }}" wire:navigate wire:key="mobile-vehicle-{{ $vehicle->id }}"
                            class="block p-5 transition active:bg-slate-50">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <p class="text-xl font-bold text-blue-600">{{ $vehicle->license_plate }}</p>
                                    <p class="text-lg font-semibold">{{ $vehicle->make }} {{ $vehicle->model }}</p>
                                </div>
                                <span class="text-2xl text-slate-300">›</span>
                            </div>
                            <div class="mt-4 grid grid-cols-2 gap-4 text-base leading-6">
                                <div>
                                    <p class="text-sm font-medium text-slate-500">Владелец</p>
                                    <p class="font-medium">{{ $vehicle->client->name }}</p>
                                    <p class="text-slate-500">{{ $vehicle->client->phone }}</p>
                                </div>
                                <div>
                                    <p class="text-sm font-medium text-slate-500">Пробег</p>
                                    <p class="font-medium">{{ $vehicle->mileage ? number_format($vehicle->mileage, 0, ',', ' ').' км' : '—' }}</p>
                                    <p class="mt-1 text-sm text-slate-500">ТО до {{ $vehicle->inspection_until?->format('d.m.Y') ?? '—' }}</p>
                                </div>
                            </div>
                        </a>
                    @endforeach
                </div>

                <div class="border-t border-slate-100 p-3 sm:flex sm:items-center sm:justify-between sm:p-4">
                    <label class="mb-3 flex items-center gap-2 text-sm text-slate-500 sm:mb-0">
                        Показывать
                        <select wire:model.live="perPage" class="rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-slate-700">
                            <option value="10">10</option>
                            <option value="25">25</option>
                            <option value="50">50</option>
                        </select>
                    </label>
                    <div>{{ $this->vehicles->links() }}</div>
                </div>
            @endif
        </section>
    </main>
</div>