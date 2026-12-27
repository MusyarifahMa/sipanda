<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

require __DIR__.'/ui-preview.php';
require __DIR__.'/auth.php';

require __DIR__.'/management.php';

require __DIR__.'/documents.php';
