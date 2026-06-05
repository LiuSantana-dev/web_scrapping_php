<?php

namespace App\DTO;

class Ticket
{
    public function __construct(
        public string $section,
        public string $row,
        public float $price
    ) {}
}