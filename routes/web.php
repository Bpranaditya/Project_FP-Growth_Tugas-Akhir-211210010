<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\FPGrowthController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\UserManagementController;
use App\Http\Controllers\DashboardController;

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
// middleware(['admin'])->
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::get('/register', [AuthController::class, 'showRegisterForm'])->name('register');
Route::post('/register', [AuthController::class, 'register']);

// Redirect root to login
Route::get('/', function () {
    return redirect('/login');
});

// Routes yang memerlukan authentication (protected routes)
// Route::middleware(['auth'])->group(function () {
    
    // Logout route
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    
    // Dashboard routes
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/stats', [DashboardController::class, 'getStats'])->name('dashboard.stats');
    Route::get('/dashboard/additional-data', [DashboardController::class, 'getAdditionalData'])->name('dashboard.additional');
    Route::get('/dashboard/available-years', [DashboardController::class, 'getAvailableYears'])->name('dashboard.available-years');
    Route::get('/dashboard/chart-data', [DashboardController::class, 'getChartData'])->name('dashboard.chart-data');
    // Transaction routes
    Route::get('/transactions', [TransactionController::class, 'index'])->name('transactions.index');
    Route::post('/transactions', [TransactionController::class, 'store'])->name('transactions.store');
    Route::get('/transactions/{id}/edit', [TransactionController::class, 'edit'])->name('transactions.edit');
    Route::put('/transactions/{id}', [TransactionController::class, 'update'])->name('transactions.update');
    Route::post('/transactions/{id}/delete', [TransactionController::class, 'destroy'])->name('transactions.destroy');
    Route::post('/transactions/import', [TransactionController::class, 'import'])->name('transactions.import');
    
    // Categories routes
    Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
    Route::get('/categories/list', [CategoryController::class, 'getCategoriesList'])->name('categories.list');
    Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
    Route::put('/categories/{id}', [CategoryController::class, 'update'])->name('categories.update');
    Route::post('/categories/{id}/delete', [CategoryController::class, 'destroy'])->name('categories.delete');

    // Items routes
    Route::get('/items', [ItemController::class, 'index'])->name('items.index');
    Route::get('/items/list', [ItemController::class, 'getItemsList'])->name('items.list');
    Route::post('/items', [ItemController::class, 'store'])->name('items.store');
    Route::put('/items/{id}', [ItemController::class, 'update'])->name('items.update');
    Route::post('/items/{id}/delete', [ItemController::class, 'destroy'])->name('items.delete');
    Route::get('/items/data', [ItemController::class, 'getItems'])->name('items.data');
    
    // Events routes
    Route::get('/events', [EventController::class, 'index'])->name('events.index');
    Route::get('/events/list', [EventController::class, 'getEventsList'])->name('events.list');
    Route::post('/events', [EventController::class, 'store'])->name('events.store');
    Route::put('/events/{id}', [EventController::class, 'update'])->name('events.update');
    // Route::delete('/events/{id}', [EventController::class, 'destroy'])->name('events.destroy');
    Route::post('/events/{id}/delete', [EventController::class, 'destroy'])->name('events.delete');
    
    // FP-Growth routes (memerlukan login)
    Route::prefix('fpgrowth')->group(function () {
        // Route untuk halaman utama FP-Growth
        Route::get('/', [FPGrowthController::class, 'showView'])->name('fpgrowth.index');   
        Route::post('/analyze', [FPGrowthController::class, 'index'])->name('fpgrowth.analyze');
        Route::post('/analyze-by-category', [FPGrowthController::class, 'analyzeByCategory'])->name('fpgrowth.analyze.category');
        Route::post('/analyze-by-item', [FPGrowthController::class, 'analyzeByItem'])->name('fpgrowth.analyze.item');
        Route::get('/recommendations', [FPGrowthController::class, 'getRecommendations'])->name('fpgrowth.recommendations');
        Route::get('/frequent-items', [FPGrowthController::class, 'getFrequentItemsStats'])->name('fpgrowth.frequent');
        // Route untuk mendapatkan data dropdown
        Route::get('/categories', [FPGrowthController::class, 'getCategories'])->name('fpgrowth.categories');
        Route::get('/events', [FPGrowthController::class, 'getEvents'])->name('fpgrowth.events');
        Route::get('/items', [FPGrowthController::class, 'getItems'])->name('fpgrowth.items');
        Route::post('/preview-data', [FPGrowthController::class, 'previewData'])->name('fpgrowth.preview');
        Route::post('/exportpdf', [FPGrowthController::class, 'exportPDF'])->name('fpgrowth.exportpdf');
    });
    
    // Admin routes (memerlukan login + admin role)
    Route::middleware(['admin'])->prefix('admins')->group(function () {
        Route::get('/usermanagement', [UserManagementController::class, 'index'])->name('users.index');
        Route::put('/{id}/role', [UserManagementController::class, 'updateRole'])->name('users.updateRole');
        Route::post('/{id}/delete', [UserManagementController::class, 'destroy'])->name('users.destroy');
    });
    
// });
// Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
// Route::post('/login', [AuthController::class, 'login']);
// Route::get('/register', [AuthController::class, 'showRegisterForm'])->name('register');
// Route::post('/register', [AuthController::class, 'register']);
// Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// // Redirect root to login
// Route::get('/', function () {
//     return redirect('/login');
// });
// Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
// Route::get('/dashboard/stats', [DashboardController::class, 'getStats'])->name('dashboard.stats');
// Route::get('/dashboard/additional-data', [DashboardController::class, 'getAdditionalData'])->name('dashboard.additional');
// Route::get('/transactions', [TransactionController::class, 'index'])->name('transactions.index');
// Route::post('/transactions', [TransactionController::class, 'store'])->name('transactions.store');
// Route::get('/transactions/{id}/edit', [TransactionController::class, 'edit'])->name('transactions.edit');
// Route::put('/transactions/{id}', [TransactionController::class, 'update'])->name('transactions.update');
// Route::delete('/transactions/{id}', [TransactionController::class, 'destroy'])->name('transactions.destroy');
// Route::post('/transactions/import', [TransactionController::class, 'import'])->name('transactions.import');
// Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
// Route::get('/categories/list', [CategoryController::class, 'getCategoriesList'])->name('categories.list');
// Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
// Route::put('/categories/{id}', [CategoryController::class, 'update'])->name('categories.update');
// Route::delete('/categories/{id}', [CategoryController::class, 'destroy'])->name('categories.destroy');
// Route::get('/items', [ItemController::class, 'index'])->name('items.index');
// Route::get('/items/list', [ItemController::class, 'getItemsList'])->name('items.list');
// Route::post('/items', [ItemController::class, 'store'])->name('items.store');
// Route::put('/items/{id}', [ItemController::class, 'update'])->name('items.update');
// Route::delete('/items/{id}', [ItemController::class, 'destroy'])->name('items.destroy');
// Route::get('/items/data', [ItemController::class, 'getItems'])->name('items.data');
// Route::get('/events', [EventController::class, 'index'])->name('events.index');
// Route::get('/events/list', [EventController::class, 'getEventsList'])->name('events.list');
// Route::post('/events', [EventController::class, 'store'])->name('events.store');
// Route::put('/events/{id}', [EventController::class, 'update'])->name('events.update');
// Route::delete('/events/{id}', [EventController::class, 'destroy'])->name('events.destroy');
// Route::middleware(['admin'])->prefix('admins')->group(function () {
//     Route::get('/usermanagement', [UserManagementController::class, 'index'])->name('users.index');
//     Route::put('/{id}/role', [UserManagementController::class, 'updateRole'])->name('users.updateRole');
//     Route::delete('/{id}', [UserManagementController::class, 'destroy'])->name('users.destroy');
// });
// Route::prefix('fpgrowth')->group(function () {
//     // Route untuk halaman utama FP-Growth
//     Route::get('/', [FPGrowthController::class, 'showView'])->name('fpgrowth.index');   
//     // Route untuk API endpoints (sudah ada di controller)
//     Route::post('/analyze', [FPGrowthController::class, 'index'])->name('fpgrowth.analyze');
//     Route::post('/analyze-by-category', [FPGrowthController::class, 'analyzeByCategory'])->name('fpgrowth.analyze.category');
//     Route::post('/analyze-by-item', [FPGrowthController::class, 'analyzeByItem'])->name('fpgrowth.analyze.item');
//     Route::get('/recommendations', [FPGrowthController::class, 'getRecommendations'])->name('fpgrowth.recommendations');
//     Route::get('/frequent-items', [FPGrowthController::class, 'getFrequentItemsStats'])->name('fpgrowth.frequent');
//     // Route untuk mendapatkan data dropdown
//     Route::get('/categories', [FPGrowthController::class, 'getCategories'])->name('fpgrowth.categories');
//     Route::get('/events', [FPGrowthController::class, 'getEvents'])->name('fpgrowth.events');
//     Route::get('/items', [FPGrowthController::class, 'getItems'])->name('fpgrowth.items');
//     Route::post('/preview-data', [FPGrowthController::class, 'previewData'])->name('fpgrowth.preview');
//     Route::post('/exportpdf', [FPGrowthController::class, 'exportPDF'])->name('fpgrowth.exportpdf');
// });    
