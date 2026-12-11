<?php

namespace Chenggx\DouyinDanmu\ThinkPHP;

use Chenggx\DouyinDanmu\Core\Runner;
use think\console\Command;
use think\console\Input;
use think\console\input\Argument;
use think\console\input\Option;
use think\console\Output;
use Workerman\Worker;

final class ServeCommand extends Command
{
    protected function configure()
    {
        $this->setName('douyin-danmu:serve')
            ->addArgument('action', Argument::OPTIONAL, 'start|stop|restart|status', 'start')
            ->addOption('daemon', 'd', Option::VALUE_NONE, 'run in daemon mode')
            ->setDescription('Start Douyin danmaku WebSocket service');
    }

    protected function execute(Input $input, Output $output)
    {
        $action = $input->getArgument('action') ?: 'start';

        // Workerman 在 Windows 下不解析 stop/status/restart，只支持前台启动。
        if (DIRECTORY_SEPARATOR === '\\' && $action !== 'start') {
            $output->error('Windows 下仅支持前台 start，请使用 Ctrl+C 结束进程。');
            return 1;
        }

        $options = $this->app->config->get('douyin-danmu');

        global $argv;
        if (!in_array($action, $argv, true)) {
            $argv[] = $action;
        }
        if ($input->getOption('daemon') && !in_array('-d', $argv, true)) {
            $argv[] = '-d';
        }

        $runtimePath = rtrim($this->app->getRuntimePath(), '\\/');
        $options['pid_file'] = ($options['pid_file'] ?? null)
            ?: $runtimePath . DIRECTORY_SEPARATOR . 'douyin-danmu.pid';
        $options['log_file'] = ($options['log_file'] ?? null)
            ?: $runtimePath . DIRECTORY_SEPARATOR . 'douyin-danmu.log';
        $options['stdout_file'] = ($options['stdout_file'] ?? null)
            ?: $runtimePath . DIRECTORY_SEPARATOR . 'douyin-danmu.out';
        $options['status_file'] = ($options['status_file'] ?? null)
            ?: $runtimePath . DIRECTORY_SEPARATOR . 'douyin-danmu.status';

        Runner::create($options);
        Worker::runAll();

        return 0;
    }
}
