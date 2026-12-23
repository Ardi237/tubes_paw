<?php

namespace App\Listeners;

use App\Events\SaleSubmitted;
use App\Services\SalesPostingService;

class PostSubmittedSale
{
    public function __construct(
        protected SalesPostingService $salesPostingService
    ) {}

    public function handle(SaleSubmitted $event): void
    {
        $this->salesPostingService->post($event->sale);
    }
}
