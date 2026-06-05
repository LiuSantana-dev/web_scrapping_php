<?php

namespace App\Providers;

use App\Contracts\TicketProviderInterface;
use App\Exceptions\ScrapingException;
use App\Services\HttpClient;
use App\Services\CurrencyConverter;
use App\DTO\Ticket;

class SeatGeekProvider implements TicketProviderInterface
{
    private const API_BASE = 'https://seatgeek.com/api/event_listings_v2';
    private const CLIENT_ID = 'MTY2MnwxMzgzMzIwMTU4'; // ID extracted from https://seatgeek.com website

    public function __construct(
        private HttpClient $httpClient,
        private CurrencyConverter $currencyConverter
    ) {}

    /** @return Ticket[] */
    public function getTickets(string $url): array
    {
        $eventId = $this->extractEventId($url);
        $apiUrl  = $this->buildApiUrl($eventId);

        try {
            $data = $this->httpClient->getJson($apiUrl, $this->headers());
        } catch (\Throwable $e) {
            throw new ScrapingException(
                "Failed to fetch SeatGeek tickets. The request was likely blocked by antibot protection (Datadome).",
                0,
                $e
            );
        }

        return $this->parseListings($data);
    }

    private function extractEventId(string $url): string
    {
        parse_str(parse_url($url, PHP_URL_QUERY) ?? '', $query);

        if (!empty($query['id'])) {
            return $query['id'];
        }

        $path = parse_url($url, PHP_URL_PATH);
        preg_match_all('/\d+/', $path, $matches);

        if (!empty($matches[0])) {
            return end($matches[0]);
        }

        throw new \InvalidArgumentException("Cannot extract event ID from URL: $url");
    }

    private function buildApiUrl(string $eventId): string
    {
        return self::API_BASE . '?' . http_build_query([
            'id'             => $eventId,
            'quantity'       => 1,
            '_include_seats' => 1,
            'client_id'      => self::CLIENT_ID,
        ]);
    }

    private function headers(): array
    {
        return [
            'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36',
            'Referer: https://seatgeek.com/',
            'Origin: https://seatgeek.com',
        ];
    }

    private function parseListings(array $data): array
    {
        $listings = $data['listings'] ?? $data['items'] ?? [];

        return array_map(fn(array $item) => new Ticket(
            section: $item['s']  ?? $item['sf'] ?? 'UNKNOWN',
            row:     $item['r']  ?? $item['rf'] ?? 'UNKNOWN',
            price:   $this->normalizePrice($item),
        ), $listings);
    }

    private function normalizePrice(array $item): float
    {
        // SeatGeek returns prices as integer cents (e.g. 4752 = $47.52)
        $usd = round(($item['pf'] ?? $item['p'] ?? 0) / 100, 2);

        return $this->currencyConverter->convert($usd, 'USD', 'EUR');
    }
}
