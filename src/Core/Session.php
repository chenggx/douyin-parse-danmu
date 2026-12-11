<?php

namespace Chenggx\DouyinDanmu\Core;

use GuzzleHttp\Client;
use Workerman\Connection\AsyncTcpConnection;

final class Session
{
    private $options;

    private $onMessage;

    /**
     * @var AsyncTcpConnection|null
     */
    private $connection;

    public function __construct(array $options, callable $onMessage)
    {
        $this->options = Config::normalize($options);
        $this->onMessage = $onMessage;
    }

    public function start(string $liveUrl, callable $onError): void
    {
        try {
            $parsed = parse_url($liveUrl);
            $scheme = isset($parsed['scheme']) ? strtolower($parsed['scheme']) : '';
            $host = isset($parsed['host']) ? strtolower($parsed['host']) : '';
            if (!in_array($scheme, ['http', 'https'], true)
                || !in_array($host, $this->options['allowed_hosts'], true)
            ) {
                $onError('不支持的直播间地址');
                return;
            }

            $http = new Client();
            $response = $http->get($liveUrl, [
                'headers' => $this->pageHeaders(),
                'connect_timeout' => (float) $this->options['connect_timeout'],
                'timeout' => (float) $this->options['request_timeout'],
                'verify' => false,
            ]);

            $ttwid = $this->extractTtwid($response);
            if ($ttwid === '') {
                $onError('未获取到 ttwid');
                return;
            }

            $liveRoomId = $this->extractRoomId((string) $response->getBody());
            if ($liveRoomId === '') {
                $onError('未找到 roomId');
                return;
            }

            $userUniqueId = $this->getUserUniqueId();
            $signature = $this->getSignature($this->getXMsStub([
                'live_id' => '1',
                'aid' => '6383',
                'version_code' => $this->options['version_code'],
                'webcast_sdk_version' => $this->options['webcast_sdk_version'],
                'room_id' => $liveRoomId,
                'sub_room_id' => '',
                'sub_channel_id' => '',
                'did_rule' => '3',
                'user_unique_id' => $userUniqueId,
                'device_platform' => 'web',
                'device_type' => '',
                'ac' => '',
                'identity' => 'audience',
            ]));

            $wsUrl = $this->buildWssUrl([
                'room_id' => $liveRoomId,
                'compress' => 'gzip',
                'version_code' => $this->options['version_code'],
                'webcast_sdk_version' => $this->options['webcast_sdk_version'],
                'live_id' => '1',
                'did_rule' => '3',
                'user_unique_id' => $userUniqueId,
                'identity' => 'audience',
                'signature' => $signature,
            ]);

            $connection = new AsyncTcpConnection(str_replace('wss://', 'ws://', $wsUrl));
            $connection->transport = 'ssl';
            $connection->headers = [
                'cookie' => 'ttwid=' . $ttwid,
                'user-agent' => $this->options['user_agent'],
            ];

            $parser = new MessageParser($this->onMessage);
            $connection->onMessage = function ($con, $data) use ($parser) {
                $parser->onMessage($data, function ($ack) use ($con) {
                    $con->send($ack);
                });
            };
            $connection->onError = function ($connection, $code, $message) use ($onError) {
                $onError('上游连接错误: ' . $message);
                $this->close();
            };

            $this->connection = $connection;
            $connection->connect();
        } catch (\Throwable $e) {
            $onError($e->getMessage());
            $this->close();
        }
    }

    public function close(): void
    {
        if ($this->connection !== null) {
            $this->connection->close();
            $this->connection = null;
        }
    }

    private function pageHeaders(): array
    {
        $headers = [
            'accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,image/webp,image/apng,*/*;q=0.8,application/signed-exchange;v=b3;q=0.7',
            'accept-language' => 'zh-CN,zh;q=0.9,en;q=0.8,en-GB;q=0.7,en-US;q=0.6',
            'user-agent' => $this->options['user_agent'],
        ];
        if ($this->options['cookie'] !== '') {
            $headers['cookie'] = $this->options['cookie'];
        }

        return $headers;
    }

    private function extractTtwid($response): string
    {
        foreach ($response->getHeader('Set-Cookie') as $cookie) {
            if (preg_match('/ttwid=([^;]+)/', $cookie, $matches)) {
                return $matches[1];
            }
        }

        return '';
    }

    private function extractRoomId(string $html): string
    {
        if (preg_match('/roomId\\\\":\\\\"(\d+)\\\\"/', $html, $matches)) {
            return $matches[1];
        }

        return '';
    }

    private function getUserUniqueId(): string
    {
        // 原实现使用 mt_rand(7300000000000000000, 7999999999999999999)，在 32 位 PHP 下会溢出。
        $id = '7' . mt_rand(3, 9);
        for ($i = 0; $i < 17; $i++) {
            $id .= mt_rand(0, 9);
        }

        return $id;
    }

    private function getXMsStub(array $params): string
    {
        $sigParams = implode(',', array_map(function ($key, $value) {
            return $key . '=' . $value;
        }, array_keys($params), $params));

        return md5($sigParams);
    }

    private function getSignature(string $xMsStub): string
    {
        $client = new Client();
        $response = $client->post($this->options['signature_url'], [
            'body' => $xMsStub,
            'headers' => [
                'Content-Type' => 'text/plain; charset=utf-8',
            ],
            'connect_timeout' => (float) $this->options['connect_timeout'],
            'timeout' => (float) $this->options['request_timeout'],
        ]);

        $signature = trim((string) $response->getBody());
        if ($signature === '') {
            throw new \RuntimeException('签名服务返回空结果');
        }

        return $signature;
    }

    private function buildWssUrl(array $params): string
    {
        $params['aid'] = '6383';
        $params['device_platform'] = 'web';
        $params['browser_language'] = 'zh-CN';
        $params['browser_platform'] = 'Win32';

        $userAgent = $this->options['user_agent'];
        $userAgentParts = explode('/', $userAgent);
        $params['browser_name'] = explode(' ', $userAgentParts[0])[0];
        $params['browser_version'] = substr(
            $userAgent,
            strpos($userAgent, $params['browser_name']) + strlen($params['browser_name']) + 1
        );

        return 'wss://webcast5-ws-web-lf.douyin.com/webcast/im/push/v2/?' . http_build_query($params);
    }
}
