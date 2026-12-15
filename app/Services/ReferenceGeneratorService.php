<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\DB;

class ReferenceGeneratorService
{
    /**
     * Generate unique booking reference in the format NZ-YYYY-XXXX
     *
     * @return string
     */
    public function generate(): string
    {
        do {
            $reference = 'NZ-' . date('Y') . '-' . str_pad((string) random_int(1000, 9999), 4, '0', STR_PAD_LEFT);
        } while ($this->exists($reference));

        return $reference;
    }

    /**
     * Alias for generate()
     */
    public function generateBookingReference(): string
    {
        return $this->generate();
    }

    private function exists(string $reference): bool
    {
        return DB::table('bookings')->where('reference_code', $reference)->exists();
    }
}
