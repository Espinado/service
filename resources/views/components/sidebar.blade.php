@php
    $navigation = [
        ['label' => 'Автомобили', 'route' => 'dashboard', 'active' => 'dashboard'],
        ['label' => 'Добавить автомобиль', 'route' => 'vehicles.create', 'active' => 'vehicles.create'],
    ];
@endphp

<aside class="fixed inset-y-0 left-0 z-40 hidden w-64 flex-col border-r border-slate-200 bg-white lg:flex">
    <div class="flex h-20 items-center gap-3 border-b border-slate-200 px-5">
        <img src="/icons/icon-192-wrench-v2.png" alt="" class="h-11 w-11 rounded-xl">
        <div>
            <div class="font-bold text-slate-900">Автосервис</div>
            <div class="text-xs text-slate-500">Карточки автомобилей</div>
        </div>
    </div>

    <nav class="flex flex-1 flex-col gap-2 p-4" aria-label="Основное меню">
        @foreach ($navigation as $item)
            <a href="{{ route($item['route']) }}" wire:navigate
                @class([
                    'rounded-xl px-4 py-3 text-sm font-semibold transition',
                    'bg-blue-600 text-white shadow-sm' => request()->routeIs($item['active']),
                    'text-slate-700 hover:bg-slate-100' => ! request()->routeIs($item['active']),
                ])>
                {{ $item['label'] }}
            </a>
        @endforeach

        <button type="button" disabled
            class="mt-2 flex cursor-not-allowed items-center justify-between rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-left text-sm font-semibold text-slate-400"
            title="Интеграция появится позже">
            <span>carVertical</span>
            <span class="rounded-full bg-slate-200 px-2 py-0.5 text-[10px] font-bold uppercase">Скоро</span>
        </button>
    </nav>
</aside>

<details class="group fixed inset-x-0 top-0 z-50 border-b border-slate-200 bg-white shadow-sm lg:hidden">
    <summary class="flex h-14 cursor-pointer list-none items-center justify-between px-3 [&::-webkit-details-marker]:hidden">
        <span class="flex items-center gap-2 font-bold text-slate-900">
            <img src="/icons/icon-192-wrench-v2.png" alt="" class="h-9 w-9 rounded-lg">
            Автосервис
        </span>
        <span class="rounded-lg border border-slate-200 px-3 py-2 text-sm font-semibold text-slate-700 group-open:hidden">
            Меню
        </span>
        <span class="hidden rounded-lg border border-slate-200 px-3 py-2 text-sm font-semibold text-slate-700 group-open:inline">
            Закрыть
        </span>
    </summary>

    <nav class="flex flex-col gap-2 border-t border-slate-200 bg-white p-3" aria-label="Мобильное меню">
        @foreach ($navigation as $item)
            <a href="{{ route($item['route']) }}" wire:navigate
                @class([
                    'rounded-xl px-4 py-3 text-sm font-semibold',
                    'bg-blue-600 text-white' => request()->routeIs($item['active']),
                    'bg-slate-50 text-slate-700' => ! request()->routeIs($item['active']),
                ])>
                {{ $item['label'] }}
            </a>
        @endforeach

        <button type="button" disabled
            class="flex cursor-not-allowed items-center justify-between rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-left text-sm font-semibold text-slate-400">
            <span>carVertical</span>
            <span class="rounded-full bg-slate-200 px-2 py-0.5 text-[10px] font-bold uppercase">Скоро</span>
        </button>
    </nav>
</details>
