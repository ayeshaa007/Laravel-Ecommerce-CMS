<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{

    public function run(): void
    {

        $this->createUser('Admin', 'admin@example.com', 'admin');
        $this->createUser('Demo User', 'user@example.com', 'user');

        $this->call([
            RbacSeeder::class,
            CategorySeeder::class,
            ProductSeeder::class,
        ]);
    }

    private function createUser(string $name, string $email, string $role): void
    {
        $user = User::firstOrNew(['email' => $email]);
        $user->name = $name;
        $user->password = Hash::make('password');
        $user->role = $role;
        $user->save();
    }
}
