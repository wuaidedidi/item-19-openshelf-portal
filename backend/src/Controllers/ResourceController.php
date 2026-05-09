<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\CategoryRepository;
use App\Repositories\ResourceRepository;
use App\Repositories\TagRepository;
use App\Support\AppException;
use App\Support\Auth;
use App\Support\Logger;
use App\Support\Request;
use App\Support\Text;
use App\Support\Validator;

final class ResourceController
{
    public function __construct(private readonly ResourceRepository $resources = new ResourceRepository())
    {
    }

    public function meta(): array
    {
        Auth::requireUser();
        return [
            'categories' => (new CategoryRepository())->options(),
            'tags' => (new TagRepository())->options(),
        ];
    }

    public function index(Request $request): array
    {
        $user = Auth::requireUser();
        return $this->resources->list($request->all(), $user);
    }

    public function show(int $id): array
    {
        $user = Auth::requireUser();
        $resource = $this->resources->find($id, (int) $user['id']);
        if (!$resource) {
            throw new AppException('资源不存在', 404, 404);
        }
        if (!Auth::canViewResource($resource, $user)) {
            throw new AppException('该资源尚未通过审核，暂不能查看', 403, 403);
        }
        $this->resources->recordVisit($id);
        return ['resource' => $this->resources->find($id, (int) $user['id'])];
    }

    public function store(Request $request): array
    {
        $user = Auth::requireAnyRole(['admin', 'editor']);
        $fileInfo = $this->handleUpload($request, true);
        $status = $this->statusFromRequest($request, $user, 'draft');
        $id = $this->resources->create([
            'category_id' => Validator::integer($request->input('categoryId'), '资源分类', 1),
            'author_id' => (int) $user['id'],
            'title' => Validator::requiredString($request->input('title'), '资源标题', 120, 2),
            'slug' => Text::slug((string) ($request->input('slug') ?: $request->input('title')), 'resource') . '-' . substr(md5((string) microtime(true)), 0, 5),
            'summary' => Validator::requiredString($request->input('summary'), '资源摘要', 255, 6),
            'description' => Validator::requiredString($request->input('description'), '资源说明', 5000, 10),
            'cover_style' => Validator::inArray($request->input('coverStyle', 'teal'), ['teal', 'blue', 'amber', 'rose', 'slate', 'green'], '资源封面'),
            'file_name' => $fileInfo['file_name'],
            'file_path' => $fileInfo['file_path'],
            'file_size' => $fileInfo['file_size'],
            'file_type' => $fileInfo['file_type'],
            'review_status' => $status,
            'is_featured' => Validator::boolean($request->input('isFeatured', false)) ? 1 : 0,
        ], $this->tagIds($request));

        if ($status === 'pending') {
            $this->resources->submitForReview($id);
        }
        Logger::info('resource_created', ['resourceId' => $id, 'userId' => (int) $user['id']]);
        return ['id' => $id];
    }

    public function update(Request $request, int $id): array
    {
        $user = Auth::requireAnyRole(['admin', 'editor']);
        $resource = $this->resources->find($id, (int) $user['id']);
        if (!$resource) {
            throw new AppException('资源不存在', 404, 404);
        }
        if (!Auth::canEditResource($resource, $user)) {
            throw new AppException('只能编辑自己上传的资源', 403, 403);
        }
        $fileInfo = $this->handleUpload($request, false);
        $status = $this->statusFromRequest($request, $user, $resource['review_status']);

        $this->resources->update($id, [
            'category_id' => Validator::integer($request->input('categoryId'), '资源分类', 1),
            'title' => Validator::requiredString($request->input('title'), '资源标题', 120, 2),
            'slug' => Text::slug((string) ($request->input('slug') ?: $resource['slug']), 'resource'),
            'summary' => Validator::requiredString($request->input('summary'), '资源摘要', 255, 6),
            'description' => Validator::requiredString($request->input('description'), '资源说明', 5000, 10),
            'cover_style' => Validator::inArray($request->input('coverStyle', $resource['cover_style']), ['teal', 'blue', 'amber', 'rose', 'slate', 'green'], '资源封面'),
            'file_name' => $fileInfo['file_name'] ?? null,
            'file_path' => $fileInfo['file_path'] ?? null,
            'file_size' => $fileInfo['file_size'] ?? null,
            'file_type' => $fileInfo['file_type'] ?? null,
            'review_status' => $status,
            'is_featured' => Validator::boolean($request->input('isFeatured', false)) ? 1 : 0,
        ], $this->tagIds($request));

        Logger::info('resource_updated', ['resourceId' => $id, 'userId' => (int) $user['id']]);
        return [];
    }

    public function delete(int $id): array
    {
        $user = Auth::requireAnyRole(['admin', 'editor']);
        $resource = $this->resources->find($id, (int) $user['id']);
        if (!$resource) {
            throw new AppException('资源不存在', 404, 404);
        }
        if (!Auth::canEditResource($resource, $user)) {
            throw new AppException('只能删除自己上传的资源', 403, 403);
        }
        $counts = $this->resources->associationCounts($id);
        if ($counts['downloads'] > 0) {
            throw new AppException('该资源已有 ' . $counts['downloads'] . ' 条下载记录，建议下架归档');
        }
        if ($counts['favorites'] > 0) {
            throw new AppException('该资源已被 ' . $counts['favorites'] . ' 位用户收藏，无法删除');
        }
        if ($counts['likes'] > 0) {
            throw new AppException('该资源已有 ' . $counts['likes'] . ' 次点赞，无法删除');
        }
        if ($counts['reviews'] > 0) {
            throw new AppException('该资源已有审核记录，无法删除');
        }
        if ($counts['visits'] > 0) {
            throw new AppException('该资源已有访问统计，建议下架归档');
        }
        $this->resources->delete($id);
        return [];
    }

    public function submit(int $id): array
    {
        $user = Auth::requireAnyRole(['admin', 'editor']);
        $resource = $this->resources->find($id, (int) $user['id']);
        if (!$resource) {
            throw new AppException('资源不存在', 404, 404);
        }
        if (!Auth::canEditResource($resource, $user)) {
            throw new AppException('只能提交自己上传的资源', 403, 403);
        }
        if (!in_array($resource['review_status'], ['draft', 'rejected'], true)) {
            throw new AppException('当前资源状态无需重复提交');
        }
        $this->resources->submitForReview($id);
        return [];
    }

    public function pending(Request $request): array
    {
        Auth::requireAnyRole(['admin', 'reviewer']);
        return $this->resources->pending($request->all());
    }

    public function review(Request $request, int $id, string $action): array
    {
        $user = Auth::requireAnyRole(['admin', 'reviewer']);
        $resource = $this->resources->find($id, (int) $user['id']);
        if (!$resource) {
            throw new AppException('资源不存在', 404, 404);
        }
        if ($resource['review_status'] !== 'pending') {
            throw new AppException('该资源当前不在待审核队列');
        }
        $status = $action === 'approve' ? 'approved' : 'rejected';
        $comment = Validator::optionalString($request->input('comment'), '审核意见', 255);
        if ($status === 'rejected' && $comment === null) {
            throw new AppException('驳回时请填写审核意见');
        }
        $this->resources->review($id, (int) $user['id'], $status, $comment);
        return [];
    }

    public function favorite(int $id): array
    {
        $user = Auth::requireUser();
        $resource = $this->resources->find($id, (int) $user['id']);
        if (!$resource || $resource['review_status'] !== 'approved') {
            throw new AppException('资源不可收藏');
        }
        return $this->resources->toggleFavorite($id, (int) $user['id']);
    }

    public function like(int $id): array
    {
        $user = Auth::requireUser();
        $resource = $this->resources->find($id, (int) $user['id']);
        if (!$resource || $resource['review_status'] !== 'approved') {
            throw new AppException('资源不可点赞');
        }
        return $this->resources->toggleLike($id, (int) $user['id']);
    }

    public function download(int $id): ?array
    {
        $user = Auth::requireUser();
        $resource = $this->resources->find($id, (int) $user['id']);
        if (!$resource) {
            throw new AppException('资源不存在', 404, 404);
        }
        if (!Auth::canViewResource($resource, $user)) {
            throw new AppException('该资源尚未通过审核，暂不能下载', 403, 403);
        }
        $filePath = (string) $resource['file_path'];
        if (!is_file($filePath)) {
            throw new AppException('资源文件不存在，请联系资源编辑重新上传');
        }
        $this->resources->recordDownload(
            $id,
            (int) $user['id'],
            $_SERVER['REMOTE_ADDR'] ?? '',
            $_SERVER['HTTP_USER_AGENT'] ?? ''
        );
        Logger::info('resource_downloaded', ['resourceId' => $id, 'userId' => (int) $user['id']]);

        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: application/octet-stream');
        header('Content-Length: ' . filesize($filePath));
        header('Content-Disposition: attachment; filename="resource-file"; filename*=UTF-8\'\'' . rawurlencode((string) $resource['file_name']));
        readfile($filePath);
        return null;
    }

    public function downloads(Request $request): array
    {
        $user = Auth::requireUser();
        return $this->resources->downloadLogs($request->all(), $user);
    }

    public function favorites(Request $request): array
    {
        $user = Auth::requireUser();
        return $this->resources->favorites((int) $user['id'], $request->all());
    }

    private function handleUpload(Request $request, bool $required): ?array
    {
        $file = $request->file('file');
        if (!$file || (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            if ($required) {
                throw new AppException('请上传资源文件');
            }
            return null;
        }
        if ((int) $file['error'] !== UPLOAD_ERR_OK) {
            throw new AppException('资源文件上传失败，请重新选择文件');
        }
        if ((int) $file['size'] > 30 * 1024 * 1024) {
            throw new AppException('资源文件不能超过 30MB');
        }

        $original = (string) $file['name'];
        $extension = pathinfo($original, PATHINFO_EXTENSION);
        $safeName = preg_replace('/[^a-zA-Z0-9._-]+/', '-', pathinfo($original, PATHINFO_FILENAME)) ?: 'resource';
        $storedName = $safeName . '-' . date('YmdHis') . '-' . substr(md5(random_bytes(8)), 0, 6) . ($extension ? '.' . $extension : '');
        $dir = storage_path('uploads/' . date('Y/m'));
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new AppException('上传目录不可写，请检查容器挂载');
        }
        $path = $dir . '/' . $storedName;
        if (!move_uploaded_file((string) $file['tmp_name'], $path)) {
            throw new AppException('资源文件保存失败，请稍后重试');
        }

        return [
            'file_name' => $original,
            'file_path' => $path,
            'file_size' => (int) $file['size'],
            'file_type' => $file['type'] ?: 'application/octet-stream',
        ];
    }

    private function tagIds(Request $request): array
    {
        $raw = $request->input('tagIds', []);
        if (is_array($raw)) {
            return array_values(array_unique(array_map('intval', $raw)));
        }
        if (is_string($raw) && trim($raw) !== '') {
            return array_values(array_unique(array_map('intval', explode(',', $raw))));
        }
        return [];
    }

    private function statusFromRequest(Request $request, array $user, string $fallback): string
    {
        $requested = (string) $request->input('reviewStatus', $fallback);
        if ($user['role'] === 'admin') {
            return Validator::inArray($requested, ['draft', 'pending', 'approved', 'rejected'], '资源状态');
        }
        if (!in_array($requested, ['draft', 'pending'], true)) {
            $requested = 'pending';
        }
        return Validator::inArray($requested, ['draft', 'pending'], '资源状态');
    }
}
