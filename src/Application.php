<?php

namespace App;

use App\Services\EventDetector;
use App\Services\HttpClient;
use App\Services\ProviderResolver;

class Application
{
    private EventDetector $detector;
    private ProviderResolver $resolver;

    public function __construct(HttpClient $httpClient)
    {
        $this->detector = new EventDetector();
        $this->resolver = new ProviderResolver($httpClient);
    }

    /** @return Ticket[] */
    public function run(string $url): array
    {
        $provider = $this->resolver->resolve(
            $this->detector->detect($url)
        );

        return $provider->getTickets($url);
    }
}
