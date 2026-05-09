<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\AnnouncementRepository;
use App\Repositories\ResourceRepository;
use App\Repositories\StatsRepository;
use App\Support\Auth;
use App\Support\Request;

final class DashboardController
{
    public function summary(Request $request): array
    {
        $user = Auth::requireUser();
        $stats = new StatsRepository();
        $resources = new ResourceRepository();
        $announcements = new AnnouncementRepository();

        return [
            'metrics' => $stats->dashboard($user),
            'trend' => $stats->trend((int) ($request->input('days', 7))),
            'hotResources' => $resources->topResources(6, (int) $user['id']),
            'latestResources' => $resources->latestApproved(4, (int) $user['id']),
            'announcements' => $announcements->publishedList(4),
        ];
    }
}

