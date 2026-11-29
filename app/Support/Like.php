<?php

namespace App\Support;

/** Escapes LIKE wildcards portably (MySQL, MariaDB, SQLite) using "!" as the ESCAPE character. */
class Like
{
    public static function contains(string $term): string
    {
        return '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], trim($term)).'%';
    }

    public static function startsWith(string $term): string
    {
        return str_replace(['!', '%', '_'], ['!!', '!%', '!_'], trim($term)).'%';
    }
}
