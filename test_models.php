<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\User;

try {
    $user = User::first();
    if ($user) {
        echo "Found User: " . $user->username . "\n";
        $posts = $user->posts()->count();
        echo "User Posts count: " . $posts . "\n";
    } else {
        echo "No users found in database.\n";
    }
} catch (\Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
