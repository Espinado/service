<?php

use Illuminate\Support\Facades\Auth;
use Livewire\Component;

new class extends Component
{
    public string $email = '';

    public string $password = '';

    public bool $remember = false;

    public function login(): void
    {
        $credentials = $this->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $this->remember)) {
            $this->addError('email', 'Неверный email или пароль.');

            return;
        }

        request()->session()->regenerate();

        $this->redirectRoute('dashboard', navigate: true);
    }
};
?>

<div class="flex min-h-screen items-center justify-center bg-slate-100 px-4">
    <form wire:submit="login" class="w-full max-w-md rounded-2xl bg-white p-8 shadow-xl shadow-slate-200/60">
        <div class="mb-8">
            <p class="text-sm font-semibold uppercase tracking-widest text-blue-600">Автосервис</p>
            <h1 class="mt-2 text-3xl font-bold text-slate-900">Вход в систему</h1>
            <p class="mt-2 text-sm text-slate-500">Электронные карточки автомобилей клиентов</p>
        </div>

        <div class="space-y-5">
            <label class="block">
                <span class="mb-1.5 block text-sm font-medium text-slate-700">Email</span>
                <input wire:model="email" type="email" autocomplete="username"
                    class="w-full rounded-xl border border-slate-300 px-4 py-3 outline-none transition focus:border-blue-500 focus:ring-4 focus:ring-blue-100">
                @error('email') <span class="mt-1 block text-sm text-red-600">{{ $message }}</span> @enderror
            </label>

            <label class="block">
                <span class="mb-1.5 block text-sm font-medium text-slate-700">Пароль</span>
                <input wire:model="password" type="password" autocomplete="current-password"
                    class="w-full rounded-xl border border-slate-300 px-4 py-3 outline-none transition focus:border-blue-500 focus:ring-4 focus:ring-blue-100">
                @error('password') <span class="mt-1 block text-sm text-red-600">{{ $message }}</span> @enderror
            </label>

            <label class="flex items-center gap-2 text-sm text-slate-600">
                <input wire:model="remember" type="checkbox" class="rounded border-slate-300 text-blue-600">
                Запомнить меня
            </label>
        </div>

        <button type="submit"
            class="mt-7 w-full rounded-xl bg-blue-600 px-4 py-3 font-semibold text-white transition hover:bg-blue-700 disabled:opacity-60">
            <span wire:loading.remove>Войти</span>
            <span wire:loading>Проверка…</span>
        </button>
    </form>
</div>