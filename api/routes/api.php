<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\cake;
use App\Http\Controllers\API\v1;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/
include(__DIR__ . '/api-lite.php');

Route::any('/health', function () {
    return response()->json([
        'status' => 'ok',
        'date' => date('Y-m-d H:i:s'),
        'message' => ''
    ]);
})->name('health');


Route::middleware('auth:api')->get('/user', function (Request $request) {
    return $request->user();
});

### API / cake routes
Route::group(['prefix' => 'cake', 'middleware' => 'auth:api'], function () {
    ### Migration
    Route::group(['prefix' => 'migration'], function () {
        ### store
        Route::post('store', [cake\MigrationController::class, 'store'])->name('cake.migration.store');
    });
    ### Version
    Route::group(['prefix' => 'version'], function () {
        ### lastVersion
        Route::post('last-version', [cake\VersionController::class, 'lastVersion'])->name('cake.version.lastVersion');
        // ### upload
        // Route::post('upload', [cake\VersionController::class, 'upload']);
    });
});

### API / v1 routes [NO AUTH]
Route::group(['prefix' => 'v1'], function () {
    ### auth
    Route::name('auth.')->prefix('auth')->group(function () {
        Route::post('/send-otp', [v1\AuthController::class, 'sendOtp'])->name('auth.sendOtp');
        Route::post('/register', [v1\AuthController::class, 'register'])->name('auth.register');
        Route::post('/login', [v1\AuthController::class, 'login'])->name('auth.login');
        Route::post('/verify', [v1\AuthController::class, 'verify'])->name('auth.verify');
        Route::any('/status', [v1\AuthController::class, 'status'])->name('auth.status');
        Route::any('/logout', [v1\AuthController::class, 'logout'])->name('auth.logout');
        Route::any('/demo', [v1\AuthController::class, 'demo'])->name('auth.demo');
        Route::get('/building-list', [v1\AuthController::class, 'buildingList'])->name('auth.buildingList');
        Route::post('/select-building', [v1\AuthController::class, 'selectBuilding'])->name('auth.selectBuilding');
    });

    ### common
    Route::group(['prefix' => 'common'], function () {
        ### unique-id
        Route::any('unique-id', [v1\CommonController::class, 'uniqueId'])->name('common.uniqueId');
        ### init
        Route::post('init', [v1\CommonController::class, 'init'])->name('common.init');
    });

    ### building
    Route::group(['prefix' => 'building'], function () {
        ### register
        Route::post('register', [v1\BuildingController::class, 'register'])->name('building.register');
        ### prepare
        Route::post('prepare', [v1\BuildingController::class, 'prepare'])->name('building.prepare');

        Route::group(['middleware' => 'auth:api'], function () {
            ### lite-register-store
            Route::post('lite-register-store', [v1\BuildingController::class, 'liteRegisterStore'])->name('building.lite-register-store');
            ### lite-structure-get
            Route::get('lite-structure-get', [v1\BuildingController::class, 'liteStructureGet'])->name('building.lite-structure-get');
            ### lite-incomplete-building-get
            Route::get('lite-incomplete-building-get', [v1\BuildingController::class, 'liteIncompleteBuildingGet'])->name('building.lite-incomplete-building-get');
            ### lite-structure-store
            Route::post('lite-structure-store', [v1\BuildingController::class, 'liteStructureStore'])->name('building.lite-structure-store');
        });
    });

    ### document
    Route::group(['prefix' => 'document', 'middleware' => 'auth:api'], function () {
        ### lite-first-document-get
        Route::get('lite-first-document-get', [v1\DocumentController::class, 'liteFirstDocumentGet'])->name('building.lite-first-document-get');
        ### lite-first-document-store
        Route::post('lite-first-document-store', [v1\DocumentController::class, 'liteFirstDocumentStore'])->name('building.lite-first-document-store');
        ### lite-first-document-apply
        Route::post('lite-first-document-apply', [v1\DocumentController::class, 'liteFirstDocumentApply'])->name('building.lite-first-document-apply');
    });

    ### user
    Route::group(['prefix' => 'user'], function () {
        ### register
        Route::post('register', [v1\UserController::class, 'register'])->name('user.register');

        Route::group(['middleware' => 'auth:api'], function () {
            ### lite-register-get
            Route::get('lite-register-get', [v1\UserController::class, 'liteRegisterGet'])->name('user.lite-register-get');
            ### lite-register-store
            Route::post('lite-register-store', [v1\UserController::class, 'liteRegisterStore'])->name('user.lite-register-store');
        });
    });

    ### data-broker
    Route::group(['prefix' => 'data-broker'], function () {
        Route::post('account', [v1\DataBrokerController::class, 'account'])->name('data-brocker.account');
        Route::post('credit',  [v1\DataBrokerController::class, 'credit'])->name('data-brocker.credit');
        Route::post('config',  [v1\DataBrokerController::class, 'config'])->name('data-brocker.config');
        Route::post('expense', [v1\DataBrokerController::class, 'expense'])->name('data-brocker.expense');
        Route::post('user',    [v1\DataBrokerController::class, 'user'])->name('data-brocker.user');
        Route::post('delete',  [v1\DataBrokerController::class, 'delete'])->name('data-brocker.delete');
    });

    ### online-income
    Route::group(['prefix' => 'online-income'], function () {
        ### list
        Route::get('/', [v1\OnlineIncomeController::class, 'index'])->name('onlineIncome.index');
        ### confirm
        Route::post('/confirm', [v1\OnlineIncomeController::class, 'confirm'])->name('onlineIncome.confirm');
        ### settle
        Route::post('/settle', [v1\OnlineIncomeController::class, 'settle'])->name('onlineIncome.settle');
        ### store
        Route::post('/store', [v1\OnlineIncomeController::class, 'store'])->name('onlineIncome.store');
    });
});

### API / v1 routes [AUTH REQUIRED]
Route::group(['prefix' => 'v1', 'middleware' => ['auth:api']], function () {

    ### user
    Route::group(['prefix' => 'user'], function () {
        ### set-token
        Route::post('firebase-token', [v1\UserController::class, 'firebaseToken'])->name('user.firebase-token');
        ### profile
        Route::get('profile', [v1\UserController::class, 'profile'])->name('user.profile');
        ### dashboard
        Route::get('dashboard', [v1\UserController::class, 'dashboard'])->name('user.dashboard');
        ### update-profile
        Route::put('update-profile', [v1\UserController::class, 'updateProfile'])->name('user.update-profile');
        ### update-photo
        Route::put('update-photo', [v1\UserController::class, 'updatePhoto'])->name('user.update-photo');
    });

    ### account detail
    Route::group(['prefix' => 'account-detail'], function () {
        ### index
        Route::get('/', [v1\AccountDetailController::class, 'index'])->name('account-detail.index');
    });
    ### account summary
    Route::group(['prefix' => 'account-summary'], function () {
        ### index
        Route::get('/', [v1\AccountSummaryController::class, 'index'])->name('account-summary.index');
        ### detail
        Route::get('/detail', [v1\AccountSummaryController::class, 'detail'])->name('account-summary.detail');
    });
    ### expense
    Route::group(['prefix' => 'expense'], function () {
        ### index
        Route::get('/', [v1\ExpenseController::class, 'index'])->name('expense.index');
        ### detail
        Route::get('/detail', [v1\ExpenseController::class, 'detail'])->name('expense.detail');
    });
    ### message
    Route::group(['prefix' => 'message'], function () {
        ### index
        Route::get('/', [v1\MessageController::class, 'index'])->name('message.index');
        ### create
        Route::post('/create', [v1\MessageController::class, 'create'])->name('message.create');
        ### update
        Route::put('/update', [v1\MessageController::class, 'update'])->name('message.update');
        ### delete
        Route::delete('/delete', [v1\MessageController::class, 'delete'])->name('message.delete');
    });

});
