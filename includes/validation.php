<?php
// Shared server-side validators. These are the real protection - the browser-side
// filtering in input_filters.php is only a convenience and can be bypassed.

/** Letters (any language) and single/multiple spaces only. No digits, no symbols. */
function is_letters_spaces($value): bool {
    return is_string($value)
        && preg_match('/^[\p{L}\p{M} ]+$/u', $value) === 1   // \p{M} keeps Sinhala/Tamil vowel signs valid
        && preg_match('/\p{L}/u', $value) === 1;              // must contain at least one letter (not just spaces)
}

/** Digits 0-9 only, optional min/max length. */
function is_digits_only($value, int $min = 1, int $max = 255): bool {
    return is_string($value)
        && ctype_digit($value)
        && strlen($value) >= $min
        && strlen($value) <= $max;
}
