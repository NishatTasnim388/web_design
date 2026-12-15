<?php

namespace App\Support;

/** Small helper for the search boxes. */
class Search
{
    /** The words the user typed: trimmed and not longer than 60 characters ("" when nothing). */
    public static function clean($text): string
    {
        return mb_substr(trim((string) $text), 0, 60);
    }

    /** "%text%" for a LIKE search. The characters % and _ typed by the user are escaped, so they are only letters. */
    public static function like(string $text): string
    {
        return '%'.addcslashes($text, '%_\\').'%';
    }
}
