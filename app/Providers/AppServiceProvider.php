<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Models\CounsellingRequest;
use App\Observers\CounsellingRequestObserver;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        CounsellingRequest::observe(CounsellingRequestObserver::class);
    }
}
