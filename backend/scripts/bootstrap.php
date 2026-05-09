<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/bootstrap.php';

use App\Repositories\UserRepository;
use App\Support\Logger;
use App\Support\Password;

$uploadDir = storage_path('uploads');
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0775, true);
}

$users = new UserRepository();
$admin = $users->findByUsername('admin');
$adminHash = Password::hash('123456', 'portal-admin-salt');

if (!$admin) {
    $users->create([
        'username' => 'admin',
        'password_hash' => $adminHash,
        'display_name' => '系统管理员',
        'role' => 'admin',
        'status' => 'enabled',
        'email' => 'admin@example.com',
        'phone' => null,
        'avatar_color' => '#0f766e',
    ]);
    Logger::info('admin_bootstrap_created');
} else {
    $mustRepair = !Password::verify('123456', $admin['password_hash'])
        || $admin['role'] !== 'admin'
        || $admin['status'] !== 'enabled';

    if ($mustRepair) {
        $users->update((int) $admin['id'], [
            'display_name' => $admin['display_name'] ?: '系统管理员',
            'role' => 'admin',
            'status' => 'enabled',
            'email' => $admin['email'],
            'phone' => $admin['phone'],
            'avatar_color' => $admin['avatar_color'] ?: '#0f766e',
            'password_hash' => $adminHash,
        ]);
        Logger::info('admin_bootstrap_repaired', ['userId' => (int) $admin['id']]);
    }
}

Logger::info('bootstrap_finished');

