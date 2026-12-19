<?php

declare(strict_types=1);

namespace App\Kernel\Subscription\Providers;

use App\Kernel\Subscription\Domain\Contracts\BillingProviderInterface;
use App\Kernel\Subscription\Infrastructure\Providers\HmacBillingProvider;
use Illuminate\Support\ServiceProvider;

final class SubscriptionServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(BillingProviderInterface::class, static function (): BillingProviderInterface {
            $secret = config('services.billing.webhook_secret', '');

            return new HmacBillingProvider(is_string($secret) ? $secret : '');
        });
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../Presentation/Http/Routes/api.php');
    }
}
