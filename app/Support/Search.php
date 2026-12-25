<?php

namespace App\Support;

/** Small helper for the search boxes. */
class Search
{
    /** The words the user typed: trimmed and not longer than 60 characters ("" when nothing, or a list like ?q[]=x). */
    public static function clean($text): string
    {
        return is_string($text) ? mb_substr(trim($text), 0, 60) : '';
    }

    /** "%text%" for a LIKE search. The characters % and _ typed by the user are escaped, so they are only letters. */
    public static function like(string $text): string
    {
        return '%'.addcslashes($text, '%_\\').'%';
    }
}
