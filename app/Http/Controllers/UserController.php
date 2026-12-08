<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Hash;



class UserController extends Controller
{
    public function showRegisterForm(){
        return view('register');
    }

   public function handleRegisterUser(Request $request){
    $request->validate([
        'name' => 'required|string|max:255',
        'email' => 'required|email|max:255|unique:users,email',
        'password' => 'required|string|min:6',
    ]);

    $user=new User();
    $user->name=$request->name;
     $user->email=$request->email;
      $user->password=Hash::make($request->password);
       $user->role='user';
       $user->save();
        return redirect()
            ->route('login.form')
            ->with('success', 'Registration successful!');
        }
   

   public function showLoginForm(){
        return view('login');
    }

   public function handleLoginUser(Request $request){
    $request->validate([
        'email' => 'required|email',
        'password' => 'required',
    ]);

    $user=User::where('email',$request->email)->first();
    if($user && Hash::check($request->password, $user->password)){
Auth::login($user);
$request->session()->regenerate();

if($user->role==='admin'){
   return redirect()
            ->route('dashboard.admin')
            ->with('success', 'Logged in successfully!');
        }
       if($user->role==='user'){
            return redirect()
            ->route('dashboard.user')
            ->with('success', 'Logged in successfully!');
        }

        Auth::logout();
        return redirect()->back()->with('Error','Your account has no valid role.');
        }
    else {
         return redirect()->back()->withInput($request->only('email'))->with('Error','Invalid Credentials');
    }

   }

    public function logout(Request $request){
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login.form')
            ->with('success', 'Logged out successfully!');
    }


    public function showUsersList(Request $request){
        $users=User::where('role','user')
        ->when($request->search, function ($query) use ($request) {
            $query->where(
                'name',
                'like',
                '%' . $request->search . '%'
            );

        })
        ->get();
        return view('admin.userList',compact('users'));
    }


    public function showUserDetails($id){
        $user = User::where('role', 'user')->findOrFail($id);

        $orders = $user->orders()
                       ->withCount('orderItems')
                       ->latest('id')
                       ->get();

        // Revenue is recognised on delivery only, including archived delivered
        // orders. Pending/processing/archived-open orders are not spend.
        $totalSpent = $orders
            ->where('status', 'delivered')
            ->sum('total_amount');

        return view('admin.userDetails', compact('user', 'orders', 'totalSpent'));
    }


     public function deleteUser($id){
        User::where('role','user')->where('id',$id)->delete();
        return redirect()
            ->route('user.list')
            ->with('success', 'User deleted successfully!');
    }


}
