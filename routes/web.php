<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UserController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\OrderExportController;
use App\Http\Controllers\StaffController;



Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route(auth()->user()->role === 'admin' ? 'dashboard.admin' : 'dashboard.user');
    }

    return redirect()->route('register.form');
});

Route::get('/register',[UserController::class,'showRegisterForm'])->name('register.form');
Route::post('/register/user',[UserController::class,'handleRegisterUser'])->name('register.user');

Route::get('/login',[UserController::class,'showLoginForm'])->name('login.form');
Route::post('/login/user',[UserController::class,'handleLoginUser'])->name('login.user');


Route::post('/logout',[UserController::class,'logout'])->middleware('auth')->name('logout');

Route::get('/admin/pending-access', function () {
    return view('admin.pendingAccess');
})->middleware('auth')->name('admin.pending-access');

Route::middleware(['auth', 'admin'])->group(function () {
Route::get('/admin/dashboard',[DashboardController::class,'showAdminDashboard'])
    ->middleware('permission:dashboard.view')->name('dashboard.admin');

Route::get('/list/users',[UserController::class,'showUsersList'])
    ->middleware('permission:customers.view')->name('user.list');
Route::get('/admin/users/{id}',[UserController::class,'showUserDetails'])
    ->whereNumber('id')->middleware('permission:customers.view')->name('user.show');
Route::delete('/delete/user/{id}',[UserController::class,'deleteUser'])
    ->middleware('permission:customers.delete')->name('user.delete');



Route::prefix('/category')->middleware('permission:categories.view')->group(function (){
Route::get('/add/form',[CategoryController::class,'showCategoryAddForm'])
    ->middleware('permission:categories.create')->name('category.add.form');
Route::post('/add',[CategoryController::class,'handleAddCategory'])
    ->middleware('permission:categories.create')->name('category.add');

Route::get('/edit/form/{id}',[CategoryController::class,'showCategoryEditForm'])
    ->middleware('permission:categories.edit')->name('category.edit.form');
Route::post('/edit/{id}',[CategoryController::class,'handleEditCategory'])
    ->middleware('permission:categories.edit')->name('category.edit');

Route::delete('/delete/{id}',[CategoryController::class,'deleteCategory'])
    ->middleware('permission:categories.delete')->name('category.delete');
Route::get('/list',[CategoryController::class,'showCategoryList'])->name('category.list');

});



Route::prefix('/product')->middleware('permission:products.view')->group(function (){
Route::get('/add/form',[ProductController::class,'showProductAddForm'])
    ->middleware('permission:products.create')->name('product.add.form');
Route::post('/add',[ProductController::class,'handleAddProduct'])
    ->middleware('permission:products.create')->name('product.add');

Route::get('/edit/form/{id}',[ProductController::class,'showProductEditForm'])
    ->middleware('permission:products.edit')->name('product.edit.form');
Route::post('/edit/{id}',[ProductController::class,'handleEditProduct'])
    ->middleware('permission:products.edit')->name('product.edit');

Route::delete('/delete/{id}',[ProductController::class,'deleteProduct'])
    ->middleware('permission:products.delete')->name('product.delete');
Route::get('/list',[ProductController::class,'showProductList'])->name('product.list');



});

Route::get('admin/orders/list',[OrderController::class,'showOrderList'])
    ->middleware('permission:orders.view')->name('order.list');
Route::get('admin/orders/archived', [OrderController::class, 'showArchivedOrderList'])
    ->middleware('permission:orders.view')->name('order.archived');
Route::get('/admin/orderItems/order/{id}', [OrderController::class, 'showOrderItemsList'])
    ->whereNumber('id')->middleware('permission:orders.view')->name('order.items.list');
Route::post('/order/status/{id}', [OrderController::class, 'updateOrderStatus'])
    ->middleware('permission:orders.status.update')->name('order.status.update');

Route::post('/order/delete/{id}', [OrderController::class, 'deleteOrder'])
    ->middleware('permission:orders.delete')->name('order.delete');

Route::get('/admin/audit-log', [AuditLogController::class, 'index'])
    ->middleware('permission:audit.view')->name('audit.log');

Route::get('/admin/staff', [StaffController::class, 'index'])
    ->middleware('permission:staff.manage')->name('staff.index');
Route::get('/admin/staff/{id}', [StaffController::class, 'show'])
    ->whereNumber('id')
    ->middleware('permission:staff.manage')->name('staff.show');
Route::post('/admin/staff/{id}/role', [StaffController::class, 'updateRole'])
    ->whereNumber('id')
    ->middleware('permission:staff.manage')->name('staff.role.update');
Route::delete('/admin/staff/{id}/access', [StaffController::class, 'removeAccess'])
    ->whereNumber('id')
    ->middleware('permission:staff.manage')->name('staff.access.remove');

Route::get('/admin/analytics', [AnalyticsController::class, 'index'])
    ->middleware('permission:analytics.view')->name('analytics.index');
Route::get('/admin/analytics/series', [AnalyticsController::class, 'series'])
    ->middleware('permission:analytics.view')->name('analytics.series');

Route::get('/admin/orders/export/csv', [OrderExportController::class, 'exportOrdersCsv'])
    ->middleware('permission:orders.export')->name('orders.export.csv');
Route::get('/admin/inventory/export/csv', [OrderExportController::class, 'exportInventoryCsv'])
    ->middleware('permission:inventory.export')->name('inventory.export.csv');

Route::get('/admin/orders/{order}/invoice', [OrderExportController::class, 'invoicePdf'])
    ->middleware('permission:orders.view')->name('order.invoice');
Route::get('/admin/orders/{order}/packing-slip', [OrderExportController::class, 'packingSlipPdf'])
    ->middleware('permission:orders.view')->name('order.packing.slip');

});



Route::middleware(['auth', 'user'])->group(function () {
Route::get('/user/dashboard',[DashboardController::class,'showUserDashboard'])->name('dashboard.user');
Route::get('/products',[ProductController::class,'showProducts'])->name('product.page');
Route::get('/products/{id}',[ProductController::class,'showProduct'])->whereNumber('id')->name('product.show');
Route::get('/categories',[CategoryController::class,'showCategories'])->name('category.page');

Route::get('/carts',[CartController::class,'showCart'])->name('cart.page');
Route::post('/cart/add/{product_id}',[CartController::class,'addToCart'])->name('cart.add');
Route::delete('/delete/cart/{id}',[CartController::class,'deleteCart'])->name('cart.delete');
Route::post('/cart/increase/{id}',[CartController::class,'increaseQuantity'])->name('cart.increase');
Route::post('/cart/decrease/{id}',[CartController::class,'decreaseQuantity'])->name('cart.decrease');

Route::get('/orders/list',[OrderController::class,'showOrders'])->name('order.page');
Route::get('/checkout', [OrderController::class, 'showCheckout'])->name('checkout.page');
Route::post('/order', [OrderController::class, 'handleOrder'])->name('order.handle');
Route::get('/orders/{id}/confirmation', [OrderController::class, 'showConfirmation'])->whereNumber('id')->name('order.confirmation');

Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
Route::post('/profile', [ProfileController::class, 'update'])->name('profile.update');
Route::post('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

Route::get('/orders/{id}', [OrderController::class, 'showOrderItems'])->name('order.items');

});
