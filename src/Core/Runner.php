<?php

namespace Chenggx\DouyinDanmu\Core;

use Workerman\Worker;

final class Runner
{
    public static function create(array $options): Worker
    {
        $options = Config::normalize($options);

        if (!empty($options['pid_file'])) {
            Worker::$pidFile = $options['pid_file'];
        }
        if (!empty($options['log_file'])) {
            Worker::$logFile = $options['log_file'];
        }
        if (!empty($options['stdout_file'])) {
            Worker::$stdoutFile = $options['stdout_file'];
        }
        if (property_exists(Worker::class, 'statusFile') && !empty($options['status_file'])) {
            Worker::$statusFile = $options['status_file'];
        }

        $worker = new Worker($options['listen']);
        $worker->count = max(1, (int) $options['count']);

        $server = new Server($options);
        $worker->onWorkerStart = [$server, 'onWorkerStart'];
        $worker->onMessage = [$server, 'onMessage'];
        $worker->onClose = [$server, 'onClose'];

        return $worker;
    }
}
