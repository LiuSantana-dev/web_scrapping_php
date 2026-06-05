<?php

namespace App\Services;

use App\Exceptions\UnsupportedProviderException;

class EventDetector
{
    public function detect(string $url): string
    {
        return match(true) {
            str_contains($url, 'seatgeek.com')   => 'seatgeek',
            str_contains($url, 'vividseats.com') => 'vividseats',
            default => throw new UnsupportedProviderException(
                "No provider found for URL: $url"
            ),
        };
    }
}
