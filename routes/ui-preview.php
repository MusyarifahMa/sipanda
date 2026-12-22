
<?php

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Route;

if (app()->environment('local')) {

    /*
    |--------------------------------------------------------------------------
    | UI Components Preview
    |--------------------------------------------------------------------------
    */

    Route::get('/ui-preview', function () {
        abort_unless(app()->environment('local'), 404);

        $rows = collect([
            [
                'name' => 'Contoh dokumen A',
                'category' => 'Operasional',
                'label' => 'Contoh sukses',
                'tone' => 'success',
            ],
            [
                'name' => 'Contoh dokumen B',
                'category' => 'Administrasi',
                'label' => 'Contoh peringatan',
                'tone' => 'warning',
            ],
            [
                'name' => 'Contoh dokumen C',
                'category' => 'Keuangan',
                'label' => 'Contoh informasi',
                'tone' => 'info',
            ],
            [
                'name' => 'Contoh dokumen D',
                'category' => 'Operasional',
                'label' => 'Contoh kesalahan',
                'tone' => 'danger',
            ],
        ]);

        $perPage = 3;
        $page = max(1, LengthAwarePaginator::resolveCurrentPage());

        $paginator = new LengthAwarePaginator(
            $rows->forPage($page, $perPage)->values(),
            $rows->count(),
            $perPage,
            $page,
            ['path' => url('/ui-preview')]
        );

        return view('ui-preview', compact('paginator'));
    })->name('ui-preview');

    /*
    |--------------------------------------------------------------------------
    | Guest Layout Preview
    |--------------------------------------------------------------------------
    */

    Route::get('/ui-preview/guest', function () {
        abort_unless(app()->environment('local'), 404);

        return view('guest-preview');
    })->name('ui-preview.guest');

    Route::get('/ui-preview/app', function () {
    abort_unless(app()->environment('local'), 404);

    return view('app-preview');
    })->name('ui-preview.app');

}
