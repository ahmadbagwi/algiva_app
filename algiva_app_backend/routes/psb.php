<?php

use App\Http\Controllers\Psb\CheckoutController;
use App\Http\Controllers\Psb\EntryController;
use App\Http\Controllers\Psb\SetupController;
use App\Http\Middleware\ActiveSession;
use App\Psb\Invoice;
use App\Psb\Payment;
use App\Psb\Period;
use App\Psb\Version;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;

Route::prefix('v1/psb')->group(function () {
    Route::get('catalog', [SetupController::class, 'catalog']);
    Route::get('filters', fn () => ['periods' => Period::all(['id', 'name']), 'versions' => Version::all(['id', 'name', 'number'])])->middleware(['auth:sanctum', ActiveSession::class, 'can:psb.review']);
    Route::post('quote', [CheckoutController::class, 'quote'])->middleware('throttle:120,1');
    Route::post('email/{action}', [CheckoutController::class, 'requestLink'])->whereIn('action', ['register', 'repeat', 'resend'])->middleware('throttle:account');
    Route::post('confirm', [CheckoutController::class, 'confirm'])->middleware('throttle:30,1');
    Route::post('payment/{action}', [CheckoutController::class, 'payment'])->whereIn('action', ['bill', 'snap', 'status'])->middleware('throttle:30,1');
    Route::post('webhook', function (Request $request, Payment $payment) {
        $payment->webhook($request->all());

        Log::info('psb.webhook.processed', ['order_id' => $request->input('order_id')]);

        return response()->json(['status' => 'ok']);
    });
    Route::middleware(['auth:sanctum', ActiveSession::class])->group(function () {
        Route::post('additional', [CheckoutController::class, 'additional'])->middleware('throttle:10,1');
        Route::middleware('can:psb.configure')->group(function () {
            Route::get('setup', [SetupController::class, 'index']);
            Route::post('setup/{kind}', [SetupController::class, 'write']);
            Route::match(['PUT', 'DELETE'], 'setup/{kind}/{id}', [SetupController::class, 'write'])->whereUuid('id');
        });
        Route::get('{scope}/{list}', [EntryController::class, 'index'])->whereIn('scope', ['admin', 'mine'])->whereIn('list', ['entries', 'invoices']);
        Route::post('reconcile/{invoice}', function (Invoice $invoice, Payment $payment) {
            $payment->check($invoice);

            return response()->noContent();
        })->whereUuid('invoice')->middleware(['can:psb.review', 'throttle:30,1']);
        Route::put('entries/{id}', [EntryController::class, 'save'])->whereUuid('id');
        Route::post('review/{id}', [EntryController::class, 'review'])->whereUuid('id');
        Route::post('entries/{id}/files', [EntryController::class, 'upload'])->whereUuid('id');
        Route::delete('entries/{id}/files/{file}', [EntryController::class, 'remove'])->whereUuid(['id', 'file']);
        Route::get('documents/{document}', [EntryController::class, 'download'])->whereUuid('document');
    });
});
