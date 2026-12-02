<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Nombre completo de una persona: al menos un nombre y un apellido, sin apodos sueltos
 * («Juanjo», «Mari», «Cliente», «Prueba»…). Las partículas «de», «del», «la» no cuentan como palabra.
 */
class FullName
{
    protected const PARTICLES = ['de', 'del', 'la', 'las', 'los', 'y', 'san', 'van', 'von', 'da', 'do', 'dos', 'e', 'el'];

    protected const PLACEHOLDERS = ['cliente', 'usuario', 'prueba', 'test', 'demo', 'admin', 'xxx', 'asdf', 'qwerty', 'nombre', 'apellido', 'sin nombre', 'na', 'n/a', 'ninguno'];

    /** Devuelve el motivo si no es un nombre completo, o null si está bien. */
    public static function problem(?string $name): ?string
    {
        $clean = static::normalize($name);

        if ($clean === '') {
            return 'Escriba su nombre completo (nombre y apellido).';
        }

        if (! preg_match("/^[\\p{L}][\\p{L}'’\\.\\- ]+$/u", $clean)) {
            return 'Use solo letras en su nombre (sin números ni símbolos).';
        }

        $lower = mb_strtolower($clean);
        foreach (self::PLACEHOLDERS as $p) {
            if ($lower === $p || Str::startsWith($lower, $p.' ')) {
                return 'Escriba su nombre real completo, como aparece en su documento.';
            }
        }

        $words = array_values(array_filter(explode(' ', $lower), fn ($w) => ! in_array($w, self::PARTICLES, true)));

        if (count($words) < 2) {
            return 'Escriba su nombre y su apellido completos (por ejemplo: Juan José Pérez López). No use apodos.';
        }

        foreach ($words as $w) {
            if (mb_strlen(trim($w, ".'’-")) < 2) {
                return 'Escriba cada nombre y apellido completo, sin iniciales.';
            }
            if (preg_match('/(.)\\1\\1/u', $w)) {
                return 'Revise su nombre: tiene letras repetidas.';
            }
        }

        return null;
    }

    public static function isValid(?string $name): bool
    {
        return static::problem($name) === null;
    }

    /** «  juan   josé PÉREZ » → «Juan José Pérez» */
    public static function normalize(?string $name): string
    {
        $name = trim(preg_replace('/\s+/u', ' ', (string) $name));

        if ($name === '') {
            return '';
        }

        $words = explode(' ', mb_convert_case(mb_strtolower($name), MB_CASE_TITLE, 'UTF-8'));
        foreach ($words as $i => $w) {
            if ($i > 0 && in_array(mb_strtolower($w), self::PARTICLES, true)) {
                $words[$i] = mb_strtolower($w); // «María de los Ángeles»
            }
        }

        return implode(' ', $words);
    }
}
