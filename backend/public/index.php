<?php
declare(strict_types=1);

use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\DocsController;
use App\Controllers\ManagementController;
use App\Controllers\ProfileController;
use App\Controllers\PublicController;
use App\Controllers\ResourceController;
use App\Support\AppException;
use App\Support\Logger;
use App\Support\Request;
use App\Support\Response;

require_once dirname(__DIR__) . '/src/bootstrap.php';

$request = Request::fromGlobals();

if ($request->path === '/' || $request->path === '/docs') {
    Response::html((new DocsController())->html());
    return;
}

$routes = [
    ['GET', '#^/api/health$#', [new PublicController(), 'health']],
    ['GET', '#^/api/public/landing$#', [new PublicController(), 'landing']],

    ['POST', '#^/api/auth/login$#', [new AuthController(), 'login']],
    ['POST', '#^/api/auth/register$#', [new AuthController(), 'register']],
    ['POST', '#^/api/auth/logout$#', [new AuthController(), 'logout']],
    ['GET', '#^/api/auth/me$#', [new AuthController(), 'me']],

    ['GET', '#^/api/dashboard/summary$#', [new DashboardController(), 'summary']],

    ['GET', '#^/api/resources/meta$#', [new ResourceController(), 'meta']],
    ['GET', '#^/api/resources$#', [new ResourceController(), 'index']],
    ['POST', '#^/api/resources$#', [new ResourceController(), 'store']],
    ['GET', '#^/api/resources/(\d+)$#', [new ResourceController(), 'show']],
    ['POST', '#^/api/resources/(\d+)$#', [new ResourceController(), 'update']],
    ['PUT', '#^/api/resources/(\d+)$#', [new ResourceController(), 'update']],
    ['DELETE', '#^/api/resources/(\d+)$#', [new ResourceController(), 'delete']],
    ['POST', '#^/api/resources/(\d+)/submit$#', [new ResourceController(), 'submit']],
    ['POST', '#^/api/resources/(\d+)/favorite$#', [new ResourceController(), 'favorite']],
    ['POST', '#^/api/resources/(\d+)/like$#', [new ResourceController(), 'like']],
    ['GET', '#^/api/resources/(\d+)/download$#', [new ResourceController(), 'download']],

    ['GET', '#^/api/download-logs$#', [new ResourceController(), 'downloads']],
    ['GET', '#^/api/favorites$#', [new ResourceController(), 'favorites']],
    ['GET', '#^/api/reviews/pending$#', [new ResourceController(), 'pending']],
    ['POST', '#^/api/reviews/(\d+)/(approve|reject)$#', [new ResourceController(), 'review']],

    ['GET', '#^/api/categories$#', [new ManagementController(), 'categories']],
    ['POST', '#^/api/categories$#', [new ManagementController(), 'createCategory']],
    ['PUT', '#^/api/categories/(\d+)$#', [new ManagementController(), 'updateCategory']],
    ['DELETE', '#^/api/categories/(\d+)$#', [new ManagementController(), 'deleteCategory']],

    ['GET', '#^/api/tags$#', [new ManagementController(), 'tags']],
    ['POST', '#^/api/tags$#', [new ManagementController(), 'createTag']],
    ['PUT', '#^/api/tags/(\d+)$#', [new ManagementController(), 'updateTag']],
    ['DELETE', '#^/api/tags/(\d+)$#', [new ManagementController(), 'deleteTag']],

    ['GET', '#^/api/announcements$#', [new ManagementController(), 'announcements']],
    ['POST', '#^/api/announcements$#', [new ManagementController(), 'createAnnouncement']],
    ['PUT', '#^/api/announcements/(\d+)$#', [new ManagementController(), 'updateAnnouncement']],
    ['DELETE', '#^/api/announcements/(\d+)$#', [new ManagementController(), 'deleteAnnouncement']],

    ['GET', '#^/api/users$#', [new ManagementController(), 'users']],
    ['POST', '#^/api/users$#', [new ManagementController(), 'createUser']],
    ['PUT', '#^/api/users/(\d+)$#', [new ManagementController(), 'updateUser']],
    ['DELETE', '#^/api/users/(\d+)$#', [new ManagementController(), 'deleteUser']],

    ['GET', '#^/api/profile$#', [new ProfileController(), 'show']],
    ['PUT', '#^/api/profile$#', [new ProfileController(), 'update']],
    ['POST', '#^/api/profile/password$#', [new ProfileController(), 'password']],
];

try {
    foreach ($routes as [$method, $pattern, $handler]) {
        if ($request->method !== $method || !preg_match($pattern, $request->path, $matches)) {
            continue;
        }
        array_shift($matches);
        $args = array_map(
            static fn (string $value): int|string => ctype_digit($value) ? (int) $value : $value,
            $matches
        );
        $reflection = new ReflectionMethod($handler[0], $handler[1]);
        $parameters = $reflection->getParameters();
        if ($parameters !== [] && (string) $parameters[0]->getType() === Request::class) {
            array_unshift($args, $request);
        }
        $result = $handler(...$args);
        if ($result !== null) {
            Response::success($result);
        }
        return;
    }

    Response::fail('接口不存在', 404, 404);
} catch (AppException $exception) {
    Response::fail($exception->getMessage(), $exception->httpStatus(), $exception->codeValue(), $exception->data());
} catch (PDOException $exception) {
    $message = $exception->getCode() === '23000' ? '名称或标识已存在，请换一个再试' : '数据库暂时不可用，请稍后重试';
    Logger::error('database_error', ['message' => $exception->getMessage(), 'path' => $request->path]);
    Response::fail($message, 400, 400);
} catch (Throwable $exception) {
    Logger::error('server_error', ['message' => $exception->getMessage(), 'path' => $request->path]);
    Response::fail('服务器错误，请稍后重试', 500, 500);
}
