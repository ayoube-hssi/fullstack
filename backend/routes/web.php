<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Required by Fortify password reset notification URL generation (SPA handles the actual form).
Route::get('/reset-password/{token}', function (string $token) {
    $frontend = rtrim((string) config('app.frontend_url', env('FRONTEND_URL', 'http://localhost:5173')), '/');
    $email = request()->query('email');

    $url = $frontend.'/reinitialiser-mot-de-passe?token='.urlencode($token);
    if (is_string($email) && $email !== '') {
        $url .= '&email='.urlencode($email);
    }

    return redirect()->away($url);
})->name('password.reset');
