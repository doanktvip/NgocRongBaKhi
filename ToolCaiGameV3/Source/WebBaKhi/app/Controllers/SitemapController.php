<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\FileCache;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Repositories\GuideRepository;
use App\Repositories\PostRepository;

class SitemapController extends Controller
{
    public function index(): void
    {
        Session::releaseLockIfReadOnly();

        $baseUrl = $this->resolveSiteBaseUrl();
        $cacheKey = 'seo_sitemap_xml_' . sha1($baseUrl);

        $xml = (new FileCache())->remember($cacheKey, 600, function () use ($baseUrl): string {
            return $this->buildXml($baseUrl);
        });

        Response::withHeaders([
            'Content-Type'  => 'application/xml; charset=utf-8',
            'Cache-Control' => 'public, max-age=600',
        ]);
        echo is_string($xml) ? $xml : '';
    }

    private function buildXml(string $baseUrl): string
    {
        $urls = [
            ['loc' => $baseUrl . url('/'), 'priority' => '1.0', 'changefreq' => 'daily', 'lastmod' => ''],
            ['loc' => $baseUrl . url('/ranking'), 'priority' => '0.8', 'changefreq' => 'hourly', 'lastmod' => ''],
            ['loc' => $baseUrl . url('/forum'), 'priority' => '0.8', 'changefreq' => 'daily', 'lastmod' => ''],
            ['loc' => $baseUrl . url('/guide'), 'priority' => '0.9', 'changefreq' => 'weekly', 'lastmod' => ''],
            ['loc' => $baseUrl . url('/giftcode'), 'priority' => '0.8', 'changefreq' => 'daily', 'lastmod' => ''],
            ['loc' => $baseUrl . url('/download'), 'priority' => '0.9', 'changefreq' => 'monthly', 'lastmod' => ''],
            ['loc' => $baseUrl . url('/topup'), 'priority' => '0.7', 'changefreq' => 'monthly', 'lastmod' => ''],
        ];

        foreach (GuideRepository::listPublishedSlugsForSitemap(1000) as $g) {
            $urls[] = [
                'loc'        => $baseUrl . url('/guide/' . rawurlencode($g['slug'])),
                'priority'   => '0.8',
                'changefreq' => 'weekly',
                'lastmod'    => $this->formatIsoDate($g['updated_at']),
            ];
        }

        foreach (PostRepository::listPublishedIdsForSitemap(1000) as $p) {
            if ($p['id'] <= 0) {
                continue;
            }
            $urls[] = [
                'loc'        => $baseUrl . url('/forum/' . $p['id']),
                'priority'   => '0.6',
                'changefreq' => 'weekly',
                'lastmod'    => $this->formatIsoDate($p['created_at']),
            ];
        }

        $out = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
        $out .= "<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n";
        foreach ($urls as $u) {
            $out .= "  <url>\n";
            $out .= '    <loc>' . htmlspecialchars($u['loc'], ENT_XML1 | ENT_QUOTES, 'UTF-8') . "</loc>\n";
            if ($u['lastmod'] !== '') {
                $out .= '    <lastmod>' . $u['lastmod'] . "</lastmod>\n";
            }
            $out .= '    <changefreq>' . $u['changefreq'] . "</changefreq>\n";
            $out .= '    <priority>' . $u['priority'] . "</priority>\n";
            $out .= "  </url>\n";
        }
        $out .= "</urlset>\n";

        return $out;
    }

    private function resolveSiteBaseUrl(): string
    {
        $configured = rtrim(trim((string) env('APP_URL', '')), '/');
        if ($configured !== '' && preg_match('#^https?://#i', $configured) === 1) {
            return $configured;
        }
        $scheme = Request::isHttps() ? 'https' : 'http';
        $host = trim((string) Request::header('Host', 'localhost'));
        if ($host === '' || preg_match('/[^a-zA-Z0-9.\-:]/', $host) === 1) {
            $host = 'localhost';
        }
        return $scheme . '://' . $host;
    }

    private function formatIsoDate(string $raw): string
    {
        if ($raw === '') {
            return '';
        }
        $ts = strtotime($raw);
        return $ts !== false ? gmdate('Y-m-d', $ts) : '';
    }
}
