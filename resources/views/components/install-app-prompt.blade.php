<aside id="install-app-prompt" wire:ignore
    class="fixed inset-x-3 bottom-3 z-50 hidden rounded-2xl border border-blue-100 bg-white p-4 shadow-2xl shadow-slate-900/20 sm:left-auto sm:right-5 sm:max-w-md"
    style="bottom: max(0.75rem, env(safe-area-inset-bottom));"
    aria-live="polite">
    <div class="flex items-start gap-3">
        <img src="/icons/icon-192.png" alt="" class="h-12 w-12 shrink-0 rounded-xl">
        <div class="min-w-0 flex-1">
            <h2 class="font-bold text-slate-900">Установить приложение</h2>
            <p id="install-app-description" class="mt-1 text-sm leading-5 text-slate-600">
                Добавьте автосервис на рабочий стол для быстрого запуска.
            </p>
            <div class="mt-3 flex flex-wrap gap-2">
                <button id="install-app-button" type="button"
                    class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                    Установить
                </button>
                <button id="dismiss-install-app" type="button"
                    class="rounded-lg px-3 py-2 text-sm font-medium text-slate-500 hover:bg-slate-100">
                    Позже
                </button>
            </div>
        </div>
        <button id="close-install-app" type="button" class="-mr-1 -mt-1 p-2 text-xl leading-none text-slate-400"
            aria-label="Закрыть предложение установки">×</button>
    </div>
</aside>
