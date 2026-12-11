# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## 项目概述

抖音直播间弹幕抓取服务，已改造为 Composer 包 `chenggx/douyin-danmu`。
同一套核心代码支持四种入口：webman、Laravel、ThinkPHP、任意 PHP（`vendor/bin/douyin-danmu`）。

客户端连接 `ws://host:4200`，发送 `{"url":"https://live.douyin.com/<房间号>"}`，
服务端与抖音 webcast 建立 protobuf 长连接，把解析出的消息逐条以 JSON 推回客户端。

签名由独立的 Node 服务提供（默认 `127.0.0.1:3010`），封装抖音混淆过的 `webmssdk`。

## 目录结构

```text
src/Core/         框架无关核心：Config、Runner、Server、Session、MessageParser
src/Laravel/      Laravel ServiceProvider + ServeCommand
src/ThinkPHP/     ThinkPHP Service + ServeCommand
src/Proto/        protoc 生成的 protobuf 类（勿手改）
src/Metadata/     protoc 生成的元数据（勿手改）
src/Install.php   webman 插件安装/卸载
src/config/plugin/chenggx/douyin-danmu/  webman 插件配置模板
config/laravel/   Laravel 配置模板
config/thinkphp/  ThinkPHP 配置模板
bin/douyin-danmu        通用 CLI
bin/signature-server.js 签名服务（无 npm 依赖）
bin/webmssdk.js         抖音签名代码（混淆，勿改）
demo/                   原 webman 项目，作为可运行示例
demo/legacy/            旧 ParseMsg/TestTest/Douyin 等，仅参考，不参与自动加载
tests/Unit/             单元测试
```

## 常用命令

```bash
# 依赖与测试
composer install
composer test                    # PHPUnit

# 签名服务（必须先启动）
node bin/signature-server.js
curl http://127.0.0.1:3010/health

# 通用入口
php bin/douyin-danmu start -d
php bin/douyin-danmu status

# webman 示例（demo/）
cd demo && composer install
php windows.php                  # Windows，前台
php start.php start              # Linux

# Laravel / ThinkPHP（在宿主项目中）
php artisan package:discover
php artisan douyin-danmu:serve start -d
php think service:discover
php think douyin-danmu:serve start -d
```

## 架构与数据流

1. **入口**：`Core\Runner::create($options)` 创建 Worker、设置进程文件、绑定
   `Core\Server` 的 `onWorkerStart/onMessage/onClose`，调用方执行 `Worker::runAll()`。
   webman 则直接把 `Core\Server` 作为 process handler。
2. **Server**：按 `$connection->id` 维护 `Session`。同一客户端重复发 URL 时先关闭旧 Session；
   客户端断开时关闭上游连接。
3. **Session**：
   - Guzzle 抓取直播间页面，从 `Set-Cookie` 提取 `ttwid`，从 HTML 正则提取 `roomId`
   - 生成 `user_unique_id`、`X-MS-STUB`，POST `signature_url` 换签名
   - 拼接 `wss://webcast5-ws-web-lf.douyin.com/webcast/im/push/v2/?...`，
     用 `AsyncTcpConnection`（`ws://` scheme + `transport = 'ssl'`）连接
   - 所有错误通过 `onError` 回调返回，不向 Worker 抛未捕获异常
4. **MessageParser**：`PushFrame → gzdecode(payload) → Response`；
   `needAck` 时回 ACK；按 `method` 分发到 10 种消息类型，`serializeToJsonString()`
   后 `json_decode`，再通过回调发送给客户端。

## Protobuf

`dy.proto` 已包含：

```proto
option php_namespace = "Chenggx\\DouyinDanmu\\Proto";
option php_metadata_namespace = "Chenggx\\DouyinDanmu\\Metadata";
```

重新生成（protoc 25.4）：

```bash
mkdir -p build
protoc --php_out=build dy.proto
# 递归复制 build/Chenggx/DouyinDanmu/Proto -> src/Proto
# 复制 build/Chenggx/DouyinDanmu/Metadata/Dy.php -> src/Metadata/
```

注意：嵌套消息会生成子目录（如 `src/Proto/Rsp/F.php`），复制时必须递归。

## 注意事项

- `bin/webmssdk.js` 是混淆代码，不要尝试修改；Node 21+ 中 `global.navigator` 是只读 getter，
  `bin/signature-server.js` 用 `Object.defineProperty` 注入。
- `MessageParser::sendAck()` 保留了旧实现：先 `setPayloadType('ack')`，随后又把
  `payloadType` 设为 `internalExt`。v2.0 为行为兼容未修改；若联调发现 ACK 异常再评估。
- 页面抓取的 `roomId` 正则沿用旧实现；默认不再发送硬编码 Cookie，改为配置项 `cookie`。
- Windows 下 Workerman 不支持守护进程和 `stop/status`，只能前台 `start`；
  Laravel/ThinkPHP 命令对非 `start` 动作有 Windows 保护。
- `demo/` 固定 webman 1.5 / Workerman 4.1 / PHP 8.2 平台：
  - Workerman 4.2 的 `Request::file()` 签名变化会导致 webman 1.5 编译失败
  - PHP 8.4 下 webman 1.5 的隐式 nullable 弃用会被转成 `ErrorException`
- 32 位 PHP 下 protobuf 的 `uint64` 字段会丢失精度；本机若使用 32 位 PHP 需注意。
- 不要在 `Core\*` 中调用任何框架 helper。
- 包分发通过 `.gitattributes export-ignore` 排除 `demo/`、`tests/`、`docs/`、`phpunit.xml`。

## 测试与 CI

- `tests/Unit`：配置归一化、消息解析。
- `.github/workflows/ci.yml`：composer validate、语法检查、PHP 7.4–8.4 + Workerman 4.1/5
  + Guzzle 7/8 + protobuf 3/4/5 矩阵、Node 18–24 签名服务。
- `.github/workflows/framework-smoke.yml`：手动触发或 `v*` tag，
  验证 Laravel 8/10/11/12/13、ThinkPHP 6.1/8.1、webman 1.5/2.x。
- `.github/workflows/main.yml`：原抓取测试，手动触发，保留。
