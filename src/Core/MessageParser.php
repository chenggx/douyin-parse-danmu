<?php

namespace Chenggx\DouyinDanmu\Core;

use Chenggx\DouyinDanmu\Proto\ChatMessage;
use Chenggx\DouyinDanmu\Proto\CommonTextMessage;
use Chenggx\DouyinDanmu\Proto\GiftMessage;
use Chenggx\DouyinDanmu\Proto\LikeMessage;
use Chenggx\DouyinDanmu\Proto\MatchAgainstScoreMessage;
use Chenggx\DouyinDanmu\Proto\MemberMessage;
use Chenggx\DouyinDanmu\Proto\ProductChangeMessage;
use Chenggx\DouyinDanmu\Proto\PushFrame;
use Chenggx\DouyinDanmu\Proto\Response;
use Chenggx\DouyinDanmu\Proto\RoomUserSeqMessage;
use Chenggx\DouyinDanmu\Proto\SocialMessage;
use Chenggx\DouyinDanmu\Proto\UpdateFanTicketMessage;

final class MessageParser
{
    private $onMessage;

    public function __construct(callable $onMessage)
    {
        $this->onMessage = $onMessage;
    }

    public function onMessage(string $data, callable $onAck): void
    {
        $pushFrame = new PushFrame();
        $pushFrame->mergeFromString($data);

        $payload = $pushFrame->getPayload();
        $decompressed = @gzdecode($payload);
        if ($decompressed === false) {
            return;
        }

        $payloadPackage = new Response();
        $payloadPackage->mergeFromString($decompressed);

        if ($payloadPackage->getNeedAck()) {
            $this->sendAck($onAck, $pushFrame->getLogId(), $payloadPackage->getInternalExt());
        }

        foreach ($payloadPackage->getMessagesList() as $item) {
            $data = [];
            switch ($item->getMethod()) {
                case 'WebcastMatchAgainstScoreMessage':
                    $data = $this->unPack($item->getPayload(), new MatchAgainstScoreMessage());
                    break;
                case 'WebcastLikeMessage':
                    $data = $this->unPack($item->getPayload(), new LikeMessage());
                    break;
                case 'WebcastChatMessage':
                    $data = $this->unPack($item->getPayload(), new ChatMessage());
                    break;
                case 'WebcastMemberMessage':
                    $data = $this->unPack($item->getPayload(), new MemberMessage());
                    break;
                case 'WebcastGiftMessage':
                    $data = $this->unPack($item->getPayload(), new GiftMessage());
                    break;
                case 'WebcastSocialMessage':
                    $data = $this->unPack($item->getPayload(), new SocialMessage());
                    break;
                case 'WebcastRoomUserSeqMessage':
                    $data = $this->unPack($item->getPayload(), new RoomUserSeqMessage());
                    break;
                case 'WebcastUpdateFanTicketMessage':
                    $data = $this->unPack($item->getPayload(), new UpdateFanTicketMessage());
                    break;
                case 'WebcastCommonTextMessage':
                    $data = $this->unPack($item->getPayload(), new CommonTextMessage());
                    break;
                case 'WebcastProductChangeMessage':
                    $data = $this->unPack($item->getPayload(), new ProductChangeMessage());
                    break;
            }
            if (!empty($data)) {
                ($this->onMessage)($data);
            }
        }
    }

    private function sendAck(callable $onAck, $logId, $intInternalExt): void
    {
        $pf = new PushFrame();
        $pf->setPayloadType('ack');
        $pf->setLogId($logId);
        $pf->setPayloadType($intInternalExt);

        $onAck($pf->serializeToString());
    }

    private function unPack(string $payload, $message): array
    {
        $message->mergeFromString($payload);

        return json_decode($message->serializeToJsonString(), true);
    }
}
