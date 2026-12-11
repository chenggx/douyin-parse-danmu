<?php

return [
    'listen' => env('DOUYIN_DANMU_LISTEN', 'websocket://0.0.0.0:4200'),
    'count' => (int) env('DOUYIN_DANMU_COUNT', 1),
    'signature_url' => env('DOUYIN_DANMU_SIGNATURE_URL', 'http://127.0.0.1:3010/signature'),
    'cookie' => env('DOUYIN_DANMU_COOKIE', ''),
    'user_agent' => env('DOUYIN_DANMU_USER_AGENT', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36 Edg/126.0.0.0'),
    'version_code' => 180800,
    'webcast_sdk_version' => '1.0.14-beta.0',
    'allowed_hosts' => ['live.douyin.com'],
    'connect_timeout' => 10,
    'request_timeout' => 15,
];
