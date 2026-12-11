<?php

namespace Chenggx\DouyinDanmu\Laravel;

use Illuminate\Support\ServiceProvider;

final class DouyinDanmuServiceProvider extends ServiceProvider
{
    public function register()
    {
        $this->mergeConfigFrom(
            __DIR__ . '/../../config/laravel/douyin-danmu.php',
            'douyin-danmu'
        );
    }

    public function boot()
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../../config/laravel/douyin-danmu.php'
                    => config_path('douyin-danmu.php'),
            ], 'douyin-danmu');

            $this->commands([ServeCommand::class]);
        }
    }
}
