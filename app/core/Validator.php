<?php
/** Server-side validation helpers. Each returns an error string or null. */
final class Validator
{
    public static function username(string $v): ?string
    {
        if (!preg_match('/^[A-Za-z0-9_]{3,24}$/', $v)) {
            return 'Username must be 3–24 characters: letters, numbers or underscore.';
        }
        return null;
    }

    public static function email(string $v): ?string
    {
        if (strlen($v) > 100 || !filter_var($v, FILTER_VALIDATE_EMAIL)) {
            return 'Enter a valid email address.';
        }
        return null;
    }

    public static function password(string $v): ?string
    {
        if (strlen($v) < 8 || !preg_match('/[A-Za-z]/', $v) || !preg_match('/\d/', $v)) {
            return 'Password must be at least 8 characters and contain a letter and a number.';
        }
        return null;
    }

    public static function team(string $v, string $label): ?string
    {
        $len = mb_strlen($v);
        return ($len < 2 || $len > 50) ? "$label must be 2–50 characters." : null;
    }

    public static function dateTime(string $v): ?string
    {
        $v = str_replace('T', ' ', $v);
        $d = DateTime::createFromFormat('Y-m-d H:i', substr($v, 0, 16));
        return ($d && $d->format('Y-m-d H:i') === substr($v, 0, 16)) ? null : 'Enter a valid date and time.';
    }

    /** Normalises a datetime-local value to MySQL DATETIME. */
    public static function toDateTime(string $v): string
    {
        return substr(str_replace('T', ' ', $v), 0, 16) . ':00';
    }

    public static function score(string $v, string $label): ?string
    {
        return (!ctype_digit($v) || (int) $v > 99) ? "$label must be a whole number from 0 to 99." : null;
    }
}
