<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\UserRepository;
use App\Support\AppException;
use App\Support\Auth;
use App\Support\Password;
use App\Support\Request;
use App\Support\Text;
use App\Support\Validator;

final class ProfileController
{
    public function __construct(private readonly UserRepository $users = new UserRepository())
    {
    }

    public function show(): array
    {
        return ['user' => Auth::requireUser()];
    }

    public function update(Request $request): array
    {
        $user = Auth::requireUser();
        $displayName = Validator::requiredString($request->input('displayName'), '昵称', 80, 2);
        $email = Validator::optionalEmail($request->input('email'));
        $phone = Validator::optionalPhone($request->input('phone'));
        $avatarColor = Text::color((string) $request->input('avatarColor', $user['avatar_color'] ?? '#0f766e'));

        $this->users->update((int) $user['id'], [
            'display_name' => $displayName,
            'role' => $user['role'],
            'status' => $user['status'],
            'email' => $email,
            'phone' => $phone,
            'avatar_color' => $avatarColor,
            'password_hash' => null,
        ]);

        return ['user' => Auth::requireUser()];
    }

    public function password(Request $request): array
    {
        $user = Auth::requireUser();
        $currentPassword = Validator::requiredString($request->input('currentPassword'), '当前密码', 80, 6);
        $newPassword = Validator::requiredString($request->input('newPassword'), '新密码', 80, 6);
        $dbUser = $this->users->findById((int) $user['id']);

        if (!$dbUser || !Password::verify($currentPassword, $dbUser['password_hash'])) {
            throw new AppException('当前密码不正确');
        }
        $this->users->updatePassword((int) $user['id'], Password::hash($newPassword));
        return [];
    }
}

