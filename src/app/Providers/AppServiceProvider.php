<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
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
        // 【W10】管理者だけに許す操作に「admin」という名前を付ける（Gate）
        // 「この行の持ち主か」（Policy）とは違い、「この人は何者か」だけで決まる権限
        // ルートでは middleware('can:admin')、Blade では @can('admin') で使う
        Gate::define('admin', fn (User $user) => $user->is_admin);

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
