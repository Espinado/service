<?php

use App\Models\RepairOrder;
use App\Models\Vehicle;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Component;

new class extends Component
{
    public Vehicle $vehicle;
    public string $receivedAt = '';
    public string $mileage = '';
    public string $complaint = '';
    public string $diagnosis = '';
    public string $recommendations = '';
    public string $nextServiceDate = '';
    public string $nextServiceMileage = '';
    public string $status = RepairOrder::STATUS_IN_PROGRESS;
    public string $notes = '';
    public array $works = [];
    public array $parts = [];

    public function mount(Vehicle $vehicle): void
    {
        $this->vehicle = $vehicle;
        $this->receivedAt = now()->toDateString();
        $this->mileage = (string) ($vehicle->mileage ?? '');
        $this->addWork();
        $this->addPart();
    }

    public function addWork(): void
    {
        $this->works[] = ['description' => '', 'quantity' => 1, 'unit_price' => ''];
    }

    public function removeWork(int $index): void
    {
        unset($this->works[$index]);
        $this->works = array_values($this->works);
    }

    public function addPart(): void
    {
        $this->parts[] = ['name' => '', 'part_number' => '', 'quantity' => 1, 'unit_price' => '', 'customer_supplied' => false];
    }

    public function removePart(int $index): void
    {
        unset($this->parts[$index]);
        $this->parts = array_values($this->parts);
    }

    public function save(): void
    {
        $validated = $this->validate([
            'receivedAt' => ['required', 'date'],
            'mileage' => ['nullable', 'integer', 'min:0'],
            'complaint' => ['required', 'string'],
            'diagnosis' => ['nullable', 'string'],
            'recommendations' => ['nullable', 'string'],
            'nextServiceDate' => ['nullable', 'date', 'after_or_equal:receivedAt'],
            'nextServiceMileage' => ['nullable', 'integer', 'min:0'],
            'status' => ['required', Rule::in([
                RepairOrder::STATUS_IN_PROGRESS,
                RepairOrder::STATUS_READY,
                RepairOrder::STATUS_DELIVERED,
            ])],
            'notes' => ['nullable', 'string'],
            'works.*.description' => ['nullable', 'string', 'max:255'],
            'works.*.quantity' => ['required', 'numeric', 'min:0.01'],
            'works.*.unit_price' => ['nullable', 'numeric', 'min:0'],
            'parts.*.name' => ['nullable', 'string', 'max:255'],
            'parts.*.part_number' => ['nullable', 'string', 'max:255'],
            'parts.*.quantity' => ['required', 'numeric', 'min:0.01'],
            'parts.*.unit_price' => ['nullable', 'numeric', 'min:0'],
            'parts.*.customer_supplied' => ['boolean'],
        ]);

        $works = collect($validated['works'] ?? [])
            ->filter(fn ($work) => filled($work['description']))
            ->map(fn ($work) => $work + ['total' => (float) $work['quantity'] * (float) ($work['unit_price'] ?: 0)]);

        $parts = collect($validated['parts'] ?? [])
            ->filter(fn ($part) => filled($part['name']))
            ->map(fn ($part) => $part + ['total' => (float) $part['quantity'] * (float) ($part['unit_price'] ?: 0)]);

        DB::transaction(function () use ($validated, $works, $parts) {
            $repair = $this->vehicle->repairOrders()->create([
                'received_at' => $validated['receivedAt'],
                'mileage' => $validated['mileage'] ?: null,
                'complaint' => $validated['complaint'],
                'diagnosis' => $validated['diagnosis'] ?: null,
                'recommendations' => $validated['recommendations'] ?: null,
                'next_service_date' => $validated['nextServiceDate'] ?: null,
                'next_service_mileage' => $validated['nextServiceMileage'] ?: null,
                'status' => $validated['status'],
                'labor_total' => $works->sum('total'),
                'parts_total' => $parts->sum('total'),
                'total' => $works->sum('total') + $parts->sum('total'),
                'completed_at' => $validated['status'] === RepairOrder::STATUS_IN_PROGRESS ? null : now(),
                'notes' => $validated['notes'] ?: null,
            ]);

            $repair->works()->createMany($works->all());
            $repair->parts()->createMany($parts->all());

            if ($validated['mileage']) {
                $this->vehicle->update(['mileage' => $validated['mileage']]);
            }
        });

        session()->flash('success', 'Ремонт добавлен в историю.');
        $this->redirectRoute('vehicles.show', ['vehicle' => $this->vehicle], navigate: true);
    }
};
?>

<div class="min-h-screen">
    <header class="sticky top-14 z-10 border-b border-slate-200 bg-white/95 backdrop-blur lg:top-0">
        <div class="mx-auto flex max-w-5xl items-center gap-3 px-3 py-3 sm:gap-4 sm:px-6 sm:py-4">
            <a href="{{ route('vehicles.show', $vehicle) }}" wire:navigate class="shrink-0 text-sm font-medium text-blue-600">← Назад</a>
            <div>
                <h1 class="text-base font-bold sm:text-xl">Новый ремонт</h1>
                <p class="text-sm text-slate-500">{{ $vehicle->license_plate }} · {{ $vehicle->make }} {{ $vehicle->model }}</p>
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-5xl px-3 py-4 sm:px-6 sm:py-8">
        <form wire:submit="save" class="space-y-4 sm:space-y-6">
            <section class="rounded-2xl bg-white p-4 shadow-sm sm:p-6">
                <h2 class="text-lg font-bold">Приём автомобиля</h2>
                <div class="mt-5 grid gap-5 sm:grid-cols-3">
                    <label class="block">
                        <span class="field-label">Дата *</span>
                        <input wire:model="receivedAt" type="date" class="field-input">
                        @error('receivedAt') <span class="field-error">{{ $message }}</span> @enderror
                    </label>
                    <label class="block">
                        <span class="field-label">Пробег, км</span>
                        <input wire:model="mileage" type="number" min="0" class="field-input">
                        @error('mileage') <span class="field-error">{{ $message }}</span> @enderror
                    </label>
                    <label class="block">
                        <span class="field-label">Статус *</span>
                        <select wire:model="status" class="field-input">
                            <option value="in_progress">В работе</option>
                            <option value="ready">Готов</option>
                            <option value="delivered">Выдан</option>
                        </select>
                    </label>
                    <label class="block sm:col-span-3">
                        <span class="field-label">Жалоба или пожелание клиента *</span>
                        <textarea wire:model="complaint" rows="3" class="field-input"></textarea>
                        @error('complaint') <span class="field-error">{{ $message }}</span> @enderror
                    </label>
                    <label class="block sm:col-span-3">
                        <span class="field-label">Результат диагностики</span>
                        <textarea wire:model="diagnosis" rows="3" class="field-input"></textarea>
                    </label>
                </div>
            </section>

            <section class="rounded-2xl bg-white p-4 shadow-sm sm:p-6">
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-bold">Выполненные работы</h2>
                    <button wire:click="addWork" type="button" class="text-sm font-semibold text-blue-600">+ Добавить</button>
                </div>
                <div class="mt-4 space-y-3">
                    @foreach ($works as $index => $work)
                        <div wire:key="work-{{ $index }}" class="grid gap-3 rounded-xl bg-slate-50 p-4 sm:grid-cols-12">
                            <input wire:model="works.{{ $index }}.description" placeholder="Название работы" class="field-input sm:col-span-7">
                            <input wire:model="works.{{ $index }}.quantity" type="number" min="0.01" step="0.01" placeholder="Кол-во" class="field-input sm:col-span-2">
                            <input wire:model="works.{{ $index }}.unit_price" type="number" min="0" step="0.01" placeholder="Цена €" class="field-input sm:col-span-2">
                            <button wire:click="removeWork({{ $index }})" type="button"
                                class="min-h-11 rounded-lg text-red-600 hover:bg-red-50 sm:col-span-1" aria-label="Удалить работу">×</button>
                        </div>
                    @endforeach
                </div>
            </section>

            <section class="rounded-2xl bg-white p-4 shadow-sm sm:p-6">
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-bold">Детали и материалы</h2>
                    <button wire:click="addPart" type="button" class="text-sm font-semibold text-blue-600">+ Добавить</button>
                </div>
                <div class="mt-4 space-y-3">
                    @foreach ($parts as $index => $part)
                        <div wire:key="part-{{ $index }}" class="grid gap-3 rounded-xl bg-slate-50 p-4 sm:grid-cols-12">
                            <input wire:model="parts.{{ $index }}.name" placeholder="Название детали" class="field-input sm:col-span-5">
                            <input wire:model="parts.{{ $index }}.part_number" placeholder="Артикул" class="field-input sm:col-span-2">
                            <input wire:model="parts.{{ $index }}.quantity" type="number" min="0.01" step="0.01" placeholder="Кол-во" class="field-input sm:col-span-2">
                            <input wire:model="parts.{{ $index }}.unit_price" type="number" min="0" step="0.01" placeholder="Цена €" class="field-input sm:col-span-2">
                            <button wire:click="removePart({{ $index }})" type="button"
                                class="min-h-11 rounded-lg text-red-600 hover:bg-red-50 sm:col-span-1" aria-label="Удалить деталь">×</button>
                            <label class="flex items-center gap-2 text-sm text-slate-600 sm:col-span-12">
                                <input wire:model="parts.{{ $index }}.customer_supplied" type="checkbox"> Деталь предоставлена клиентом
                            </label>
                        </div>
                    @endforeach
                </div>
            </section>

            <section class="rounded-2xl bg-white p-4 shadow-sm sm:p-6">
                <h2 class="text-lg font-bold">Рекомендации</h2>
                <div class="mt-5 grid gap-5 sm:grid-cols-2">
                    <label class="block sm:col-span-2">
                        <span class="field-label">Что рекомендуется сделать</span>
                        <textarea wire:model="recommendations" rows="3" class="field-input"></textarea>
                    </label>
                    <label class="block">
                        <span class="field-label">Следующее обслуживание</span>
                        <input wire:model="nextServiceDate" type="date" class="field-input">
                    </label>
                    <label class="block">
                        <span class="field-label">Следующее обслуживание при пробеге</span>
                        <input wire:model="nextServiceMileage" type="number" min="0" class="field-input">
                    </label>
                    <label class="block sm:col-span-2">
                        <span class="field-label">Внутреннее примечание</span>
                        <textarea wire:model="notes" rows="2" class="field-input"></textarea>
                    </label>
                </div>
            </section>

            <div class="grid grid-cols-2 gap-3 sm:flex sm:justify-end">
                <a href="{{ route('vehicles.show', $vehicle) }}" wire:navigate class="btn-secondary w-full sm:w-auto">Отмена</a>
                <button type="submit" class="btn-primary w-full sm:w-auto">
                    <span wire:loading.remove>Сохранить ремонт</span>
                    <span wire:loading>Сохранение…</span>
                </button>
            </div>
        </form>
    </main>
</div>