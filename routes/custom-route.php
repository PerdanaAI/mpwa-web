<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;
use Mcamara\LaravelLocalization\Facades\LaravelLocalization;

Route::group(['prefix' => LaravelLocalization::setLocale()], function () {
    Route::middleware('throttle:12,1')->group(function () {
        Route::get('storage-link', fn () => Artisan::call('storage:link'))->name('storage-link');
        Route::get('/schedule-run', fn () => Artisan::call('schedule:run'))->name('schedule-run');
        Route::get('/blast-start', fn () => Artisan::call('start:blast'))->name('blast-start');
        Route::get('/subscription-check', fn () => Artisan::call('subscription:check'))->name('subscription-check');
        Route::get('/schedule-cron', fn () => Artisan::call('schedule:cron'))->name('schedule-cron');
        Route::get('/migrate', fn () => Artisan::call('migrate', ['--force' => true]))->name('migrate');
        Route::get('/view-clear', fn () => Artisan::call('view:clear'))->name('view-clear');
        Route::get('/clear-cache', fn () => Artisan::call('optimize:clear'))->name('cache.clear');
    });

    Route::middleware(['auth', '2fa', 'admin'])->group(function () {
        Route::get('/translatable-export/{lang}', function (string $lang) {
            abort_unless(preg_match('/^[A-Za-z]{2,3}([_-][A-Za-z0-9]{2,8})?$/', $lang) === 1, 404);

            return Artisan::call('translatable:export', ['lang' => $lang]);
        })->name('translatable-export');

        Route::get('/fix-numbers', function (Request $request) {
            Artisan::call('chat:fix-user-ids', $request->boolean('dry', false) ? ['--dry-run' => true] : []);

            return $request->boolean('log', false)
                ? response(Artisan::output(), 200)->header('Content-Type', 'text/plain')
                : response('', 200);
        });
    });
});
