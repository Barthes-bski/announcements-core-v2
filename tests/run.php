<?php

// php tests/run.php  (requiere pdo_sqlite; no necesita PHPUnit)

use Inudev\Announcements\AnnouncementService;
use Inudev\Announcements\PathMatcher;
use Inudev\Announcements\PdoAnnouncementRepository;

spl_autoload_register(function ($class) {
    require __DIR__ . '/../src/' . substr($class, strlen('Inudev\\Announcements\\')) . '.php';
});

function check(bool $condition, string $name)
{
    echo ($condition ? 'OK    ' : 'FALLA ') . $name . PHP_EOL;

    if (!$condition) {
        exit(1);
    }
}

check(PathMatcher::matches([], '/x'), 'sin patrones aplica a todo');
check(PathMatcher::matches(['/propiedades/*'], '/propiedades/a?utm=1'), 'comodín y query');
check(!PathMatcher::matches(['/propiedades/*'], '/propiedades'), 'comodín no incluye la raíz');
check(PathMatcher::matches(['contacto/'], 'https://sitio.cl/contacto'), 'normaliza barras y URL');
check(!PathMatcher::matches(['/'], '/contacto'), 'solo portada');

$pdo = new PDO('sqlite::memory:');
$sql = file_get_contents(__DIR__ . '/../database/schema.sql');
$pdo->exec(preg_replace('/,\s*INDEX announcements_display[^\n]*/', '', $sql));

$repository = new PdoAnnouncementRepository($pdo);
$service = new AnnouncementService($repository);

$id = $repository->save(['title' => 'Portada', 'status' => 'published', 'target_pages' => "/\n/inicio"]);
check($service->forDisplay('popup', '/')->toArray()['id'] === $id, 'muestra en la página elegida');
check($service->forDisplay('popup', '/otra') === null, 'no muestra en otra página');

$repository->save(['ends_at' => '2000-01-01 00:00:00'], $id);
check($service->forDisplay('popup', '/') === null, 'respeta la vigencia');

$pdo->exec("INSERT INTO announcements (id, title, status) VALUES ('manual', 'Manual', 'published')");
check($service->forDisplay('popup', '/otra')->toArray()['id'] === 'manual', 'registro manual mínimo');

try {
    $repository->save(['title' => 'X', 'cta_url' => 'javascript:alert(1)']);
    check(false, 'rechaza URL peligrosa');
} catch (InvalidArgumentException $e) {
    check(true, 'rechaza URL peligrosa');
}

$directory = sys_get_temp_dir() . '/ann-' . bin2hex(random_bytes(4));
$storage = new Inudev\Announcements\ImageStorage($directory, 2097152, 'rename');

function upload(string $bytes): array
{
    $tmp = tempnam(sys_get_temp_dir(), 'up');
    file_put_contents($tmp, $bytes);

    return ['tmp_name' => $tmp, 'error' => UPLOAD_ERR_OK];
}

$png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

try {
    $storage->store(upload('<?php echo 1;'));
    check(false, 'rechaza archivo que no es imagen');
} catch (InvalidArgumentException $e) {
    check(true, 'rechaza archivo que no es imagen');
}

$id = $repository->save(['title' => 'Feliz Navidad', 'status' => 'published', 'priority' => 10, 'image_path' => $storage->store(upload($png))]);
$first = $repository->find($id)['image_path'];
check($service->forDisplay('popup', '/')->toArray()['image_url'] === '/uploads/' . $first, 'entrega la imagen');

$second = $repository->replaceImage($id, upload($png), $storage);
check(!is_file("$directory/$first") && is_file("$directory/$second"), 'reemplaza la imagen');

$repository->delete($id);
check($service->forDisplay('popup', '/')->toArray()['id'] !== $id, 'borrado reversible oculta');
$repository->restore($id);
check($service->forDisplay('popup', '/')->toArray()['id'] === $id, 'restaura');
$repository->forceDelete($id, $storage);
check(!is_file("$directory/$second"), 'borrado definitivo elimina la imagen');
