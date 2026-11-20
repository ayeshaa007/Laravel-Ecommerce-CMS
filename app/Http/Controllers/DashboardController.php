<?php

namespace App\Http\Controllers;


use Illuminate\Http\Request;
use App\Models\Product;
use App\Models\Category;
use App\Models\User;
use App\Models\Order;



class DashboardController extends Controller
{
    public function showAdminDashboard()
{
    $productCount = Product::count();

    $categoryCount = Category::count();

    $userCount = User::where('role', 'user')->count();

    $orderCount = Order::count();

    $recentOrders = Order::with(['user', 'orderItems'])
        ->latest()
        ->take(5)
        ->get();

    return view('admin.adminDashboard', compact(
        'productCount',
        'categoryCount',
        'userCount',
        'orderCount',
        'recentOrders'
    ));
}

    public function showUserDashboard()
{
    $categories = Category::withCount('products')
        ->latest()
        ->take(5)
        ->get();

    $products = Product::with('category')
        ->latest()
        ->take(4)
        ->get();

    return view('user.userDashboard', compact(
        'categories',
        'products'
    ));
}

   

}
