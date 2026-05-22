<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Contracts\ESignatureInterface;
use App\Services\DocuSign\DocuSignService;
class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
        $this->app->bind(ESignatureInterface::class, DocuSignService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
