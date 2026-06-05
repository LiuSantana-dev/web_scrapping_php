<?php

require __DIR__ . '/../vendor/autoload.php';

use App\Application;
use App\Services\HttpClient;
use App\Exceptions\ScrapingException;
use App\Exceptions\UnsupportedProviderException;

$url = $argv[1] ?? null;

if (!$url) {
    echo "Usage: php public/index.php <url>\n";
    exit(1);
}

try {
    $tickets = (new Application(new HttpClient()))->run($url);
} catch (UnsupportedProviderException $e) {
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
} catch (ScrapingException $e) {
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}

if (empty($tickets)) {
    echo "No tickets found.\n";
    exit(0);
}

foreach ($tickets as $ticket) {
    echo sprintf(
        "Section: %s | Row: %s | Price: €%.2f\n",
        $ticket->section,
        $ticket->row,
        $ticket->price
    );
}
