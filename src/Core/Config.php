<?php

namespace Chenggx\DouyinDanmu\Core;

use InvalidArgumentException;

final class Config
{
    public static function defaults(): array
    {
        return [
            'listen' => 'websocket://0.0.0.0:4200',
            'count' => 1,
            'signature_url' => 'http://127.0.0.1:3010/signature',
            'cookie' => '',
            'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36 Edg/126.0.0.0',
            'version_code' => 180800,
            'webcast_sdk_version' => '1.0.14-beta.0',
            'allowed_hosts' => ['live.douyin.com'],
            'connect_timeout' => 10,
            'request_timeout' => 15,
            'pid_file' => null,
            'log_file' => null,
            'stdout_file' => null,
            'status_file' => null,
        ];
    }

    public static function normalize(array $config): array
    {
        $config = array_merge(self::defaults(), $config);

        $hosts = $config['allowed_hosts'];
        if (is_string($hosts)) {
            $hosts = explode(',', $hosts);
        }
        $config['allowed_hosts'] = [];
        foreach ((array) $hosts as $host) {
            $host = strtolower(trim((string) $host));
            if ($host !== '') {
                $config['allowed_hosts'][] = $host;
            }
        }

        if (!is_string($config['listen']) || strpos($config['listen'], 'websocket://') !== 0) {
            throw new InvalidArgumentException('listen 必须以 websocket:// 开头');
        }

        $signatureUrl = $config['signature_url'];
        $scheme = is_string($signatureUrl) ? parse_url($signatureUrl, PHP_URL_SCHEME) : null;
        if (!is_string($signatureUrl)
            || filter_var($signatureUrl, FILTER_VALIDATE_URL) === false
            || !in_array(strtolower((string) $scheme), ['http', 'https'], true)
        ) {
            throw new InvalidArgumentException('signature_url 必须是 http/https URL');
        }

        return $config;
    }
}
