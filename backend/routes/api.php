<?php

use App\Http\Controllers\Admin\ListOrdersController;
use App\Http\Controllers\Admin\CreateCouponController;
use App\Http\Controllers\Admin\CouponRedemptionsController;
use App\Http\Controllers\Admin\DeleteReviewController;
use App\Http\Controllers\Admin\DeleteCouponController;
use App\Http\Controllers\Admin\DashboardStatsController;
use App\Http\Controllers\Admin\ListCouponsController;
use App\Http\Controllers\Admin\ListReviewsController;
use App\Http\Controllers\Admin\ListUsersController;
use App\Http\Controllers\Admin\ToggleCouponController;
use App\Http\Controllers\Admin\UpdateReviewStatusController;
use App\Http\Controllers\Admin\UpdateOrderStatusController;
use App\Http\Controllers\Admin\UpdateUserRoleController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Admin\CategoryCrudController;
use App\Http\Controllers\Admin\ProductCrudController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CheckAdminRoleController;
use App\Http\Controllers\CreateOrderController;
use App\Http\Controllers\GetProfileController;
use App\Http\Controllers\GetOrderController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductReviewsController;
use App\Http\Controllers\RedeemCouponController;
use App\Http\Controllers\SubmitQuizController;
use App\Http\Controllers\TrackOrdersController;
use App\Http\Controllers\ValidateCouponController;
use Illuminate\Support\Facades\Route;

Route::post('/submit-quiz', SubmitQuizController::class);
Route::post('/auth/register', [AuthController::class, 'register']);
Route::post('/auth/login', [AuthController::class, 'login']);
Route::get('/auth/me', [AuthController::class, 'me']);
Route::post('/auth/logout', [AuthController::class, 'logout']);
Route::post('/validate-coupon', ValidateCouponController::class);
Route::post('/redeem-coupon', RedeemCouponController::class);
Route::post('/orders', CreateOrderController::class);
Route::get('/orders/{id}', GetOrderController::class);
Route::get('/profiles/{id}', GetProfileController::class);
Route::post('/track-orders', TrackOrdersController::class);
Route::get('/categories', [CategoryController::class, 'index']);
Route::get('/products', [ProductController::class, 'index']);
Route::get('/products/{id}', [ProductController::class, 'show']);
Route::get('/products/{id}/reviews', [ProductReviewsController::class, 'index']);
Route::post('/products/{id}/reviews', [ProductReviewsController::class, 'store']);

Route::middleware('auth.token')->group(function () {
	Route::get('/admin/check/{id}', CheckAdminRoleController::class);
});

Route::middleware(['auth.token', 'admin.token'])->group(function () {
	Route::get('/admin/orders', ListOrdersController::class);
	Route::patch('/admin/orders/{id}/status', UpdateOrderStatusController::class);
	Route::get('/admin/dashboard', DashboardStatsController::class);
	Route::get('/admin/coupons', ListCouponsController::class);
	Route::post('/admin/coupons', CreateCouponController::class);
	Route::delete('/admin/coupons/{id}', DeleteCouponController::class);
	Route::patch('/admin/coupons/{id}/toggle', ToggleCouponController::class);
	Route::get('/admin/coupons/{id}/redemptions', CouponRedemptionsController::class);
	Route::get('/admin/categories', [CategoryCrudController::class, 'index']);
	Route::post('/admin/categories', [CategoryCrudController::class, 'store']);
	Route::patch('/admin/categories/{id}', [CategoryCrudController::class, 'update']);
	Route::delete('/admin/categories/{id}', [CategoryCrudController::class, 'destroy']);
	Route::get('/admin/products', [ProductCrudController::class, 'index']);
	Route::post('/admin/products', [ProductCrudController::class, 'store']);
	Route::patch('/admin/products/{id}', [ProductCrudController::class, 'update']);
	Route::delete('/admin/products/{id}', [ProductCrudController::class, 'destroy']);
	Route::get('/admin/users', ListUsersController::class);
	Route::patch('/admin/users/{id}/role', UpdateUserRoleController::class);
	Route::get('/admin/reviews', ListReviewsController::class);
	Route::patch('/admin/reviews/{id}', UpdateReviewStatusController::class);
	Route::delete('/admin/reviews/{id}', DeleteReviewController::class);
});
