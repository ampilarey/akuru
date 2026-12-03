<?php

namespace App\Domains\Website\Support;

/**
 * A public listing's filters, read as the controllers read them from the
 * request (NEXT_WORK_PLAN H6b moved the listings into Actions): `filled`
 * mirrors `Request::filled()` — present, and not a blank string — and
 * `get` mirrors `Request::get()` with its default.
 */
final class ListingInput
{
    /** @param  array<string, mixed>  $input */
    public function __construct(private array $input) {}

    public function filled(string $key): bool
    {
        if (! array_key_exists($key, $this->input) || $this->input[$key] === null) {
            return false;
        }
        $value = $this->input[$key];

        return is_bool($value) || is_array($value) || trim((string) $value) !== '';
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return array_key_exists($key, $this->input) ? $this->input[$key] : $default;
    }
}
