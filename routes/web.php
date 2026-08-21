<?php

use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::livewire('/login', 'auth.login')
    ->middleware('guest')
    ->name('login');

Route::livewire('/dashboard', 'dashboard')
    ->middleware('auth')
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::livewire('/vehicles/create', 'vehicles.create')->name('vehicles.create');
    Route::livewire('/vehicles/{vehicle}', 'vehicles.show')->name('vehicles.show');
    Route::livewire('/vehicles/{vehicle}/repairs/create', 'repairs.create')->name('repairs.create');
});
