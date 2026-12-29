<?php

namespace Inudev\Announcements;

final class PathMatcher
{
    /**
     * Sin patrones, el aviso se muestra en todas las páginas.
     *
     * @param string[] $patterns
     */
    public static function matches(array $patterns, string $path): bool
    {
        if ($patterns === []) {
            return true;
        }

        $path = self::normalize($path);

        foreach ($patterns as $pattern) {
            $regex = str_replace('\*', '.*', preg_quote(self::normalize($pattern), '#'));

            if (preg_match('#^' . $regex . '\z#u', $path) === 1) {
                return true;
            }
        }

        return false;
    }

    /** Acepta URL completa o ruta y devuelve siempre "/ruta", sin query ni barra final. */
    public static function normalize(string $value): string
    {
        $value = trim($value);

        if (preg_match('#^https?://#i', $value) === 1) {
            $value = (string) parse_url($value, PHP_URL_PATH);
        }

        $value = rawurldecode((string) preg_replace('/[?#].*$/s', '', $value));

        return '/' . trim($value, '/');
    }

    /**
     * Acepta un arreglo, JSON, o texto separado por comas o saltos de línea.
     *
     * @param mixed $value
     * @return string[]
     */
    public static function parse($value): array
    {
        if (is_string($value)) {
            $decoded = json_decode($value, true);
            $value = is_array($decoded) ? $decoded : preg_split('/[\r\n,]+/', $value);
        }

        if (!is_array($value)) {
            return [];
        }

        $patterns = [];

        foreach ($value as $item) {
            if (is_string($item) && trim($item) !== '') {
                $patterns[] = trim($item);
            }
        }

        return $patterns;
    }
}
