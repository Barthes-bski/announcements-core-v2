<?php

// Ejemplo: GET api.php?placement=popup&path=/propiedades/casa-1

use Inudev\Announcements\AnnouncementService;
use Inudev\Announcements\PdoAnnouncementRepository;

require __DIR__ . '/../vendor/autoload.php';

header('Content-Type: application/json; charset=utf-8');

$placement = isset($_GET['placement']) && is_string($_GET['placement']) ? $_GET['placement'] : 'popup';
$path = isset($_GET['path']) && is_string($_GET['path']) ? $_GET['path'] : '/';

$pdo = new PDO(getenv('DB_DSN'), getenv('DB_USER'), getenv('DB_PASSWORD'));
$service = new AnnouncementService(new PdoAnnouncementRepository($pdo));
$items = [];

foreach ($service->allForDisplay($placement, $path) as $announcement) {
    $items[] = $announcement->toArray('/uploads');
}

header('Cache-Control: no-store');
echo json_encode($items);
