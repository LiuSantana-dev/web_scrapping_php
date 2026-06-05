# Ticket Analyzer

PHP CLI application that receives an event URL and returns available tickets grouped by section, row and price.

Supported providers: **VividSeats** and **SeatGeek**.

---

## Requirements

- PHP 8.1+
- Composer

---

## Installation

```bash
composer install
```

---

## Usage

```bash
php public/index.php "<event-url>"
```

**VividSeats example**
```bash
php public/index.php "https://www.vividseats.com/world-cup-soccer-tickets-bmo-field-6-12-2026--sports-soccer/production/5080436"
```

**SeatGeek example**
```bash
php public/index.php "https://seatgeek.com/taylor-swift-tickets/toronto-canada-rogers-centre-2024-11-15-7-pm/concert/6109452"
```

> **Note:** URLs must point to active events with available tickets. Passing a URL for a past or sold-out event will return an HTTP error from the provider.

**Output**
```
Section: 227 | Row: 20 | Price: €499.20
Section: 206 | Row: 35 | Price: €498.39
...
```

All prices are returned in **EUR**.

---

## Running tests

Tests use real JSON fixtures and bypass HTTP calls — no network required.

```bash
php tests/providers/test_seatgeek.php
php tests/providers/test_vividseats.php
php tests/test_event_detector.php
```

---

## Project structure

```
src/
├── Application.php              # Entry orchestrator
├── Contracts/
│   └── TicketProviderInterface.php
├── DTO/
│   └── Ticket.php               # section, row, price
├── Exceptions/
│   ├── ScrapingException.php
│   └── UnsupportedProviderException.php
├── Providers/
│   ├── SeatGeekProvider.php
│   └── VividSeatsProvider.php
└── Services/
    ├── CurrencyConverter.php    # Fixed USD→EUR rate
    ├── EventDetector.php        # Detects provider from URL
    ├── HttpClient.php           # cURL wrapper
    └── ProviderResolver.php     # Instantiates the right provider

tests/
├── fixtures/
│   ├── event_listings_v2.json   # SeatGeek real API response
│   └── vividseats_listings.json # VividSeats real API response
├── providers/
│   ├── test_seatgeek.php
│   └── test_vividseats.php
├── test_event_detector.php
└── TestHelpers.php
```

---

## Provider notes

### SeatGeek — Datadome (antibot)

SeatGeek protects its API with **Datadome**, a JS challenge that blocks direct requests. Any request — regardless of headers — returns an HTML challenge page instead of JSON. The application detects this and throws a `ScrapingException` with a descriptive message.

Internal endpoint used:
```
GET https://seatgeek.com/api/event_listings_v2?id={eventId}&quantity=1&_include_seats=1&client_id=...
```

Prices come in USD (scaled integer cents) and are converted to EUR using a fixed rate. For real-time precision, replace `CurrencyConverter` with a call to [open.er-api.com](https://open.er-api.com/v6/latest/USD).

### VividSeats — Akamai Bot Manager (antibot)

VividSeats uses **Akamai Bot Manager**. Unlike Datadome, it returns **HTTP 200** with an HTML challenge page (not a 403), making it easy to miss. The key finding during development:

- `User-Agent: Mozilla/5.0 Chrome/...` → HTML challenge page ✗
- `User-Agent: curl/{version}` → JSON response ✓

Akamai blocks browser User-Agents that lack a complete browser fingerprint (TLS fingerprint, JS execution, session cookies). Curl-based clients are treated as legitimate non-browser tools and pass through.

The provider sets `User-Agent: curl/{version}` explicitly. Prices are requested directly in EUR via `currency=EUR&localizeCurrency=true` — no client-side conversion needed.

Internal endpoint used:
```
GET https://www.vividseats.com/hermes/api/v1/listings?productionId={id}&currency=EUR&localizeCurrency=true&...
```

