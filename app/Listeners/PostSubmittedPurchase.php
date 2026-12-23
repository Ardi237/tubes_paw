<?php

namespace App\Listeners;

use App\Events\PurchaseSubmitted;
use App\Services\PurchasePostingService;

class PostSubmittedPurchase
{
    public function __construct(
        protected PurchasePostingService $purchasePostingService
    ) {}

    public function handle(PurchaseSubmitted $event): void
    {
        $this->purchasePostingService->post($event->purchase);
    }
}
