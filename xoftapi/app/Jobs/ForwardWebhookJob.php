<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;

class ForwardWebhookJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(
        public string $webhookUrl,
        public array $payload
    ) {}

    public function handle(): void
    {
        Http::timeout(10)->post($this->webhookUrl, $this->payload);
    }
}
