<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Paginator;
use App\Core\Request;
use App\Core\Session;
use App\Repositories\RankingRepository;

class RankingController extends Controller
{
    public const TABS = [
        'power' => 'Top Sức mạnh',
        'task'  => 'Top Nhiệm vụ',
        'topup' => 'Top Nạp thẻ',
        'clan'  => 'Top Bang hội',
    ];

    public function index(): void
    {
        Session::releaseLockIfReadOnly();
        $tab = (string) Request::query('tab', 'power');
        if (!array_key_exists($tab, self::TABS)) {
            $tab = 'power';
        }

        $dungeon = (string) Request::query('dungeon', 'power');
        if (!array_key_exists($dungeon, RankingRepository::DUNGEONS)) {
            $dungeon = 'power';
        }

        $servers = Database::getServers();
        $defaultServerId = !empty($servers) ? (int) $servers[0]['id'] : 1;
        $requestedServerId = (int) Request::query('server', $defaultServerId);
        $selectedServerId = $defaultServerId;
        foreach ($servers as $sv) {
            if ((int) $sv['id'] === $requestedServerId) {
                $selectedServerId = $requestedServerId;
                break;
            }
        }

        $limit   = max(1, (int) config('ranking.limit', 100));
        $perPage = max(1, (int) config('ranking.per_page', 20));
        $page    = max(1, (int) Request::query('page', 1));

        $allRows = match ($tab) {
            'power' => RankingRepository::topPower($selectedServerId, $limit),
            'task'  => RankingRepository::topTask($selectedServerId, $limit),
            'topup' => RankingRepository::topTopup($limit),
            'clan'  => RankingRepository::topClan($selectedServerId, $dungeon, $limit),
        };

        $paginator = new Paginator(count($allRows), $page, $perPage);
        $pageRows  = array_slice($allRows, $paginator->offset(), $paginator->limit());
        $paginator->setItems($pageRows);

        $user        = auth();
        $myAccountId = ($user && !is_admin()) ? (int) ($user['id'] ?? 0) : 0;
        $myClanId    = ($myAccountId > 0 && $tab === 'clan') ? RankingRepository::getMyClanId($selectedServerId, $myAccountId) : -1;
        $myRank      = $myAccountId > 0
            ? RankingRepository::findMyRank($tab, $selectedServerId, $dungeon, $myAccountId, $allRows, $myClanId)
            : null;

        $this->view('ranking/index', [
            'title'            => 'Bảng xếp hạng',
            'tab'              => $tab,
            'tabs'             => self::TABS,
            'dungeon'          => $dungeon,
            'dungeons'         => RankingRepository::DUNGEONS,
            'servers'          => $servers,
            'selectedServerId' => $selectedServerId,
            'myAccountId'      => $myAccountId,
            'myClanId'         => $myClanId,
            'myRank'           => $myRank,
            'paginator'        => $paginator,
            'styles'           => ['css/pages/ranking.css'],
        ]);
    }
}
