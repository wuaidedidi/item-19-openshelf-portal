<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\UserRepository;
use App\Support\AppException;
use App\Support\Auth;
use App\Support\Logger;
use App\Support\Password;
use App\Support\Request;
use App\Support\Validator;

final class AuthController
{
    public function __construct(private readonly UserRepository $users = new UserRepository())
    {
    }

    public function login(Request $request): array
    {
        $username = Validator::requiredString($request->input('username'), '用户名', 50, 3);
        $password = Validator::requiredString($request->input('password'), '密码', 80, 6);
        $user = $this->users->findByUsername($username);

        if (!$user || !Password::verify($password, $user['password_hash'])) {
            throw new AppException('用户名或密码不正确', 400, 400);
        }
        if ($user['status'] !== 'enabled') {
            throw new AppException('该账号已被停用，请联系管理员');
        }

        $_SESSION['user_id'] = (int) $user['id'];
        Logger::info('user_login', ['userId' => (int) $user['id'], 'username' => $username]);
        return ['user' => $this->safeUser($user)];
    }

    public function register(Request $request): array
    {
        $username = Validator::requiredString($request->input('username'), '用户名', 50, 3);
        $password = Validator::requiredString($request->input('password'), '密码', 80, 6);
        $displayName = Validator::requiredString($request->input('displayName'), '昵称', 80, 2);
        $email = Validator::optionalEmail($request->input('email'));
        $phone = Validator::optionalPhone($request->input('phone'));

        if ($this->users->findByUsername($username)) {
            throw new AppException('用户名已存在');
        }

        $id = $this->users->create([
            'username' => $username,
            'password_hash' => Password::hash($password),
            'display_name' => $displayName,
            'role' => 'visitor',
            'status' => 'enabled',
            'email' => $email,
            'phone' => $phone,
            'avatar_color' => '#0f766e',
        ]);

        Logger::info('user_registered', ['userId' => $id, 'username' => $username]);
        return ['id' => $id];
    }

    public function logout(): array
    {
        $user = Auth::user();
        unset($_SESSION['user_id']);
        if ($user) {
            Logger::info('user_logout', ['userId' => (int) $user['id']]);
        }
        return [];
    }

    public function me(): array
    {
        return ['user' => Auth::requireUser()];
    }

    private function safeUser(array $user): array
    {
        unset($user['password_hash']);
        return $user;
    }
}

