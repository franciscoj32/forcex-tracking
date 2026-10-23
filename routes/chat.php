<?php

use App\Http\Controllers\Presence\TeamChatController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Modulo opcional "En linea y chat"
|--------------------------------------------------------------------------
| Se carga dentro del grupo "auth" con el middleware module:chat: si el modulo
| esta apagado en Configuracion, estas rutas responden 404.
*/

Route::get('/equipo/estado', [TeamChatController::class, 'status'])->name('chat.estado');
Route::get('/chat', [TeamChatController::class, 'index'])->name('chat.index');
Route::get('/chat/{user}', [TeamChatController::class, 'show'])->whereNumber('user')->name('chat.show');
Route::post('/chat/{user}', [TeamChatController::class, 'store'])->whereNumber('user')->middleware('throttle:30,1')->name('chat.store');
