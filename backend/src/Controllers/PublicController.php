<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\AnnouncementRepository;
use App\Repositories\ResourceRepository;
use App\Repositories\StatsRepository;

final class PublicController
{
    public function landing(): array
    {
        return [
            'metrics' => (new StatsRepository())->publicLanding(),
            'announcement' => (new AnnouncementRepository())->activeOne(),
            'hotResources' => (new ResourceRepository())->topResources(3),
            'latestResources' => (new ResourceRepository())->latestApproved(3),
        ];
    }

    public function health(): array
    {
        return [
            'status' => 'ok',
            'service' => 'open-template-resource-portal',
            'time' => date('c'),
        ];
    }
}

