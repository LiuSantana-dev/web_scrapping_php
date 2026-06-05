<?php

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/TestHelpers.php';

use App\Services\EventDetector;
use App\Exceptions\UnsupportedProviderException;
use function Tests\expect;

$detector = new EventDetector();

// ---------------------------------------------------------------------------
// Test 1: Detects SeatGeek
// ---------------------------------------------------------------------------
expect(
    $detector->detect('https://seatgeek.com/taylor-swift-tickets/concert/6109452') === 'seatgeek',
    'Detects seatgeek from seatgeek.com URL'
);

// ---------------------------------------------------------------------------
// Test 2: Detects VividSeats
// ---------------------------------------------------------------------------
expect(
    $detector->detect('https://www.vividseats.com/world-cup-tickets/production/5080436') === 'vividseats',
    'Detects vividseats from vividseats.com URL'
);

// ---------------------------------------------------------------------------
// Test 3: Unsupported provider throws UnsupportedProviderException
// ---------------------------------------------------------------------------
try {
    $detector->detect('https://www.ticketmaster.com/event/12345');
    \Tests\fail('Unknown URL should throw', 'No exception was thrown');
} catch (UnsupportedProviderException) {
    \Tests\pass('Unknown URL throws UnsupportedProviderException');
}

// ---------------------------------------------------------------------------
// Test 4: URL with extra query params still detected correctly
// ---------------------------------------------------------------------------
expect(
    $detector->detect('https://seatgeek.com/event?id=123&quantity=2') === 'seatgeek',
    'Detects seatgeek with query params in URL'
);
expect(
    $detector->detect('https://www.vividseats.com/production/5045935?quantity=1') === 'vividseats',
    'Detects vividseats with query params in URL'
);
