<?php

use App\Http\Controllers\AdminOrderDetailController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AuthorController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CoverController;
use App\Http\Controllers\GenreController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\OrderDetailController;
use App\Http\Controllers\OrderStatusController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductVariantController;
use App\Http\Controllers\PublisherController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\StatisticsController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VnPayController;
use App\Http\Controllers\VoucherController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// ==========================================
// 1. Authentication (Public)
// ==========================================
Route::post('/register', [AuthController::class, 'register']);
Route::get('/login', [AuthController::class, 'login_'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::post('/forgot-password', [AuthController::class, 'sendResetLink']);

// ==========================================
// 2. Authenticated User Routes (Sanctum)
// ==========================================
Route::middleware(['auth:sanctum'])->group(function () {
    // Auth & Profile
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/profile', [AuthController::class, 'profile']);
    Route::put('/update-profile', [AuthController::class, 'updateProfile']);
    Route::put('/change-password', [AuthController::class, 'changePassword']);
    Route::get('/me', function (Request $request) {
        return response()->json(['user' => $request->user()]);
    });
    Route::put('/me', [UserController::class, 'updateMe']);

    // Reviews by user
    Route::post('/reviews', [ReviewController::class, 'store']);
    Route::delete('/products/{productCode}/reviews/{id}', [ReviewController::class, 'destroyReviewProduct']);

    // User Order History & Details
    Route::get('/order_detail', [OrderDetailController::class, 'index']);
    Route::get('/order_detail/{code_order}', [OrderDetailController::class, 'show']);
    Route::post('/orders/cancel/{order_code}', [CartController::class, 'cancelOrder']);
});

// ==========================================
// 3. Super Admin Only Routes
// ==========================================
Route::middleware(['auth:sanctum', 'role:s.admin|sadmin'])->group(function () {
    Route::prefix('users')->group(function () {
        Route::get('/', [UserController::class, 'index']);
        Route::get('/{id}', [UserController::class, 'show']);
        Route::post('/', [UserController::class, 'store']);
        Route::put('/edit/{id}', [UserController::class, 'update']);
        Route::put('/{id}', [UserController::class, 'destroy']);
    });
});

// ==========================================
// 4. Admin & Super Admin Routes
// ==========================================
Route::middleware(['auth:sanctum', 'role:s.admin|sadmin|admin'])->group(function () {
    // Categories Management
    Route::prefix('categories')->group(function () {
        Route::post('/', [CategoryController::class, 'store']);
        Route::put('/edit/{id}', [CategoryController::class, 'update']);
        Route::put('/{id}', [CategoryController::class, 'destroy']);
    });

    // Authors Management
    Route::prefix('authors')->group(function () {
        Route::post('/', [AuthorController::class, 'store']);
        Route::put('/edit/{id}', [AuthorController::class, 'update']);
        Route::put('/{id}', [AuthorController::class, 'destroy']);
    });

    // Covers Management
    Route::prefix('covers')->group(function () {
        Route::post('/', [CoverController::class, 'store']);
        Route::put('/edit/{id}', [CoverController::class, 'update']);
        Route::put('/{id}', [CoverController::class, 'destroy']);
    });

    // Languages Management
    Route::prefix('languages')->group(function () {
        Route::post('/', [LanguageController::class, 'store']);
        Route::put('/edit/{id}', [LanguageController::class, 'update']);
        Route::put('/{id}', [LanguageController::class, 'destroy']);
    });

    // Publishers Management
    Route::prefix('publishers')->group(function () {
        Route::post('/', [PublisherController::class, 'store']);
        Route::put('/edit/{id}', [PublisherController::class, 'update']);
        Route::put('/{id}', [PublisherController::class, 'destroy']);
    });

    // Genres Management
    Route::prefix('genres')->group(function () {
        Route::post('/', [GenreController::class, 'store']);
        Route::put('/edit/{id}', [GenreController::class, 'update']);
        Route::put('/{id}', [GenreController::class, 'destroy']);
    });

    // Products Management
    Route::prefix('products')->group(function () {
        Route::post('/', [ProductController::class, 'store']);
        Route::put('/edit/{id}', [ProductController::class, 'update']);
        Route::put('/update-status/{id}', [ProductController::class, 'updateProductStatus']);
        Route::put('/{id}', [ProductController::class, 'destroy']);
    });

    // Product Variants Management
    Route::prefix('product_variants')->group(function () {
        Route::post('/', [ProductVariantController::class, 'store']);
        Route::put('/edit/{id}/cover/{coverId}', [ProductVariantController::class, 'update']);
        Route::put('/update-status/{code}/id/{id}', [ProductVariantController::class, 'updateProductVariantStatus']);
        Route::put('/{id}', [ProductVariantController::class, 'destroy']);
    });

    // Orders Management (Admin)
    Route::prefix('orders')->group(function () {
        Route::get('/', [OrderController::class, 'index']);
        Route::get('/order-detail/{code_order}', [AdminOrderDetailController::class, 'show']);
        Route::put('/edit/{id}', [OrderController::class, 'update']);
    });

    // Vouchers Management
    Route::prefix('vouchers')->group(function () {
        Route::post('/', [VoucherController::class, 'store']);
        Route::put('/edit/{id}', [VoucherController::class, 'update']);
        Route::put('/{id}', [VoucherController::class, 'destroy']);
    });

    // Reviews Management
    Route::prefix('reviews')->group(function () {
        Route::get('/', [ReviewController::class, 'index']);
        Route::put('/edit/{id}', [ReviewController::class, 'update']);
        Route::delete('/{id}', [ReviewController::class, 'destroy']);
        Route::put('/{id}', [ReviewController::class, 'hidden']);
    });

    // Statistics Management
    Route::prefix('statistics')->group(function () {
        Route::get('/total-books', [StatisticsController::class, 'getTotalBooks']);
        Route::get('/sold-books', [StatisticsController::class, 'getSoldBooks']);
        Route::get('/in-stock', [StatisticsController::class, 'getInStock']);
        Route::get('/total-revenue', [StatisticsController::class, 'getTotalRevenue']);
        Route::get('/revenue-by-period', [StatisticsController::class, 'getRevenueByPeriod']);
        Route::get('/best-sellers', [StatisticsController::class, 'getBestSellers']);
        Route::get('/customers', [StatisticsController::class, 'getCustomerCount']);
        Route::get('/total-reviews', [StatisticsController::class, 'getTotalReviews']);
        Route::get('/orders-by-status', [StatisticsController::class, 'getOrdersByStatus']);
    });
});

// ==========================================
// 5. Public Catalog & Information Routes
// ==========================================
// Categories
Route::get('/categories', [CategoryController::class, 'index']);
Route::get('/categories/{id}', [CategoryController::class, 'show']);

// Authors
Route::get('/authors', [AuthorController::class, 'index']);
Route::get('/authors/{id}', [AuthorController::class, 'show']);

// Covers
Route::get('/covers', [CoverController::class, 'index']);
Route::get('/covers/{id}', [CoverController::class, 'show']);

// Languages
Route::get('/languages', [LanguageController::class, 'index']);
Route::get('/languages/{id}', [LanguageController::class, 'show']);

// Publishers
Route::get('/publishers', [PublisherController::class, 'index']);
Route::get('/publishers/{id}', [PublisherController::class, 'show']);

// Genres
Route::get('/genres', [GenreController::class, 'index']);
Route::get('/genres/{id}', [GenreController::class, 'show']);

// Products & Variants
Route::get('/products', [ProductController::class, 'index']);
Route::get('/products/search', [ProductController::class, 'search']);
Route::get('/products/filter', [ProductController::class, 'product_filtering']);
Route::get('/products_status', [ProductController::class, 'getAllProductByStatus']);
Route::get('/products-bestsellers', [ProductController::class, 'bestSellers']);
Route::get('/products/{id}', [ProductController::class, 'show']);

Route::get('/product_variants', [ProductVariantController::class, 'index']);
Route::get('/product_variants/latest', [ProductController::class, 'latest']);
Route::get('/product_variants_status', [ProductVariantController::class, 'getAllProductVariantByStatus']);
Route::get('/product_variants_toprate', [ProductVariantController::class, 'getTop5ProductVarriantByRating']);
Route::get('/product_variants/{id}', [ProductVariantController::class, 'show']);
Route::get('/product_variants/{code}/cover/{cover_id}', [ProductVariantController::class, 'getByProductAndCover']);

// Vouchers & Reviews
Route::get('/vouchers', [VoucherController::class, 'index']);
Route::get('/vouchers/{id}', [VoucherController::class, 'show']);
Route::get('/reviews/{id}', [ReviewController::class, 'show']);
Route::get('/review-products/{productCode}', [ReviewController::class, 'getReviewByProductId']);

// Order Status List
Route::get('/status', [OrderStatusController::class, 'getAllOrderStatus']);

// ==========================================
// 6. Checkout & Payment Routes
// ==========================================
Route::middleware('optional-auth')->post('/carts/order/checkout', [CartController::class, 'checkout']);
Route::post('/vnpay-create', [VnPayController::class, 'createPayment']);
Route::get('/vnpay-return', [VnPayController::class, 'vnpayReturn']);
