<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\BorrowRequest;
use App\Models\BorrowRequestItem;
use App\Models\Item;
use App\Models\Location;
use App\Models\ReturnRecord;
use App\Models\StockMovement;
use App\Policies\BorrowRequestItemPolicy;
use App\Policies\BorrowRequestPolicy;
use App\Policies\CategoryPolicy;
use App\Policies\ItemPolicy;
use App\Policies\LocationPolicy;
use App\Policies\ReturnRecordPolicy;
use App\Policies\StockMovementPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Item::class, ItemPolicy::class);
        Gate::policy(Category::class, CategoryPolicy::class);
        Gate::policy(Location::class, LocationPolicy::class);
        Gate::policy(StockMovement::class, StockMovementPolicy::class);
        Gate::policy(BorrowRequest::class, BorrowRequestPolicy::class);
        Gate::policy(BorrowRequestItem::class, BorrowRequestItemPolicy::class);
        Gate::policy(ReturnRecord::class, ReturnRecordPolicy::class);
    }
}
