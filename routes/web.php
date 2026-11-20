<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UserController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\ProfileController;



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

Route::middleware(['auth', 'admin'])->group(function () {
Route::get('/admin/dashboard',[DashboardController::class,'showAdminDashboard'])->name('dashboard.admin');

Route::get('/list/users',[UserController::class,'showUsersList'])->name('user.list');
Route::get('/admin/users/{id}',[UserController::class,'showUserDetails'])->whereNumber('id')->name('user.show');
Route::delete('/delete/user/{id}',[UserController::class,'deleteUser'])->name('user.delete');



Route::prefix('/category')->group(function (){
Route::get('/add/form',[CategoryController::class,'showCategoryAddForm'])->name('category.add.form');
Route::post('/add',[CategoryController::class,'handleAddCategory'])->name('category.add');

Route::get('/edit/form/{id}',[CategoryController::class,'showCategoryEditForm'])->name('category.edit.form');
Route::post('/edit/{id}',[CategoryController::class,'handleEditCategory'])->name('category.edit');

Route::delete('/delete/{id}',[CategoryController::class,'deleteCategory'])->name('category.delete');
Route::get('/list',[CategoryController::class,'showCategoryList'])->name('category.list');

});



Route::prefix('/product')->group(function (){
Route::get('/add/form',[ProductController::class,'showProductAddForm'])->name('product.add.form');
Route::post('/add',[ProductController::class,'handleAddProduct'])->name('product.add');

Route::get('/edit/form/{id}',[ProductController::class,'showProductEditForm'])->name('product.edit.form');
Route::post('/edit/{id}',[ProductController::class,'handleEditProduct'])->name('product.edit');

Route::delete('/delete/{id}',[ProductController::class,'deleteProduct'])->name('product.delete');
Route::get('/list',[ProductController::class,'showProductList'])->name('product.list');



});

Route::get('admin/orders/list',[OrderController::class,'showOrderList'])->name('order.list');
Route::get('/admin/orderItems/order/{id}', [OrderController::class, 'showOrderItemsList'])->name('order.items.list');
Route::post('/order/status/{id}', [OrderController::class, 'updateOrderStatus'])
    ->name('order.status.update');

Route::post('/order/delete/{id}', [OrderController::class, 'deleteOrder'])
    ->name('order.delete');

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
