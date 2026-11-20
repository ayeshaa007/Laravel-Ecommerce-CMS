<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function show()
    {
        $user = Auth::user();

        $ordersQuery = Order::where('user_id', $user->id);

        $orderCount = (clone $ordersQuery)->count();

        $recentOrders = (clone $ordersQuery)
            ->withCount('orderItems')
            ->latest('id')
            ->take(5)
            ->get();

        return view('user.profile', compact('user', 'orderCount', 'recentOrders'));
    }

    public function update(Request $request)
    {
        $user = Auth::user();

        $data = $request->validateWithBag('profile', [
            'name' => 'required|string|max:255',
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s()]{7,20}$/'],
        ], [
            'phone.regex' => 'Please enter a valid phone number.',
        ]);

        $user->name = $data['name'];
        $user->email = $data['email'];
        $user->phone = $data['phone'] ?? null;
        $user->save();

        return redirect()
            ->route('profile.show')
            ->with('success', 'Your profile has been updated.');
    }

    public function updatePassword(Request $request)
    {
        $user = Auth::user();

        $request->validateWithBag('password', [
            'current_password' => 'required|current_password',
            'password' => 'required|string|min:6|confirmed|different:current_password',
        ], [
            'current_password.current_password' => 'The current password is incorrect.',
            'password.different' => 'The new password must be different from the current password.',
        ], [
            'password' => 'new password',
        ]);

        $user->password = Hash::make($request->password);
        $user->save();

        $request->session()->regenerate();

        return redirect()
            ->route('profile.show')
            ->with('success', 'Your password has been changed.');
    }
}
