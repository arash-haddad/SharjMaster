<?php

use App\Http\Controllers\Admin\HomeController;
use App\Http\Controllers\Admin\AccountDetailController;
use App\Http\Controllers\Admin\AccountSummaryController;
use App\Http\Controllers\Admin\ExpenseController;
use App\Http\Controllers\Admin\ChartController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\PayBillController;
use App\Http\Controllers\Admin\BuildingController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/
/* function reqq($str, $n) {
    //dump($str);
    if ($n >= 0) {
        return reqq(substr($str, 0, $n), $n - 1) . md5(substr($str, $n), 0);
    } else {
        return $str;
    }
}
$num = 3215*9;
//c81e728d9d4c2f636f067f89cc14862cc9f0f895fb98ab9159f51fd0297e236d45c48cce2e2d7fbdea1afc51c7c6ad26eccbc87e4b5ce2fe28308fd9f2a7baf3e4da3b7fbbce2345d7772b0674a318d5
dd(reqq($num, strlen($num) - 1)); */

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::post('/', [HomeController::class, 'index'])->name('login');

Route::get('/demo', [HomeController::class, 'demo'])->name('demo');

### auth
Route::name('auth.')->prefix('auth')->group(function () {
    Route::post('/send-otp', [AuthController::class, 'sendOtp'])->name('otp');
    Route::post('/verify', [AuthController::class, 'verify'])->name('verify');
    Route::post('/select-building', [AuthController::class, 'selectBuilding'])->name('select-building');
    Route::any('/logout', [AuthController::class, 'logout'])->name('logout');
});

### admin
Route::name('admin.')->prefix('admin')->middleware(['auth'])->group(function () {
    Route::get('/', [HomeController::class, 'dashboard'])->name('home');
    
    Route::any('/user/get-config', [UserController::class, 'getConfig'])->name('user.get-config');

    Route::get('/account-details', [AccountDetailController::class, 'index'])->name('account-details.index'); // daily report
    //Route::get('/account-details/{id}', [AccountDetailController::class, 'show'])->name('account-details.show'); // daily report

    Route::get('/account-summaries', [AccountSummaryController::class, 'index'])->name('account-summaries.index'); // bill report
    //Route::get('/account-summaries/{id}', [AccountSummaryController::class, 'show'])->name('account-summaries.show'); // bill detail
    Route::get('/account-summaries/expand', [AccountSummaryController::class, 'expand'])->name('account-summaries.expand'); // bill detail

    Route::get('/expense', [ExpenseController::class, 'index'])->name('expenses.index'); // expense report
    Route::get('/expense/expand', [ExpenseController::class, 'expand'])->name('expenses.expand'); // bill detail
    
    Route::get('/chart', [ChartController::class, 'index'])->name('charts.index'); // charts
    
    Route::get('/notification', [NotificationController::class, 'index'])->name('notifications.index'); // notifications
    
    Route::get('/pay-bill', [PayBillController::class, 'index'])->name('pay-bills.index'); // pay-bills

    // USER
    Route::name('user.')->prefix('user')->group(function () {
        Route::post('set-token', [UserController::class, 'setToken'])->name('set-token');
    });
    // Building
    Route::name('building.')->prefix('building')->group(function () {
        Route::get('/{id}', [BuildingController::class, 'index'])->name('select-building'); // select building
    });
});

Route::group(['prefix' => 'admin'], function () {
    Voyager::routes();
});
