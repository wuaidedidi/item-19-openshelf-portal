<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\AnnouncementRepository;
use App\Repositories\CategoryRepository;
use App\Repositories\TagRepository;
use App\Repositories\UserRepository;
use App\Support\AppException;
use App\Support\Auth;
use App\Support\Password;
use App\Support\Request;
use App\Support\Text;
use App\Support\Validator;

final class ManagementController
{
    public function categories(Request $request): array
    {
        Auth::requireAnyRole(['admin', 'editor', 'reviewer', 'visitor']);
        return (new CategoryRepository())->list($request->all());
    }

    public function createCategory(Request $request): array
    {
        $user = Auth::requireAnyRole(['admin', 'editor']);
        $repo = new CategoryRepository();
        $id = $repo->create([
            'name' => Validator::requiredString($request->input('name'), '分类名称', 80, 2),
            'slug' => Text::slug((string) ($request->input('slug') ?: $request->input('name')), 'category'),
            'description' => Validator::optionalString($request->input('description'), '分类描述', 255),
            'sort_order' => (int) $request->input('sortOrder', 0),
            'status' => Validator::inArray($request->input('status', 'enabled'), ['enabled', 'disabled'], '分类状态'),
            'created_by' => (int) $user['id'],
        ]);
        return ['id' => $id];
    }

    public function updateCategory(Request $request, int $id): array
    {
        Auth::requireAnyRole(['admin', 'editor']);
        $repo = new CategoryRepository();
        if (!$repo->find($id)) {
            throw new AppException('分类不存在', 404, 404);
        }
        $repo->update($id, [
            'name' => Validator::requiredString($request->input('name'), '分类名称', 80, 2),
            'slug' => Text::slug((string) ($request->input('slug') ?: $request->input('name')), 'category'),
            'description' => Validator::optionalString($request->input('description'), '分类描述', 255),
            'sort_order' => (int) $request->input('sortOrder', 0),
            'status' => Validator::inArray($request->input('status', 'enabled'), ['enabled', 'disabled'], '分类状态'),
        ]);
        return [];
    }

    public function deleteCategory(int $id): array
    {
        Auth::requireAnyRole(['admin']);
        $repo = new CategoryRepository();
        $count = $repo->resourceCount($id);
        if ($count > 0) {
            throw new AppException('该分类下已有 ' . $count . ' 个资源，无法删除');
        }
        $repo->delete($id);
        return [];
    }

    public function tags(Request $request): array
    {
        Auth::requireAnyRole(['admin', 'editor', 'reviewer', 'visitor']);
        return (new TagRepository())->list($request->all());
    }

    public function createTag(Request $request): array
    {
        $user = Auth::requireAnyRole(['admin', 'editor']);
        $repo = new TagRepository();
        $id = $repo->create([
            'name' => Validator::requiredString($request->input('name'), '标签名称', 50, 1),
            'slug' => Text::slug((string) ($request->input('slug') ?: $request->input('name')), 'tag'),
            'color' => Text::color((string) $request->input('color', '#0f766e')),
            'status' => Validator::inArray($request->input('status', 'enabled'), ['enabled', 'disabled'], '标签状态'),
            'created_by' => (int) $user['id'],
        ]);
        return ['id' => $id];
    }

    public function updateTag(Request $request, int $id): array
    {
        Auth::requireAnyRole(['admin', 'editor']);
        $repo = new TagRepository();
        if (!$repo->find($id)) {
            throw new AppException('标签不存在', 404, 404);
        }
        $repo->update($id, [
            'name' => Validator::requiredString($request->input('name'), '标签名称', 50, 1),
            'slug' => Text::slug((string) ($request->input('slug') ?: $request->input('name')), 'tag'),
            'color' => Text::color((string) $request->input('color', '#0f766e')),
            'status' => Validator::inArray($request->input('status', 'enabled'), ['enabled', 'disabled'], '标签状态'),
        ]);
        return [];
    }

    public function deleteTag(int $id): array
    {
        Auth::requireAnyRole(['admin']);
        $repo = new TagRepository();
        $count = $repo->resourceCount($id);
        if ($count > 0) {
            throw new AppException('该标签已用于 ' . $count . ' 个资源，无法删除');
        }
        $repo->delete($id);
        return [];
    }

    public function announcements(Request $request): array
    {
        $user = Auth::requireUser();
        $filters = $request->all();
        if (!in_array($user['role'], ['admin', 'editor'], true)) {
            $filters['status'] = 'published';
        }
        return (new AnnouncementRepository())->list($filters);
    }

    public function createAnnouncement(Request $request): array
    {
        $user = Auth::requireAnyRole(['admin', 'editor']);
        $status = Validator::inArray($request->input('status', 'draft'), ['draft', 'published'], '公告状态');
        $repo = new AnnouncementRepository();
        $id = $repo->create([
            'title' => Validator::requiredString($request->input('title'), '公告标题', 120, 2),
            'summary' => Validator::requiredString($request->input('summary'), '公告摘要', 180, 6),
            'content' => Validator::requiredString($request->input('content'), '公告内容', 5000, 10),
            'status' => $status,
            'is_pinned' => Validator::boolean($request->input('isPinned', false)) ? 1 : 0,
            'created_by' => (int) $user['id'],
            'published_at' => $status === 'published' ? date('Y-m-d H:i:s') : null,
        ]);
        return ['id' => $id];
    }

    public function updateAnnouncement(Request $request, int $id): array
    {
        Auth::requireAnyRole(['admin', 'editor']);
        $repo = new AnnouncementRepository();
        $announcement = $repo->find($id);
        if (!$announcement) {
            throw new AppException('公告不存在', 404, 404);
        }
        $status = Validator::inArray($request->input('status', 'draft'), ['draft', 'published'], '公告状态');
        $repo->update($id, [
            'title' => Validator::requiredString($request->input('title'), '公告标题', 120, 2),
            'summary' => Validator::requiredString($request->input('summary'), '公告摘要', 180, 6),
            'content' => Validator::requiredString($request->input('content'), '公告内容', 5000, 10),
            'status' => $status,
            'is_pinned' => Validator::boolean($request->input('isPinned', false)) ? 1 : 0,
            'published_at' => $status === 'published' ? ($announcement['published_at'] ?: date('Y-m-d H:i:s')) : null,
        ]);
        return [];
    }

    public function deleteAnnouncement(int $id): array
    {
        Auth::requireAnyRole(['admin']);
        (new AnnouncementRepository())->delete($id);
        return [];
    }

    public function users(Request $request): array
    {
        Auth::requireAnyRole(['admin']);
        return (new UserRepository())->list($request->all());
    }

    public function createUser(Request $request): array
    {
        Auth::requireAnyRole(['admin']);
        $repo = new UserRepository();
        $username = Validator::requiredString($request->input('username'), '用户名', 50, 3);
        if ($repo->findByUsername($username)) {
            throw new AppException('用户名已存在');
        }
        $id = $repo->create([
            'username' => $username,
            'password_hash' => Password::hash(Validator::requiredString($request->input('password'), '密码', 80, 6)),
            'display_name' => Validator::requiredString($request->input('displayName'), '昵称', 80, 2),
            'role' => Validator::inArray($request->input('role', 'visitor'), ['admin', 'editor', 'reviewer', 'visitor'], '用户角色'),
            'status' => Validator::inArray($request->input('status', 'enabled'), ['enabled', 'disabled'], '账号状态'),
            'email' => Validator::optionalEmail($request->input('email')),
            'phone' => Validator::optionalPhone($request->input('phone')),
            'avatar_color' => Text::color((string) $request->input('avatarColor', '#0f766e')),
        ]);
        return ['id' => $id];
    }

    public function updateUser(Request $request, int $id): array
    {
        $current = Auth::requireAnyRole(['admin']);
        $repo = new UserRepository();
        $target = $repo->findById($id);
        if (!$target) {
            throw new AppException('用户不存在', 404, 404);
        }
        $role = Validator::inArray($request->input('role', $target['role']), ['admin', 'editor', 'reviewer', 'visitor'], '用户角色');
        $status = Validator::inArray($request->input('status', $target['status']), ['enabled', 'disabled'], '账号状态');

        if ((int) $current['id'] === $id && $role !== $target['role']) {
            throw new AppException('不能修改自己的角色');
        }
        if ((int) $current['id'] === $id && $status !== 'enabled') {
            throw new AppException('不能禁用当前登录账号');
        }

        $password = trim((string) $request->input('password', ''));
        $repo->update($id, [
            'display_name' => Validator::requiredString($request->input('displayName'), '昵称', 80, 2),
            'role' => $role,
            'status' => $status,
            'email' => Validator::optionalEmail($request->input('email')),
            'phone' => Validator::optionalPhone($request->input('phone')),
            'avatar_color' => Text::color((string) $request->input('avatarColor', $target['avatar_color'])),
            'password_hash' => $password !== '' ? Password::hash(Validator::requiredString($password, '密码', 80, 6)) : null,
        ]);
        return [];
    }

    public function deleteUser(int $id): array
    {
        $current = Auth::requireAnyRole(['admin']);
        if ((int) $current['id'] === $id) {
            throw new AppException('不能删除当前登录账号');
        }
        $repo = new UserRepository();
        if (!$repo->findById($id)) {
            throw new AppException('用户不存在', 404, 404);
        }
        if (($count = $repo->countAuthoredResources($id)) > 0) {
            throw new AppException('该用户已发布 ' . $count . ' 个资源，无法删除');
        }
        if (($count = $repo->countReviewLogs($id)) > 0) {
            throw new AppException('该用户已有 ' . $count . ' 条审核记录，无法删除');
        }
        if (($count = $repo->countDownloadLogs($id)) > 0) {
            throw new AppException('该用户已有 ' . $count . ' 条下载记录，无法删除');
        }
        if (($count = $repo->countFavorites($id)) > 0) {
            throw new AppException('该用户已收藏 ' . $count . ' 个资源，无法删除');
        }
        if (($count = $repo->countLikes($id)) > 0) {
            throw new AppException('该用户已点赞 ' . $count . ' 个资源，无法删除');
        }
        if (($count = $repo->countAnnouncementsCreated($id)) > 0) {
            throw new AppException('该用户已发布 ' . $count . ' 条公告，无法删除');
        }
        $repo->delete($id);
        return [];
    }
}
