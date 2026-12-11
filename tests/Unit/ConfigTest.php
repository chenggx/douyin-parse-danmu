<?php

namespace Chenggx\DouyinDanmu\Tests\Unit;

use Chenggx\DouyinDanmu\Core\Config;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class ConfigTest extends TestCase
{
    public function testMergeDefaults(): void
    {
        $config = Config::normalize([]);

        $this->assertSame('websocket://0.0.0.0:4200', $config['listen']);
        $this->assertSame(1, $config['count']);
        $this->assertSame('http://127.0.0.1:3010/signature', $config['signature_url']);
        $this->assertSame(['live.douyin.com'], $config['allowed_hosts']);

        $config = Config::normalize(['count' => 3, 'listen' => 'websocket://0.0.0.0:4300']);

        $this->assertSame(3, $config['count']);
        $this->assertSame('websocket://0.0.0.0:4300', $config['listen']);
        $this->assertSame('http://127.0.0.1:3010/signature', $config['signature_url']);
    }

    public function testAllowedHostsAreLowercased(): void
    {
        $config = Config::normalize(['allowed_hosts' => ['LIVE.Douyin.com', ' Example.COM ']]);

        $this->assertSame(['live.douyin.com', 'example.com'], $config['allowed_hosts']);
    }

    public function testInvalidListenThrows(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Config::normalize(['listen' => 'http://0.0.0.0:4200']);
    }

    public function testInvalidSignatureUrlThrows(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Config::normalize(['signature_url' => '127.0.0.1:3010/signature']);
    }
}
