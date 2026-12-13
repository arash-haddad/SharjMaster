<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\v1\Manager;

### API / cake routes
Route::group(['prefix' => 'v1/manager', 'middleware' => ['auth_manager']], function () {
    app()->setLocale('fa');
    ### Dashboard
    Route::group(['prefix' => 'dashboard'], function () {
        // ### full data
        Route::get('/', [Manager\DashboardController::class, 'index']);
        Route::get('/is-ready', [Manager\DashboardController::class, 'is_ready']);
        Route::post('/set-ready', [Manager\DashboardController::class, 'set_ready']);
        Route::post('/auto-init', [Manager\DashboardController::class, 'auto_init']);
    });

    ### Common
    Route::group(['prefix' => 'common'], function () {
        // ### time
        Route::get('/time', [Manager\CommonController::class, 'time']);
        // ### full data
        Route::get('/cycle-detail', [Manager\CommonController::class, 'cycle_detail']);
        Route::get('/cycle_detail', [Manager\CommonController::class, 'cycle_detail']);
        // ### formula
        Route::get('/formula', [Manager\FormulaController::class, 'get']); // DEPRICATED
        // ### split-type
        Route::get('/split-type', [Manager\CommonController::class, 'split_type']);
        // ### debt-category
        Route::get('/debt-category', [Manager\CommonController::class, 'debt_category']);
        // ### receipt-type
        Route::get('/receipt-type', [Manager\CommonController::class, 'receipt_type']);
        // ### bill
        Route::get('/bill', [Manager\CommonController::class, 'bill']);
        // ### floor
        Route::get('/floor', [Manager\CommonController::class, 'floor']);
        ### vide-log
        Route::get('video-log', [Manager\CommonController::class, 'videoLog'])->name('common.video-log');
    });

    ### Building
    Route::group(['prefix' => 'building'], function () {
        // ### get
        Route::get('/', [Manager\BuildingController::class, 'index']);
        // ### store
        Route::put('/store', [Manager\BuildingController::class, 'store']);
        // ### send_otp
        Route::post('/send-otp', [Manager\BuildingController::class, 'send_otp']);
        // ### change_manager
        Route::post('/change-manager', [Manager\BuildingController::class, 'change_manager']);
    });

    ### Credit
    Route::group(['prefix' => 'credit'], function () {
        // ### index
        Route::get('/', [Manager\CreditController::class, 'index']);
        // ### checkout
        Route::post('/checkout', [Manager\CreditController::class, 'checkout']);
        // ### refund
        Route::post('/refund', [Manager\CreditController::class, 'refund']);
    });

    ### Debt
    Route::group(['prefix' => 'debt'], function () {
        Route::get('/formula/status', [Manager\FormulaController::class, 'status']); // DEPRICATED
        // ### list
        Route::get('/formula', [Manager\DebtController::class, 'index_formula']);
        // ### list
        Route::get('/etc', [Manager\DebtController::class, 'index_etc']);
        // ### list
        Route::get('/bill', [Manager\DebtController::class, 'index_bill']);
        // ### detail
        Route::get('/detail', [Manager\DebtController::class, 'detail']);
        // ### refresh
        Route::post('/refresh', [Manager\DebtController::class, 'refresh']);
        // ### store-formula
        Route::post('/store-formula', [Manager\DebtController::class, 'store_formula']);
        // ### store-etc
        Route::post('/store-etc', [Manager\DebtController::class, 'store_etc']);
        // ### store-bill
        Route::post('/store-bill', [Manager\DebtController::class, 'store_bill']);
        // ### update
        Route::put('/update', [Manager\DebtController::class, 'update']);
        // ### delete
        Route::delete('/delete', [Manager\DebtController::class, 'delete']);
        // ### bulk delete
        Route::delete('/bulk-delete', [Manager\DebtController::class, 'bulk_delete']);
    });

    ### DebtCategory
    Route::group(['prefix' => 'debt-category'], function () {
        // ### index
        Route::get('/', [Manager\DebtCategoryController::class, 'index']);
        // ### checkout
        Route::post('/checkout', [Manager\DebtCategoryController::class, 'checkout']);
        // ### refund
        Route::post('/refund', [Manager\DebtCategoryController::class, 'refund']);
        // ### store
        Route::post('/store', [Manager\DebtCategoryController::class, 'store']);
        ### delete
        Route::delete('/delete', [Manager\DebtCategoryController::class, 'delete']);
    });

    ### Expense
    Route::group(['prefix' => 'expense'], function () {
        // ### list
        Route::get('/', [Manager\ExpenseController::class, 'index']);
        // ### expense-name
        Route::get('/expense-name', [Manager\ExpenseController::class, 'expense_name']);
        // ### store
        Route::post('/store', [Manager\ExpenseController::class, 'store']);
        // ### update
        Route::put('/update', [Manager\ExpenseController::class, 'store']);
        // ### delete
        Route::delete('/delete', [Manager\ExpenseController::class, 'delete']);
        // ### expense-category-store
        Route::post('/expense-category-store', [Manager\ExpenseController::class, 'expense_category_store']);
        // ### expense-category-delete
        Route::delete('/expense-category-delete', [Manager\ExpenseController::class, 'expense_category_delete']);
    });

    ### Income
    Route::group(['prefix' => 'income'], function () {
        // ### list
        Route::get('/', [Manager\IncomeController::class, 'index']);
        // ### store
        Route::post('/store', [Manager\IncomeController::class, 'store']);
        // ### delete
        Route::delete('/delete', [Manager\IncomeController::class, 'delete']);
    });

    ### Online Income
    Route::group(['prefix' => 'online-income'], function () {
        // ### list
        Route::get('/', [Manager\OnlineIncomeController::class, 'index']);
        // ### detail
        Route::get('/detail', [Manager\OnlineIncomeController::class, 'detail']);
        // ### verify
        Route::post('/verify', [Manager\OnlineIncomeController::class, 'verify']);
    });

    ### Unit
    Route::group(['prefix' => 'unit'], function () {
        // ### list
        Route::get('/', [Manager\UnitController::class, 'index']);
        // ### history
        Route::get('/history', [Manager\UnitController::class, 'history']);
        // ### store
        Route::post('/store', [Manager\UnitController::class, 'store']);
        // ### store-time
        Route::post('/store-time', [Manager\UnitController::class, 'store_time']);
    });

    ### User
    Route::group(['prefix' => 'user'], function () {
        // ### list
        Route::get('/', [Manager\UserController::class, 'index']);
        // ### init
        Route::post('/init', [Manager\UserController::class, 'init']);
        // ### update
        Route::put('/update', [Manager\UserController::class, 'update']);
        // ### detail
        Route::get('/detail', [Manager\UserController::class, 'detail']);
        // ### unit
        Route::get('/unit', [Manager\UserUnitController::class, 'index']); // DEPRECATED
    });

    ### UserUnit
    Route::group(['prefix' => 'user-unit'], function () {
        // ### list
        Route::get('/', [Manager\UserUnitController::class, 'index']);
        // ### store
        Route::post('/store', [Manager\UserUnitController::class, 'store']);
        // ### delete
        Route::delete('/delete', [Manager\UserUnitController::class, 'delete']);
        // ### store-time
        Route::post('/store-time', [Manager\UserUnitController::class, 'store_time']);
    });

    ### UserDebt
    Route::group(['prefix' => 'user-debt'], function () {
        // ### list
        Route::get('/', [Manager\UserDebtController::class, 'index']);
        // ### detail
        Route::get('/detail', [Manager\UserDebtController::class, 'detail']);
        // ### account-detail
        Route::get('/account-detail', [Manager\UserDebtController::class, 'account_detail']);
        // ### user-unit-debt
        Route::get('/user-unit-debt', [Manager\UserDebtController::class, 'user_unit_debt']);
        // ### firstDocumentCount
        Route::get('/first-document-count', [Manager\UserDebtController::class, 'first_document_count']);
    });

    ### Formula
    Route::group(['prefix' => 'formula'], function () {
        // ### status
        Route::get('/status', [Manager\FormulaController::class, 'status']);
        // ### get
        Route::get('/get', [Manager\FormulaController::class, 'get']);
        // ### store
        Route::post('/store', [Manager\FormulaController::class, 'store']);
    });

    ### Report
    Route::group(['prefix' => 'report'], function () {
        // ### bill
        Route::any('/bill', [Manager\ReportController::class, 'bill']);
        // ### managerial
        Route::any('/managerial', [Manager\ReportController::class, 'managerial']);
    });

});