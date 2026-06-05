<?php

require __DIR__ . '/../../vendor/autoload.php';
require __DIR__ . '/../TestHelpers.php';

use App\Providers\VividSeatsProvider;
use App\DTO\Ticket;
use Tests\FakeHttpClient;
use function Tests\expect;

$fixturePath = __DIR__ . '/../fixtures/vividseats_listings.json';
$fixture     = json_decode(file_get_contents($fixturePath), true);
$provider    = new VividSeatsProvider(new FakeHttpClient($fixture));

// ---------------------------------------------------------------------------
// Test 1: Returns an array of Ticket instances
// ---------------------------------------------------------------------------
$tickets = $provider->getTickets('https://www.vividseats.com/world-cup-tickets/production/5080436?quantity=1');

expect(is_array($tickets),            'Result is an array');
expect(count($tickets) === 3,         'Returns 3 tickets from fixture');
expect($tickets[0] instanceof Ticket, 'Items are Ticket instances');

// ---------------------------------------------------------------------------
// Test 2: First ticket values — EUR from localPrices
// ---------------------------------------------------------------------------
$first = $tickets[0];

expect($first->section === '206',   'First ticket section is "206"',               "Got '{$first->section}'");
expect($first->row     === '35',    'First ticket row is "35"',                    "Got '{$first->row}'");
expect($first->price   === 498.39,  'First ticket price is 498.39 EUR (localPrices)', "Got {$first->price}");

// ---------------------------------------------------------------------------
// Test 3: All tickets have valid section, row and price
// ---------------------------------------------------------------------------
$invalid = array_filter($tickets, fn(Ticket $t) => $t->section === '' || $t->row === '' || $t->price <= 0);
expect(count($invalid) === 0, 'All tickets have valid section, row and price', count($invalid) . ' invalid');

// ---------------------------------------------------------------------------
// Test 4: Production ID extracted from /production/{id} path
// ---------------------------------------------------------------------------
expect(is_array($provider->getTickets('https://www.vividseats.com/world-cup-tickets/production/5080436?quantity=1')),
    'Accepts URL with /production/{id} path');

// ---------------------------------------------------------------------------
// Test 5: Invalid URL throws
// ---------------------------------------------------------------------------
try {
    $provider->getTickets('https://www.vividseats.com/no-id-here');
    \Tests\fail('Invalid URL should throw', 'No exception was thrown');
} catch (\InvalidArgumentException) {
    \Tests\pass('Invalid URL throws InvalidArgumentException');
}

echo "\nTotal tickets parsed: " . count($tickets) . "\n";
echo sprintf("Sample — Section: %s | Row: %s | Price: €%.2f\n", $first->section, $first->row, $first->price);
