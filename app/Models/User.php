<?php

namespace App\Models;

use Database\Factories\UserFactory;
use App\Support\SuperAdminGuard;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;
use App\Models\Cart;
use App\Models\Order;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{

    use HasFactory, Notifiable, HasRoles, SoftDeletes;

    /**
     * Register the deletion guard before Spatie's HasRoles trait listener,
     * which detaches role assignments during the same deleting event.
     */
    protected static function boot(): void
    {
        static::deleting(function (User $user) {
            SuperAdminGuard::assertCanDelete($user);
        });

        parent::boot();
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function carts()
{
    return $this->hasMany(Cart::class);
}

public function orders()
{
    return $this->hasMany(Order::class);
}
}
