<?php

namespace Tests;

use App\Services\HttpClient;

class FakeHttpClient extends HttpClient
{
    public function __construct(private readonly array $data) {}

    public function getJson(string $url, array $headers = []): array
    {
        return $this->data;
    }
}

function pass(string $label): void
{
    echo "[PASS] $label\n";
}

function fail(string $label, string $detail): void
{
    echo "[FAIL] $label — $detail\n";
}

function expect(bool $condition, string $label, string $detail = ''): void
{
    $condition ? pass($label) : fail($label, $detail);
}
