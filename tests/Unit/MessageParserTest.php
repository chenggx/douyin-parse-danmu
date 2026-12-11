<?php

namespace Chenggx\DouyinDanmu\Tests\Unit;

use Chenggx\DouyinDanmu\Core\MessageParser;
use Chenggx\DouyinDanmu\Proto\ChatMessage;
use Chenggx\DouyinDanmu\Proto\Message;
use Chenggx\DouyinDanmu\Proto\PushFrame;
use Chenggx\DouyinDanmu\Proto\Response;
use PHPUnit\Framework\TestCase;

class MessageParserTest extends TestCase
{
    public function testParsesChatMessage(): void
    {
        $chat = new ChatMessage();
        $chat->setContent('你好');

        $message = new Message();
        $message->setMethod('WebcastChatMessage');
        $message->setPayload($chat->serializeToString());

        $response = new Response();
        $response->setMessagesList([$message]);

        $pushFrame = new PushFrame();
        $pushFrame->setPayload(gzencode($response->serializeToString()));

        $received = [];
        $acks = [];
        $parser = new MessageParser(function (array $data) use (&$received) {
            $received[] = $data;
        });

        $parser->onMessage($pushFrame->serializeToString(), function ($ack) use (&$acks) {
            $acks[] = $ack;
        });

        $this->assertCount(1, $received);
        $this->assertSame('你好', $received[0]['content']);
        $this->assertSame([], $acks);
    }

    public function testInvalidGzipPayloadIsIgnored(): void
    {
        $pushFrame = new PushFrame();
        $pushFrame->setPayload('not-gzip');

        $received = [];
        $parser = new MessageParser(function (array $data) use (&$received) {
            $received[] = $data;
        });

        $parser->onMessage($pushFrame->serializeToString(), function () {
        });

        $this->assertSame([], $received);
    }
}
