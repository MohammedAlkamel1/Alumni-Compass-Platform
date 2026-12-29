<?php

require __DIR__.'/vendor/autoload.php';

$app = require __DIR__.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

use App\Models\Role;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Hash;

$user = User::firstOrCreate(
    ['email' => 'sulaimanadmin@gmail.com'],
    [
        'name' => 'Sulaiman Admin',
        'password' => Hash::make('admin2525'),
    ]
);

$role = Role::firstOrCreate(
    ['slug' => 'admin'],
    ['name' => 'Admin']
);

$user->roles()->syncWithoutDetaching([$role->id]);

$payload = [
    'id' => $user->id,
    'email' => $user->email,
    'name' => $user->name,
    'roles' => $user->roles()->pluck('slug')->toArray(),
];

echo json_encode($payload, JSON_PRETTY_PRINT).PHP_EOL;
