<?php

namespace App\Services;

use App\Exceptions\ScrapingException;

class HttpClient
{
    public function get(string $url, array $headers = []): string
    {
        $ch = curl_init();

        $defaultHeaders = [
            'Accept: application/json,text/plain,*/*',
            'Accept-Language: en-US,en;q=0.9,es;q=0.8',
        ];

        curl_setopt_array($ch, [
            CURLOPT_URL            => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTPHEADER     => array_merge($defaultHeaders, $headers),
            CURLOPT_TIMEOUT        => 15,
            // SSL disabled for dev/test only
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
        ]);

        $response = curl_exec($ch);

        if ($response === false) {
            $error = curl_error($ch);
            throw new \RuntimeException("HTTP request failed: $error");
        }

        $statusCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        if ($statusCode >= 400) {
            throw new \RuntimeException("HTTP error: $statusCode");
        }

        return $response;
    }

    public function getJson(string $url, array $headers = []): array
    {
        $response = $this->get($url, $headers);

        $data = json_decode($response, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new ScrapingException(
                "Antibot protection detected: response is not valid JSON (likely an HTML challenge page)"
            );
        }

        return $data;
    }
}
