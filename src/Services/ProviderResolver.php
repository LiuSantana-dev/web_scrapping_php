<?php

namespace App\Services;

use App\Contracts\TicketProviderInterface;
use App\Exceptions\UnsupportedProviderException;
use App\Providers\SeatGeekProvider;
use App\Providers\VividSeatsProvider;

class ProviderResolver
{
    public function __construct(private HttpClient $httpClient) {}

    public function resolve(string $provider): TicketProviderInterface
    {
        return match($provider) {
            'seatgeek'   => new SeatGeekProvider($this->httpClient, new CurrencyConverter()),
            'vividseats' => new VividSeatsProvider($this->httpClient),
            default      => throw new UnsupportedProviderException(
                "Unknown provider: $provider"
            ),
        };
    }
}
