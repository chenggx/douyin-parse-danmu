<?php

namespace Chenggx\DouyinDanmu\ThinkPHP;

use think\Service;

final class DouyinDanmuService extends Service
{
    public function register()
    {
        if (null === $this->app->config->get('douyin-danmu')) {
            $this->app->config->load(
                __DIR__ . '/../../config/thinkphp/douyin-danmu.php',
                'douyin-danmu'
            );
        }

        $this->commands(ServeCommand::class);
    }
}
