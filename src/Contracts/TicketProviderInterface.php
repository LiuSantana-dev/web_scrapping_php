<?php

namespace App\Contracts;

interface TicketProviderInterface
{
    /** @return \App\DTO\Ticket[] */
    public function getTickets(string $url): array;
}
