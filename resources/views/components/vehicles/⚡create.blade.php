<?php

use App\Models\Client;
use App\Models\Vehicle;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public bool $newClient = true;
    public ?int $clientId = null;
    public string $clientSearch = '';
    public string $clientName = '';
    public string $clientPhone = '';
    public string $clientEmail = '';
    public string $clientNotes = '';
    public string $licensePlate = '';
    public string $vin = '';
    public string $make = '';
    public string $model = '';
    public string $year = '';
    public string $transmission = '';
    public string $mileage = '';
    public string $inspectionUntil = '';
    public string $notes = '';

    #[Computed]
    public function clients()
    {
        $search = trim($this->clientSearch);

        return Client::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->limit(10)
            ->get(['id', 'name', 'phone', 'email']);
    }

    public function updatedClientSearch(): void
    {
        $this->clientId = null;
    }

    public function updatedNewClient(): void
    {
        $this->reset('clientId', 'clientSearch');
    }

    public function selectClient(int $clientId): void
    {
        $client = Client::query()->findOrFail($clientId);

        $this->clientSearch = "{$client->name} — {$client->phone}";
        $this->clientId = $client->id;
    }

    public function save(): void
    {
        $validated = $this->validate([
            'newClient' => ['boolean'],
            'clientId' => [Rule::requiredIf(! $this->newClient), 'nullable', 'exists:clients,id'],
            'clientName' => [Rule::requiredIf($this->newClient), 'nullable', 'string', 'max:255'],
            'clientPhone' => [Rule::requiredIf($this->newClient), 'nullable', 'string', 'max:30'],
            'clientEmail' => ['nullable', 'email', 'max:255'],
            'clientNotes' => ['nullable', 'string'],
            'licensePlate' => ['required', 'string', 'max:20', Rule::unique('vehicles', 'license_plate')],
            'vin' => ['nullable', 'string', 'size:17', Rule::unique('vehicles', 'vin')],
            'make' => ['required', 'string', 'max:255'],
            'model' => ['required', 'string', 'max:255'],
            'year' => ['nullable', 'integer', 'min:1886', 'max:'.(date('Y') + 1)],
            'transmission' => ['nullable', Rule::in(array_keys(Vehicle::TRANSMISSIONS))],
            'mileage' => ['nullable', 'integer', 'min:0'],
            'inspectionUntil' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
        ]);

        $vehicle = DB::transaction(function () use ($validated) {
            $client = $this->newClient
                ? Client::query()->create([
                    'name' => $validated['clientName'],
                    'phone' => $validated['clientPhone'],
                    'email' => $validated['clientEmail'] ?: null,
                    'notes' => $validated['clientNotes'] ?: null,
                ])
                : Client::query()->findOrFail($validated['clientId']);

            return $client->vehicles()->create([
                'license_plate' => Str::upper(trim($validated['licensePlate'])),
                'vin' => $validated['vin'] ? Str::upper(trim($validated['vin'])) : null,
                'make' => trim($validated['make']),
                'model' => trim($validated['model']),
                'year' => $validated['year'] ?: null,
                'transmission' => $validated['transmission'] ?: null,
                'mileage' => $validated['mileage'] ?: null,
                'inspection_until' => $validated['inspectionUntil'] ?: null,
                'notes' => $validated['notes'] ?: null,
            ]);
        });

        session()->flash('success', 'Карточка автомобиля создана.');
        $this->redirectRoute('vehicles.show', ['vehicle' => $vehicle], navigate: true);
    }
};
?>

<div class="min-h-screen">
    <header class="sticky top-14 z-10 border-b border-slate-200 bg-white/95 backdrop-blur lg:top-0">
        <div class="mx-auto flex max-w-5xl items-center gap-3 px-3 py-3 sm:gap-4 sm:px-6 sm:py-4">
            <a href="{{ route('dashboard') }}" wire:navigate class="shrink-0 text-sm font-medium text-blue-600">← Назад</a>
            <h1 class="text-base font-bold sm:text-xl">Новая карточка автомобиля</h1>
        </div>
    </header>

    <main class="mx-auto max-w-5xl px-3 py-4 sm:px-6 sm:py-8">
        <form wire:submit="save" class="space-y-4 sm:space-y-6">
            <section class="rounded-2xl bg-white p-4 shadow-sm sm:p-6">
                <h2 class="text-lg font-bold">Владелец</h2>
                <div class="mt-4 flex flex-wrap gap-4">
                    <label class="flex items-center gap-2">
                        <input wire:model.live="newClient" type="radio" value="1"> Новый клиент
                    </label>
                    <label class="flex items-center gap-2">
                        <input wire:model.live="newClient" type="radio" value="0"> Выбрать существующего
                    </label>
                </div>

                @if ($newClient)
                    <div class="mt-5 grid gap-5 sm:grid-cols-2">
                        <label class="block">
                            <span class="field-label">Имя владельца *</span>
                            <input wire:model="clientName" class="field-input">
                            @error('clientName') <span class="field-error">{{ $message }}</span> @enderror
                        </label>
                        <label class="block">
                            <span class="field-label">Телефон *</span>
                            <input wire:model="clientPhone" type="tel" class="field-input">
                            @error('clientPhone') <span class="field-error">{{ $message }}</span> @enderror
                        </label>
                        <label class="block">
                            <span class="field-label">Email</span>
                            <input wire:model="clientEmail" type="email" class="field-input">
                            @error('clientEmail') <span class="field-error">{{ $message }}</span> @enderror
                        </label>
                        <label class="block sm:col-span-2">
                            <span class="field-label">Примечание о клиенте</span>
                            <textarea wire:model="clientNotes" rows="2" class="field-input"></textarea>
                        </label>
                    </div>
                @else
                    <div class="relative mt-5">
                        <span class="field-label">Клиент *</span>
                        <input
                            wire:model.live.debounce.250ms="clientSearch"
                            type="search"
                            autocomplete="off"
                            class="field-input"
                            placeholder="Введите имя, телефон или email"
                        >

                        @if (! $clientId)
                            <div class="absolute z-20 mt-1 max-h-64 w-full overflow-y-auto rounded-xl border border-slate-200 bg-white shadow-xl">
                                @forelse ($this->clients as $client)
                                    <button
                                        wire:click="selectClient({{ $client->id }})"
                                        wire:key="client-option-{{ $client->id }}"
                                        type="button"
                                        class="block w-full border-b border-slate-100 px-4 py-3 text-left last:border-0 hover:bg-blue-50"
                                    >
                                        <span class="block font-medium text-slate-900">{{ $client->name }}</span>
                                        <span class="block text-sm text-slate-500">{{ $client->phone }}{{ $client->email ? ' · '.$client->email : '' }}</span>
                                    </button>
                                @empty
                                    <p class="px-4 py-4 text-sm text-slate-500">Клиент не найден</p>
                                @endforelse
                            </div>
                        @else
                            <p class="mt-2 text-sm font-medium text-emerald-700">Клиент выбран</p>
                        @endif

                        @error('clientId') <span class="field-error">{{ $message }}</span> @enderror
                    </div>
                @endif
            </section>

            <section class="rounded-2xl bg-white p-4 shadow-sm sm:p-6">
                <h2 class="text-lg font-bold">Автомобиль</h2>
                <div class="mt-5 grid gap-5 sm:grid-cols-2">
                    <label class="block">
                        <span class="field-label">Государственный номер *</span>
                        <input wire:model="licensePlate" class="field-input uppercase" placeholder="AB-1234">
                        @error('licensePlate') <span class="field-error">{{ $message }}</span> @enderror
                    </label>
                    <label class="block">
                        <span class="field-label">VIN</span>
                        <input wire:model="vin" maxlength="17" class="field-input uppercase">
                        @error('vin') <span class="field-error">{{ $message }}</span> @enderror
                    </label>
                    <label class="block">
                        <span class="field-label">Марка *</span>
                        <input wire:model="make" class="field-input" placeholder="Toyota">
                        @error('make') <span class="field-error">{{ $message }}</span> @enderror
                    </label>
                    <label class="block">
                        <span class="field-label">Модель *</span>
                        <input wire:model="model" class="field-input" placeholder="Avensis">
                        @error('model') <span class="field-error">{{ $message }}</span> @enderror
                    </label>
                    <label class="block">
                        <span class="field-label">Год выпуска</span>
                        <input wire:model="year" type="number" min="1886" max="{{ date('Y') + 1 }}" class="field-input">
                        @error('year') <span class="field-error">{{ $message }}</span> @enderror
                    </label>
                    <label class="block">
                        <span class="field-label">Коробка передач</span>
                        <select wire:model="transmission" class="field-input">
                            <option value="">Не указана</option>
                            @foreach (Vehicle::TRANSMISSIONS as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('transmission') <span class="field-error">{{ $message }}</span> @enderror
                    </label>
                    <label class="block">
                        <span class="field-label">Пробег, км</span>
                        <input wire:model="mileage" type="number" min="0" class="field-input">
                        @error('mileage') <span class="field-error">{{ $message }}</span> @enderror
                    </label>
                    <label class="block">
                        <span class="field-label">Техосмотр до</span>
                        <input wire:model="inspectionUntil" type="date" class="field-input">
                        @error('inspectionUntil') <span class="field-error">{{ $message }}</span> @enderror
                    </label>
                    <label class="block sm:col-span-2">
                        <span class="field-label">Примечание об автомобиле</span>
                        <textarea wire:model="notes" rows="3" class="field-input"></textarea>
                    </label>
                </div>
            </section>

            <div class="grid grid-cols-2 gap-3 sm:flex sm:justify-end">
                <a href="{{ route('dashboard') }}" wire:navigate class="btn-secondary w-full sm:w-auto">Отмена</a>
                <button type="submit" class="btn-primary w-full sm:w-auto">
                    <span wire:loading.remove>Создать карточку</span>
                    <span wire:loading>Сохранение…</span>
                </button>
            </div>
        </form>
    </main>
</div>