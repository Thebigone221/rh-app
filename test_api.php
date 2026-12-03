<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

// Simulate an admin user
$admin = App\Models\User::find(1);

// Test admin/users
$controller = new App\Http\Controllers\API\AdminUserController;
try {
    $req = new Illuminate\Http\Request;
    $req->setUserResolver(fn() => $admin);
    $res = $controller->index();
    $data = $res->getData();
    echo 'AdminUserController index: ' . count($data->data) . ' users' . PHP_EOL;
} catch (Exception $e) {
    echo 'AdminUserController ERROR: ' . $e->getMessage() . PHP_EOL;
}

// Test security/loginHistory
try {
    $sec = new App\Http\Controllers\API\SecurityController;
    $res = $sec->loginHistory();
    $data = $res->getData();
    echo 'SecurityController loginHistory: ' . count($data) . ' entries' . PHP_EOL;
} catch (Exception $e) {
    echo 'SecurityController ERROR: ' . $e->getMessage() . PHP_EOL;
}

// Test security/activeSessions
try {
    $sec = new App\Http\Controllers\API\SecurityController;
    $res = $sec->activeSessions();
    $data = $res->getData();
    echo 'SecurityController activeSessions: ' . count($data) . ' entries' . PHP_EOL;
} catch (Exception $e) {
    echo 'SecurityController activeSessions ERROR: ' . $e->getMessage() . PHP_EOL;
}

echo PHP_EOL . 'Done.' . PHP_EOL;
