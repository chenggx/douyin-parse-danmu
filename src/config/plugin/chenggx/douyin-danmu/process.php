<?php

$app = require __DIR__ . '/app.php';

return [
    'douyin-danmu' => [
        'handler' => \Chenggx\DouyinDanmu\Core\Server::class,
        'listen' => $app['listen'],
        'count' => $app['count'] ?? 1,
        'reloadable' => true,
        'constructor' => [$app],
    ],
];
