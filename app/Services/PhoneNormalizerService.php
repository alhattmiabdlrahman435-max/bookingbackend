<?php

declare(strict_types=1);

namespace App\Services;

class PhoneNormalizerService
{
    /**
     * Normalize phone number to standard international format (E.164 without plus or with standard format).
     * Supports Yemen (967), Saudi Arabia (966), and general international formats.
     *
     * @param string $phone
     * @return string
     */
    public function normalize(string $phone): string
    {
        // Remove spaces, dashes, parentheses, dots
        $cleaned = preg_replace('/[^\d+]/', '', trim($phone));

        if (empty($cleaned)) {
            return '';
        }

        // Remove leading double zeros '00'
        if (str_starts_with($cleaned, '00')) {
            $cleaned = substr($cleaned, 2);
        }

        // Remove leading '+'
        $cleaned = ltrim($cleaned, '+');

        // Handle Yemen local numbers starting with 7 or 07 (9 digits after 967)
        if (preg_match('/^0?([7][0-9]{8})$/', $cleaned, $matches)) {
            return '967' . $matches[1];
        }

        // Handle Saudi local numbers starting with 5 or 05 (9 digits after 966)
        if (preg_match('/^0?([5][0-9]{8})$/', $cleaned, $matches)) {
            return '966' . $matches[1];
        }

        return $cleaned;
    }
}
