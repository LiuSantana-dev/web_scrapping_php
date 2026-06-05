<?php

namespace App\Providers;

use App\Contracts\TicketProviderInterface;
use App\Exceptions\ScrapingException;
use App\Services\HttpClient;
use App\DTO\Ticket;

class VividSeatsProvider implements TicketProviderInterface
{
    private const API_BASE = 'https://www.vividseats.com/hermes/api/v1/listings';

    public function __construct(private HttpClient $httpClient) {}

    /** @return Ticket[] */
    public function getTickets(string $url): array
    {
        $productionId = $this->extractProductionId($url);
        $apiUrl       = $this->buildApiUrl($productionId);

        try {
            $data = $this->httpClient->getJson($apiUrl, $this->headers());
        } catch (ScrapingException $e) {
            throw new ScrapingException(
                "Failed to fetch VividSeats tickets. The request was likely blocked by antibot protection (Akamai).",
                0,
                $e
            );
        } catch (\Throwable $e) {
            throw new ScrapingException(
                "Failed to fetch VividSeats tickets: " . $e->getMessage(),
                0,
                $e
            );
        }

        return $this->parseTickets($data);
    }

    private function extractProductionId(string $url): string
    {
        $path = parse_url($url, PHP_URL_PATH);

        // VividSeats URLs follow the pattern: /event-slug/production/{id}
        if (preg_match('#/production/(\d+)#', $path, $match)) {
            return $match[1];
        }

        // Fallback: last number in path
        preg_match_all('/\d+/', $path, $matches);
        if (!empty($matches[0])) {
            return end($matches[0]);
        }

        throw new \InvalidArgumentException("Cannot extract production ID from URL: $url");
    }

    private function buildApiUrl(string $productionId): string
    {
        return self::API_BASE . '?' . http_build_query([
            'productionId'     => $productionId,
            'includeIpAddress' => 'true',
            'currency'         => 'EUR',
            'localizeCurrency' => 'true',
            'priceGroupId'     => 21,
        ]);
    }

    private function headers(): array
    {
        // VividSeats (Akamai) blocks browser User-Agents without full JS fingerprint.
        // curl/version bypasses the challenge and receives JSON directly.
        $curlVersion = curl_version()['version'];
        return [
            "User-Agent: curl/$curlVersion",
            'Referer: https://www.vividseats.com/',
            'Origin: https://www.vividseats.com',
        ];
    }

    private function parseTickets(array $data): array
    {
        $tickets = $data['tickets'] ?? [];

        return array_map(fn(array $item) => new Ticket(
            section: $item['s']   ?? $item['sectionName'] ?? 'UNKNOWN',
            row:     $item['r']   ?? $item['row']         ?? 'UNKNOWN',
            price:   $this->normalizePrice($item),
        ), $tickets);
    }

    private function normalizePrice(array $item): float
    {
        // localPrices contains the EUR amount when currency=EUR is requested
        if (isset($item['localPrices']['p'])) {
            return round((float) $item['localPrices']['p'], 2);
        }

        return round((float) ($item['p'] ?? $item['allInPricePerTicket'] ?? 0), 2);
    }
}
