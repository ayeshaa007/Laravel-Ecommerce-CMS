<?php

namespace App\Http\Controllers;


use Illuminate\Http\Request;
use App\Models\Product;
use App\Models\Category;
use App\Models\User;
use App\Models\Order;



class DashboardController extends Controller
{
    public function showAdminDashboard(Request $request)
{
    $user = $request->user();

    // Only load data the current staff member is allowed to see. An empty
    // result set is used for sections the view hides with @can.
    $productCount = $user->can('products.view') ? Product::count() : 0;

    $categoryCount = $user->can('categories.view') ? Category::count() : 0;

    $userCount = $user->can('customers.view')
        ? User::where('role', 'user')->count()
        : 0;

    $orderCount = $user->can('orders.view') ? Order::active()->count() : 0;

    $recentOrders = $user->can('orders.view')
        ? Order::active()
            ->with(['user', 'orderItems'])
            ->latest()
            ->take(5)
            ->get()
        : collect();

    $lowStockProducts = $user->can('stock.view')
        ? Product::lowStock()
            ->with('category')
            ->orderBy('quantity')
            ->take(10)
            ->get()
        : collect();

    $lowStockCount = $user->can('stock.view')
        ? Product::lowStock()->count()
        : 0;

    return view('admin.adminDashboard', compact(
        'productCount',
        'categoryCount',
        'userCount',
        'orderCount',
        'recentOrders',
        'lowStockProducts',
        'lowStockCount'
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
