<?php

namespace Chenggx\DouyinDanmu\Core;

use Workerman\Worker;

final class Server
{
    private $options;

    /**
     * @var Session[]
     */
    private $sessions = [];

    public function __construct(array $options)
    {
        $this->options = Config::normalize($options);
    }

    public function onWorkerStart(Worker $worker): void
    {
    }

    public function onMessage($connection, $data): void
    {
        $payload = json_decode($data, true);
        $url = is_array($payload) && isset($payload['url']) ? $payload['url'] : null;

        if (!is_string($url) || trim($url) === '') {
            $this->send($connection, ['type' => 'error', 'message' => '缺少 url']);
            return;
        }

        if (isset($this->sessions[$connection->id])) {
            $this->sessions[$connection->id]->close();
            unset($this->sessions[$connection->id]);
        }

        $session = new Session($this->options, function (array $message) use ($connection) {
            $this->send($connection, $message);
        });
        $this->sessions[$connection->id] = $session;

        $session->start($url, function ($message) use ($connection) {
            $this->send($connection, ['type' => 'error', 'message' => $message]);
        });
    }

    public function onClose($connection): void
    {
        if (isset($this->sessions[$connection->id])) {
            $this->sessions[$connection->id]->close();
            unset($this->sessions[$connection->id]);
        }
    }

    private function send($connection, array $message): void
    {
        $connection->send(json_encode($message, JSON_UNESCAPED_UNICODE));
    }
}
