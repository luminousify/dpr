<?php

namespace App\Providers;

use App\Services\Scheduler\NullWebSocketTransport;
use App\Services\Scheduler\WebSocketTransportInterface;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(WebSocketTransportInterface::class, NullWebSocketTransport::class);
    }

    public function boot(): void
    {
        //
    }
}
