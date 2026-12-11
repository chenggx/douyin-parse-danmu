# 抖音直播弹幕抓取 - webman 示例

本目录是 [chenggx/douyin-danmu](../README.md) 的 webman 示例项目，演示如何通过插件方式集成弹幕服务。

原项目改写自 [Sjj1024/douyin-live](https://github.com/Sjj1024/douyin-live)，
基于 [webman](https://www.workerman.net) / Workerman。

> 本项目仅作为个人学习项目，请勿用于非法用途。一切违法行为后果自负。

## 环境要求

- PHP >= 7.4（本示例固定使用 PHP 8.2 的 Composer 平台版本）
- Node.js >= 18（签名服务）
- Composer 2

`demo/composer.json` 通过 path repository 依赖仓库根目录的包，并固定：

- `workerman/webman-framework: 1.5.*`
- `workerman/workerman: 4.1.*`
- `config.platform.php: 8.2.0`

这样可以在 Windows 上通过 `php windows.php` 拉起插件进程。

## 安装

```bash
cd demo
composer install
```

安装完成后应存在：

```text
demo/config/plugin/chenggx/douyin-danmu/app.php
demo/config/plugin/chenggx/douyin-danmu/process.php
```

## 启动签名服务

在仓库根目录执行：

```bash
node bin/signature-server.js
```

## 启动弹幕服务

```bash
# Windows（前台运行，Ctrl+C 结束）
php windows.php

# Linux
php start.php start
php start.php stop
```

服务监听 `ws://127.0.0.1:4200`。

## 客户端测试

连接 `ws://127.0.0.1:4200`，发送：

```json
{"url":"https://live.douyin.com/619592756125"}
```

请把房间号换成当前正在直播的房间。随后会持续收到弹幕 JSON。

## 配置

修改 `config/plugin/chenggx/douyin-danmu/app.php`，例如监听地址、签名服务地址、
`allowed_hosts`、Cookie 等。完整配置说明见[根目录 README](../README.md#配置项)。

## 旧代码

`legacy/` 保留了改造前的 `ParseMsg.php`、`TestTest.php`、`SocketClient.php`、
`Douyin/`、`GPBMetadata/` 和 `Kuaishou/`，仅作参考，不参与自动加载。

## Docker

`Dockerfile` 是 v1 的旧配置，依赖已移除的 `websdk/`，且构建上下文无法访问仓库根目录的包。
v2.0 暂不维护 Docker 镜像。

## 联系与赞助

![联系方式](wechat.jpg)

本项目 CDN 加速及安全防护由 Tencent EdgeOne 赞助。
