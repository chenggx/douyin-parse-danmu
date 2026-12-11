<?php

namespace Chenggx\DouyinDanmu\Laravel;

use Chenggx\DouyinDanmu\Core\Runner;
use Illuminate\Console\Command;
use Workerman\Worker;

final class ServeCommand extends Command
{
    protected $signature = 'douyin-danmu:serve {action=start} {--d|daemon}';

    protected $description = 'Start Douyin danmaku WebSocket service';

    public function handle(): int
    {
        $action = $this->argument('action') ?: 'start';

        // Workerman 在 Windows 下不解析 stop/status/restart，只支持前台启动。
        if (DIRECTORY_SEPARATOR === '\\' && $action !== 'start') {
            $this->error('Windows 下仅支持前台 start，请使用 Ctrl+C 结束进程。');
            return 1;
        }

        $options = config('douyin-danmu');

        global $argv;
        if (!in_array($action, $argv, true)) {
            $argv[] = $action;
        }
        if ($this->option('daemon') && !in_array('-d', $argv, true)) {
            $argv[] = '-d';
        }

        $options['pid_file'] = ($options['pid_file'] ?? null)
            ?: storage_path('app/douyin-danmu.pid');
        $options['log_file'] = ($options['log_file'] ?? null)
            ?: storage_path('logs/douyin-danmu.log');
        $options['stdout_file'] = ($options['stdout_file'] ?? null)
            ?: storage_path('logs/douyin-danmu.out');
        $options['status_file'] = ($options['status_file'] ?? null)
            ?: storage_path('app/douyin-danmu.status');

        Runner::create($options);
        Worker::runAll();

        return 0;
    }
}
