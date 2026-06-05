# Ticket Analyzer

## Goal

Build a PHP application that receives an event URL and returns available tickets grouped by:

- Section
- Row
- Price

Supported providers:

- VividSeats
- SeatGeek

## Requirements

Input:

```php
$url = "https://...";
```

Output:

```json
[
  {
    "section": "102",
    "row": "15",
    "price": 230.50
  }
]
```

## Technical Constraints

- PHP 8.5.6
- PSR-4 autoloading
- SOLID principles when reasonable
- Clear and maintainable code
- Prefer API/JSON extraction over HTML scraping
- No framework

## Architecture

Application
 ├── EventDetector
 ├── ProviderResolver
 ├── SeatGeekProvider
 ├── VividSeatsProvider
 └── Ticket DTO

## Priority

1. Working solution
2. Clean code
3. Testability
4. Extensibility