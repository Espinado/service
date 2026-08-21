<?php

use App\Models\RepairOrder;
use App\Models\Vehicle;
use Livewire\Component;

new class extends Component
{
    public Vehicle $vehicle;

    public function mount(Vehicle $vehicle): void
    {
        $this->vehicle = $vehicle->load([
            'client',
            'repairOrders' => fn ($query) => $query->with(['works', 'parts'])->latest('received_at'),
        ]);
    }

    public function statusLabel(string $status): string
    {
        return match ($status) {
            RepairOrder::STATUS_READY => 'Готов',
            RepairOrder::STATUS_DELIVERED => 'Выдан',
            default => 'В работе',
        };
    }
};
?>

<div class="min-h-screen">
    <header class="sticky top-14 z-10 border-b border-slate-200 bg-white/95 backdrop-blur lg:top-0">
        <div class="mx-auto flex max-w-6xl items-center justify-between gap-2 px-3 py-3 sm:gap-4 sm:px-6 sm:py-4">
            <div class="flex min-w-0 items-center gap-2 sm:gap-4">
                <a href="{{ route('dashboard') }}" wire:navigate class="shrink-0 text-sm font-medium text-blue-600">← Назад</a>
                <div>
                    <h1 class="text-base font-bold sm:text-xl">{{ $vehicle->license_plate }}</h1>
                    <p class="truncate text-xs text-slate-500 sm:text-sm">{{ $vehicle->make }} {{ $vehicle->model }}</p>
                </div>
            </div>
            <a href="{{ route('repairs.create', $vehicle) }}" wire:navigate class="btn-primary shrink-0 px-3 py-2.5 text-sm sm:px-5 sm:py-3 sm:text-base">
                <span class="sm:hidden">+ Ремонт</span>
                <span class="hidden sm:inline">+ Новый ремонт</span>
            </a>
        </div>
    </header>

    <main class="mx-auto max-w-6xl px-3 py-4 sm:px-6 sm:py-8">
        @if (session('success'))
            <div class="mb-6 rounded-xl bg-emerald-50 px-4 py-3 text-emerald-800">{{ session('success') }}</div>
        @endif

        <section class="grid gap-6 lg:grid-cols-3">
            <article class="rounded-2xl bg-white p-4 shadow-sm sm:p-6 lg:col-span-2">
                <h2 class="text-lg font-bold">Автомобиль</h2>
                <dl class="mt-5 grid gap-5 sm:grid-cols-2">
                    <div><dt class="text-sm font-medium text-slate-500">Марка и модель</dt><dd class="mt-1 text-lg font-semibold">{{ $vehicle->make }} {{ $vehicle->model }}</dd></div>
                    <div><dt class="text-sm font-medium text-slate-500">Год</dt><dd class="mt-1 text-lg font-semibold">{{ $vehicle->year ?? '—' }}</dd></div>
                    <div><dt class="text-sm font-medium text-slate-500">Коробка передач</dt><dd class="mt-1 text-lg font-semibold">{{ $vehicle->transmissionLabel() }}</dd></div>
                    <div><dt class="text-sm font-medium text-slate-500">VIN</dt><dd class="mt-1 break-all font-mono text-lg font-semibold">{{ $vehicle->vin ?? '—' }}</dd></div>
                    <div><dt class="text-sm font-medium text-slate-500">Текущий пробег</dt><dd class="mt-1 text-lg font-semibold">{{ $vehicle->mileage ? number_format($vehicle->mileage, 0, ',', ' ').' км' : '—' }}</dd></div>
                    <div><dt class="text-sm font-medium text-slate-500">Техосмотр до</dt><dd class="mt-1 text-lg font-semibold">{{ $vehicle->inspection_until?->format('d.m.Y') ?? '—' }}</dd></div>
                </dl>
                @if ($vehicle->notes)
                    <div class="mt-5 border-t border-slate-100 pt-5 text-sm text-slate-600">{{ $vehicle->notes }}</div>
                @endif
            </article>

            <article class="rounded-2xl bg-white p-4 shadow-sm sm:p-6">
                <h2 class="text-lg font-bold">Владелец</h2>
                <p class="mt-5 text-lg font-semibold">{{ $vehicle->client->name }}</p>
                <a href="tel:{{ $vehicle->client->phone }}" class="mt-2 block text-lg font-medium text-blue-600">{{ $vehicle->client->phone }}</a>
                @if ($vehicle->client->email)
                    <a href="mailto:{{ $vehicle->client->email }}" class="mt-1 block text-sm text-blue-600">{{ $vehicle->client->email }}</a>
                @endif
                @if ($vehicle->client->notes)
                    <p class="mt-4 border-t border-slate-100 pt-4 text-sm text-slate-500">{{ $vehicle->client->notes }}</p>
                @endif
            </article>
        </section>

        <section class="mt-8">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="text-xl font-bold">История обслуживания</h2>
                <span class="text-sm text-slate-500">Записей: {{ $vehicle->repairOrders->count() }}</span>
            </div>

            @forelse ($vehicle->repairOrders as $repair)
                <article class="mb-4 rounded-2xl bg-white p-4 shadow-sm sm:p-6">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <div class="flex items-center gap-3">
                                <h3 class="text-lg font-bold">{{ $repair->received_at->format('d.m.Y') }}</h3>
                                <span class="rounded-full bg-blue-50 px-3 py-1 text-sm font-semibold text-blue-700">{{ $this->statusLabel($repair->status) }}</span>
                            </div>
                            <p class="mt-1 text-base text-slate-500">{{ $repair->mileage ? number_format($repair->mileage, 0, ',', ' ').' км' : 'Пробег не указан' }}</p>
                        </div>
                        <p class="text-xl font-bold">{{ number_format((float) $repair->total, 2, ',', ' ') }} €</p>
                    </div>

                    <div class="mt-5 grid gap-5 md:grid-cols-2">
                        <div>
                            <p class="text-sm font-semibold uppercase tracking-wide text-slate-500">Обращение</p>
                            <p class="mt-1 whitespace-pre-line text-base leading-6">{{ $repair->complaint }}</p>
                        </div>
                        @if ($repair->diagnosis)
                            <div>
                                <p class="text-sm font-semibold uppercase tracking-wide text-slate-500">Диагностика</p>
                                <p class="mt-1 whitespace-pre-line text-base leading-6">{{ $repair->diagnosis }}</p>
                            </div>
                        @endif
                    </div>

                    @if ($repair->works->isNotEmpty() || $repair->parts->isNotEmpty())
                        <div class="mt-5 grid gap-5 border-t border-slate-100 pt-5 md:grid-cols-2">
                            <div>
                                <h4 class="text-base font-bold">Выполненные работы</h4>
                                <ul class="mt-2 space-y-2 text-base leading-6 text-slate-600">
                                    @forelse ($repair->works as $work)
                                        <li class="flex justify-between gap-3"><span>{{ $work->description }}</span><span>{{ number_format((float) $work->total, 2, ',', ' ') }} €</span></li>
                                    @empty
                                        <li>—</li>
                                    @endforelse
                                </ul>
                            </div>
                            <div>
                                <h4 class="text-base font-bold">Детали и материалы</h4>
                                <ul class="mt-2 space-y-2 text-base leading-6 text-slate-600">
                                    @forelse ($repair->parts as $part)
                                        <li class="flex justify-between gap-3"><span>{{ $part->name }}</span><span>{{ number_format((float) $part->total, 2, ',', ' ') }} €</span></li>
                                    @empty
                                        <li>—</li>
                                    @endforelse
                                </ul>
                            </div>
                        </div>
                    @endif

                    @if ($repair->recommendations)
                        <div class="mt-5 rounded-xl bg-amber-50 p-4 text-base leading-6 text-amber-900">
                            <strong>Рекомендации:</strong> {{ $repair->recommendations }}
                        </div>
                    @endif
                </article>
            @empty
                <div class="rounded-2xl bg-white px-5 py-16 text-center text-slate-500">
                    История пока пуста. Добавьте первое обращение.
                </div>
            @endforelse
        </section>
    </main>
</div>