<?php

namespace App\Providers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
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
        // 【W9 検証用】ローカル環境のときだけ、1回の画面表示で発行された SQL の本数と中身をログに出す
        // storage/logs/laravel.log に「[SQL] GET /courses : 5本」のように出る
        if ($this->app->environment('local') && ! $this->app->runningInConsole()) {
            DB::enableQueryLog();

            $this->app->terminating(function () {
                $queries = DB::getQueryLog();
                Log::debug(sprintf('[SQL] %s /%s : %d本', request()->method(), request()->path(), count($queries)));
                foreach ($queries as $i => $query) {
                    Log::debug(sprintf('  %d: %s', $i + 1, $query['query']));
                }
            });
        }
    }
}
