# Páginas de destino en el módulo actual

El módulo ya tiene `target_pages` y `matchesPath()`. Para usarlos en todas las ubicaciones:

1. En `AnnouncementForm.php`, quita el `visible()` solo de `target_pages`.
2. En el controlador, acepta la ubicación. Ajusta según tu `getForDisplay()`
   (se asume que con `false` devuelve una colección ordenada y que recibe el enum):

```php
public function active(Request $request)
{
    $placement = AnnouncementPlacement::tryFrom((string) $request->query('placement', 'popup'));

    abort_if($placement === null, 422);

    $path = (string) $request->query('path', '/');

    return response()->json(
        Announcement::getForDisplay($placement, false)
            ->first(fn (Announcement $item) => $item->matchesPath($path))
    );
}
```

3. Crea el componente de front de cada ubicación nueva: hoy solo `popup` se renderiza.
