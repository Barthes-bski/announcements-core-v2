# announcements-core

Avisos con ubicación, vigencia, prioridad y páginas de destino. PHP 7.3 o superior, sin framework.

## Instalación

Crea la tabla con `database/schema.sql` y ejecuta `composer dump-autoload`.

## Registro manual

    INSERT INTO announcements (id, title, content, placement, status, target_pages)
    VALUES (UUID(), 'Oferta', 'Texto del aviso', 'popup', 'published', '["/", "/propiedades/*"]');

## Desde un panel propio o de cualquier framework

    $repository = new PdoAnnouncementRepository($pdo, new DateTimeZone('America/Santiago'));
    $id = $repository->save($datos);             // crear
    $repository->save(['status' => 'archived'], $id); // actualizar

Los errores de validación llegan como `InvalidArgumentException` con un JSON por campo.
El panel debe aportar su propia autenticación y protección CSRF.

## Páginas de destino (`target_pages`)

| Valor | Dónde se muestra |
| --- | --- |
| vacío | todas las páginas |
| `/` | solo la portada |
| `/contacto` | solo esa página |
| `/propiedades/*` | las subpáginas, no `/propiedades` |

Acepta JSON o texto separado por comas o saltos de línea.

## Notas

- `content` se entrega sin filtrar: si tu front lo pinta como HTML, sanitízalo al guardar.

## Imágenes y borrado

Protege estas acciones con la autenticación y el CSRF de tu panel. El formulario
necesita `enctype="multipart/form-data"`.

```php
$storage = new ImageStorage(__DIR__ . '/uploads');       // JPG, PNG, WebP o GIF; máx. 2 MB

$datos['image_path'] = $storage->store($_FILES['image']); // crear con imagen
$id = $repository->save($datos);

$repository->replaceImage($id, $_FILES['image'], $storage); // cambiar imagen
$repository->delete($id);                                   // ocultar (reversible)
$repository->restore($id);
$repository->forceDelete($id, $storage);                    // borrar registro e imagen
```

Si ya creaste la tabla: `ALTER TABLE announcements ADD image_path VARCHAR(255) NULL;`

## Popup

Copia `public/announcements.js` a tu sitio y agrega:

```html
<script src="/announcements.js" data-endpoint="/api.php" defer></script>
```

- Un aviso con imagen y sin texto se muestra como imagen sola; el título es su texto alternativo.
- Muestra un aviso por página: el de mayor prioridad que el visitante no haya cerrado.
- `trigger_delay` está en segundos.
- `exit_intent` en pantallas táctiles se dispara a los 15 segundos.
- `is_dismissible = 0` hace que vuelva a aparecer en cada visita (igual se puede cerrar).
- `content` se muestra como texto plano.

## Licencia

MIT. Debes conservar el aviso de copyright y los créditos al creador original (ver `LICENSE`).
