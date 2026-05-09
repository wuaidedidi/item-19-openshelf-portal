<?php
declare(strict_types=1);

namespace App\Repositories;

use DateInterval;
use DatePeriod;
use DateTimeImmutable;

final class StatsRepository extends BaseRepository
{
    public function dashboard(array $user): array
    {
        $role = (string) $user['role'];
        $userId = (int) $user['id'];
        $resourceCondition = '1 = 1';
        $downloadCondition = '1 = 1';
        $favoriteCondition = '1 = 1';
        $params = [];

        if ($role === 'visitor') {
            $downloadCondition = 'dl.user_id = :user_id';
            $favoriteCondition = 'f.user_id = :user_id';
            $params['user_id'] = $userId;
        } elseif ($role === 'editor') {
            $resourceCondition = 'r.author_id = :user_id';
            $downloadCondition = 'r.author_id = :user_id';
            $favoriteCondition = 'r.author_id = :user_id';
            $params['user_id'] = $userId;
        }

        $todayDownloads = (int) $this->value(
            'SELECT COUNT(*) FROM download_logs dl JOIN resources r ON r.id = dl.resource_id WHERE DATE(dl.downloaded_at) = CURDATE() AND ' . $downloadCondition,
            $params
        );
        $hotResourceCount = (int) $this->value(
            'SELECT COUNT(*) FROM resources r WHERE r.review_status = "approved" AND (r.download_count + r.favorite_count + r.like_count) >= 6 AND ' . $resourceCondition,
            $params
        );
        $favoriteCount = (int) $this->value(
            'SELECT COUNT(*) FROM favorites f JOIN resources r ON r.id = f.resource_id WHERE ' . $favoriteCondition,
            $params
        );
        $newResourceCount = (int) $this->value(
            'SELECT COUNT(*) FROM resources r WHERE DATE(r.created_at) = CURDATE() AND ' . $resourceCondition,
            $params
        );
        $pendingReviewCount = (int) $this->value("SELECT COUNT(*) FROM resources WHERE review_status = 'pending'");
        $approvedResourceCount = (int) $this->value("SELECT COUNT(*) FROM resources WHERE review_status = 'approved'");

        return [
            'todayDownloads' => $todayDownloads,
            'hotResourceCount' => $hotResourceCount,
            'favoriteCount' => $favoriteCount,
            'newResourceCount' => $newResourceCount,
            'pendingReviewCount' => $pendingReviewCount,
            'approvedResourceCount' => $approvedResourceCount,
            'role' => $role,
        ];
    }

    public function trend(int $days = 7): array
    {
        $days = max(7, min(30, $days));
        $start = (new DateTimeImmutable('today'))->sub(new DateInterval('P' . ($days - 1) . 'D'));
        $end = $start->add(new DateInterval('P' . $days . 'D'));
        $period = new DatePeriod($start, new DateInterval('P1D'), $end);
        $labels = [];
        foreach ($period as $date) {
            $labels[$date->format('Y-m-d')] = [
                'date' => $date->format('Y-m-d'),
                'downloads' => 0,
                'visits' => 0,
            ];
        }

        $downloadRows = $this->all(
            'SELECT DATE(downloaded_at) AS stat_date, COUNT(*) AS total FROM download_logs WHERE downloaded_at >= :start GROUP BY DATE(downloaded_at)',
            ['start' => $start->format('Y-m-d 00:00:00')]
        );
        foreach ($downloadRows as $row) {
            if (isset($labels[$row['stat_date']])) {
                $labels[$row['stat_date']]['downloads'] = (int) $row['total'];
            }
        }

        $visitRows = $this->all(
            'SELECT stat_date, SUM(visit_count) AS total FROM visit_stats WHERE stat_date >= :start GROUP BY stat_date',
            ['start' => $start->format('Y-m-d')]
        );
        foreach ($visitRows as $row) {
            if (isset($labels[$row['stat_date']])) {
                $labels[$row['stat_date']]['visits'] = (int) $row['total'];
            }
        }

        return array_values($labels);
    }

    public function publicLanding(): array
    {
        return [
            'resourceCount' => (int) $this->value("SELECT COUNT(*) FROM resources WHERE review_status = 'approved'"),
            'categoryCount' => (int) $this->value("SELECT COUNT(*) FROM resource_categories WHERE status = 'enabled'"),
            'downloadCount' => (int) $this->value('SELECT COUNT(*) FROM download_logs'),
            'favoriteCount' => (int) $this->value('SELECT COUNT(*) FROM favorites'),
        ];
    }
}
