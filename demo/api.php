<?php

// Mini demo: /api.php?placement=popup&path=/propiedades/casa-1

use Inudev\Announcements\AnnouncementService;

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/DemoAnnouncementRepository.php';
require __DIR__ . '/data.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$placement = isset($_GET['placement']) && is_string($_GET['placement']) ? $_GET['placement'] : 'popup';
$path = isset($_GET['path']) && is_string($_GET['path']) ? $_GET['path'] : '/';
$base = demo_base();

if ($base !== '' && ($path === $base || strpos($path, $base . '/') === 0)) {
    $path = substr($path, strlen($base));
    $path = $path === '' || $path === false ? '/' : $path;
}

$timezone = new DateTimeZone('America/Santiago');
$repository = new DemoAnnouncementRepository(demo_announcements(), $timezone);
$service = new AnnouncementService($repository);
$items = [];

foreach ($service->allForDisplay($placement, $path) as $announcement) {
    $item = $announcement->toArray($base . '/assets/demo-images');

    if ($base !== '' && !empty($item['cta_url']) && strpos($item['cta_url'], '/') === 0
        && strpos($item['cta_url'], '//') !== 0 && strpos($item['cta_url'], $base . '/') !== 0) {
        $item['cta_url'] = $base . $item['cta_url'];
    }

    $items[] = $item;
}

echo json_encode($items, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
