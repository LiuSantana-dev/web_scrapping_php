<?php

require __DIR__ . '/../../vendor/autoload.php';
require __DIR__ . '/../TestHelpers.php';

use App\Providers\SeatGeekProvider;
use App\Services\CurrencyConverter;
use App\DTO\Ticket;
use Tests\FakeHttpClient;
use function Tests\expect;

$fixturePath = __DIR__ . '/../fixtures/event_listings_v2.json';
$fixture     = json_decode(file_get_contents($fixturePath), true);
$provider    = new SeatGeekProvider(new FakeHttpClient($fixture), new CurrencyConverter());

// ---------------------------------------------------------------------------
// Test 1: Returns an array of Ticket instances
// ---------------------------------------------------------------------------
$tickets = $provider->getTickets('https://seatgeek.com/bad-bunny-tickets/5318008');

expect(is_array($tickets),             'Result is an array');
expect(count($tickets) > 0,           'Result is not empty');
expect($tickets[0] instanceof Ticket, 'Items are Ticket instances');

// ---------------------------------------------------------------------------
// Test 2: First ticket values — pf=1361.82 → USD 13.62 → EUR 12.53 (×0.92)
// ---------------------------------------------------------------------------
$first = $tickets[0];

expect($first->section === '213',  'First ticket section is "213"',                    "Got '{$first->section}'");
expect($first->row     === '15',   'First ticket row is "15"',                         "Got '{$first->row}'");
expect($first->price   === 12.53,  'First ticket price is 12.53 EUR (pf/100 × 0.92)', "Got {$first->price}");

// ---------------------------------------------------------------------------
// Test 3: All tickets have valid section, row and price
// ---------------------------------------------------------------------------
$invalid = array_filter($tickets, fn(Ticket $t) => $t->section === '' || $t->row === '' || $t->price < 0);
expect(count($invalid) === 0, 'All tickets have valid section, row and price', count($invalid) . ' invalid');

// ---------------------------------------------------------------------------
// Test 4: ID extracted from URL path
// ---------------------------------------------------------------------------
expect(is_array($provider->getTickets('https://seatgeek.com/bad-bunny-tickets/5318008')),
    'Accepts URL with event ID in path');

// ---------------------------------------------------------------------------
// Test 5: ID extracted from query param
// ---------------------------------------------------------------------------
expect(is_array($provider->getTickets('https://seatgeek.com/event?id=5318008')),
    'Accepts URL with event ID in query string');

// ---------------------------------------------------------------------------
// Test 6: Invalid URL throws
// ---------------------------------------------------------------------------
try {
    $provider->getTickets('https://seatgeek.com/no-id-here');
    \Tests\fail('Invalid URL should throw', 'No exception was thrown');
} catch (\InvalidArgumentException) {
    \Tests\pass('Invalid URL throws InvalidArgumentException');
}

echo "\nTotal tickets parsed: " . count($tickets) . "\n";
echo sprintf("Sample — Section: %s | Row: %s | Price: €%.2f\n", $first->section, $first->row, $first->price);
