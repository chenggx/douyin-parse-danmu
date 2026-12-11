# chenggx/douyin-danmu

抖音直播间弹幕抓取服务，可作为 Composer 包接入 **webman、Laravel、ThinkPHP 或任意 PHP 项目**。

客户端连接本服务的 WebSocket 端口，发送直播间链接；服务端与抖音 webcast 建立 protobuf
长连接，把解析后的消息逐条以 JSON 推回客户端。本服务只读取弹幕，不能发送弹幕。

[![Latest Version](https://img.shields.io/packagist/v/chenggx/douyin-danmu.svg)](https://packagist.org/packages/chenggx/douyin-danmu)
[![Downloads](https://img.shields.io/packagist/dt/chenggx/douyin-danmu.svg)](https://packagist.org/packages/chenggx/douyin-danmu)
[![CI](https://github.com/chenggx/douyin-parse-danmu/actions/workflows/ci.yml/badge.svg)](https://github.com/chenggx/douyin-parse-danmu/actions/workflows/ci.yml)

> 本项目仅作为个人学习项目，请勿用于非法用途，一切违法行为后果自负。
>
> 改写自 [Sjj1024/douyin-live](https://github.com/Sjj1024/douyin-live)，签名算法来自抖音网页端 `webmssdk`。

## 功能

- 支持弹幕、进场、礼物、点赞、关注、在线人数、粉丝团、通用文本、商品变更、PK 比分等 10 类消息。
- 一套核心代码（`Chenggx\DouyinDanmu\Core`），webman / Laravel / ThinkPHP / CLI 四种启动方式。
- 单个连接出错只影响该连接，以 `{"type":"error","message":"..."}` 返回，服务进程不会退出。
- 客户端断开或重新发送 URL 时，自动关闭对应的抖音上游连接。
- 签名服务是零 npm 依赖的 Node 脚本，下载即可运行。

## 环境要求

| 依赖 | 要求 |
|---|---|
| PHP | >= 8.1（推荐 8.2+，建议 64 位） |
| Composer | 2.x |
| Node.js | >= 18（仅签名服务需要） |
| PHP 扩展 | `zlib`、`json` |

`workerman/workerman`、`guzzlehttp/guzzle`、`google/protobuf` 由 Composer 自动安装。
其中 protobuf 要求 `>= 4.33.6`，以避开 [CVE-2026-6409](https://github.com/advisories/GHSA-p2gh-cfq4-4wjc) 的 DoS 问题。

框架兼容性（CI 冒烟测试覆盖）：

| 框架 | 版本 |
|---|---|
| webman | 1.5、2.x |
| Laravel | 8、10、11、12、13 |
| ThinkPHP | 6.1、8.1 |

## 安装

```bash
composer require chenggx/douyin-danmu
```

## 快速开始

整个服务由两个进程组成：

1. **签名服务**（Node.js）：为每次上游连接生成签名，必须先启动。
2. **弹幕服务**（PHP/Workerman）：监听 WebSocket，解析并推送消息。

### 第 1 步：启动签名服务

```bash
node vendor/chenggx/douyin-danmu/bin/signature-server.js
```

看到下面的输出即启动成功：

```text
Signature server listening on http://127.0.0.1:3010
```

不需要 `npm install`。可用环境变量修改监听地址：

| 变量 | 默认值 | 说明 |
|---|---|---|
| `SIGNATURE_HOST` | `127.0.0.1` | 监听地址 |
| `SIGNATURE_PORT` | `3010` | 监听端口 |

验证签名服务是否正常：

```bash
curl http://127.0.0.1:3010/health
curl -X POST --data '0123456789abcdef0123456789abcdef' \
  http://127.0.0.1:3010/signature
```

第一条应返回 `ok`，第二条应返回一段签名。

> 生产环境建议用 supervisor、systemd 或 pm2 让签名服务常驻。

### 第 2 步：启动弹幕服务

默认监听 `ws://0.0.0.0:4200`，可在配置中修改。按所用框架选择一种方式。

> **Windows 注意**
>
> Workerman 在 Windows 下不支持守护进程和 `stop` / `status` / `restart`，
> 只能前台运行，用 `Ctrl+C` 结束：
>
> - webman：必须用 `php windows.php` 启动（webman 自带的 Windows 入口）。
> - Laravel / ThinkPHP / CLI：使用 `start`，不要加 `-d`。

#### webman

安装时 webman 会自动把配置复制到 `config/plugin/chenggx/douyin-danmu/`，
插件进程随 webman 一起启动，无需额外注册。

```bash
# Linux
php start.php start
php start.php status
php start.php stop

# Windows（前台运行）
php windows.php
```

配置文件：`config/plugin/chenggx/douyin-danmu/app.php`（`enable` 设为 `false` 可停用插件）。

#### Laravel

Laravel 5.5+ 会自动发现服务提供者；如果没有注册，执行 `php artisan package:discover`。

```bash
# 可选：把配置发布到 config/douyin-danmu.php，不发布则使用包内默认值
php artisan vendor:publish --tag=douyin-danmu
```

```bash
# Linux
php artisan douyin-danmu:serve start -d
php artisan douyin-danmu:serve status
php artisan douyin-danmu:serve stop

# Windows（前台运行）
php artisan douyin-danmu:serve start
```

配置文件：`config/douyin-danmu.php`。PID、日志默认写入 `storage/app/` 和 `storage/logs/`。

#### ThinkPHP

ThinkPHP 6+ 会自动发现服务；如果没有注册，执行 `php think service:discover`。

```bash
# Linux
php think douyin-danmu:serve start -d
php think douyin-danmu:serve status
php think douyin-danmu:serve stop

# Windows（前台运行）
php think douyin-danmu:serve start
```

可在宿主项目创建 `config/douyin-danmu.php` 覆盖默认配置；没有该文件时使用包内模板。
PID、日志默认写入 ThinkPHP 的 `runtime/` 目录。

#### 任意 PHP 项目

```bash
# Linux
php vendor/bin/douyin-danmu start -d
php vendor/bin/douyin-danmu status
php vendor/bin/douyin-danmu stop

# Windows（前台运行）
php vendor/bin/douyin-danmu start
```

配置读取顺序：

1. 命令行参数 `--config=/path/to/config.php`
2. 当前工作目录下的 `config/douyin-danmu.php`
3. 内置默认值

PID、日志等运行时文件默认写入当前工作目录的 `runtime/douyin-danmu/`。

### 第 3 步：连接并接收弹幕

用任意 WebSocket 客户端连接 `ws://127.0.0.1:4200`，发送直播间链接：

```json
{"url":"https://live.douyin.com/619592756125"}
```

浏览器控制台示例：

```js
const ws = new WebSocket('ws://127.0.0.1:4200');
ws.onopen = () => ws.send(JSON.stringify({url: 'https://live.douyin.com/619592756125'}));
ws.onmessage = (event) => console.log(JSON.parse(event.data));
```

之后服务端会持续推送 JSON 消息，例如一条弹幕：

```json
{
  "common": {"method": "WebcastChatMessage", "msgId": "7400000000000000000", "roomId": "7400000000000000000"},
  "user": {"id": "123456789", "nickName": "观众"},
  "content": "主播好"
}
```

以上字段为示意，实际内容随抖音返回变化；完整字段定义见 [`dy.proto`](dy.proto)。

## 客户端协议

### 发送

一个 JSON 对象，`url` 必填：

```json
{"url":"https://live.douyin.com/<房间号>"}
```

### 接收

服务端把 protobuf 消息转成 JSON 后原样推送，没有外层包装。当前解析的消息类型：

| 消息类型 | 说明 |
|---|---|
| `WebcastChatMessage` | 弹幕 |
| `WebcastMemberMessage` | 进场 |
| `WebcastGiftMessage` | 礼物 |
| `WebcastLikeMessage` | 点赞 |
| `WebcastSocialMessage` | 关注 |
| `WebcastRoomUserSeqMessage` | 在线人数 |
| `WebcastUpdateFanTicketMessage` | 粉丝团票数，关键字段 `roomFanTicketCountText`、`roomFanTicketCount` |
| `WebcastCommonTextMessage` | 通用文本，常用于系统提示，关键字段 `user`、`scene` |
| `WebcastProductChangeMessage` | 电商商品变更，关键字段 `updateToast`、`updateProductInfoList`、`updateCategoryInfoList` |
| `WebcastMatchAgainstScoreMessage` | 连麦 PK / 对战比分，关键字段 `against`、`matchStatus` |

消息类型一般可从 `common.method` 判断，但请以实际收到的字段为准。未在列表中的类型会被忽略。

### 错误

出错时返回：

```json
{"type":"error","message":"..."}
```

常见错误：

| message | 原因 |
|---|---|
| `缺少 url` | 发送的不是 JSON，或没有 `url` 字段 |
| `不支持的直播间地址` | 链接不是 http/https，或域名不在 `allowed_hosts` |
| `未获取到 ttwid` | 页面抓取被拦截或响应异常 |
| `未找到 roomId` | 房间号错误、直播间页面结构变化 |
| `上游连接错误: ...` | 抖音 WebSocket 连接失败 |

### 连接行为

- 一个客户端连接同时只维持一个直播间。
- 同一客户端再次发送 URL：先关闭旧的上游连接，再建立新连接。
- 客户端断开：对应的上游连接自动关闭。
- 连接建立成功不代表正在直播；未开播的房间能连上，但不会有消息。

## 配置

所有入口共享同一组配置项：

| 配置 | 默认值 | 说明 |
|---|---|---|
| `listen` | `websocket://0.0.0.0:4200` | WebSocket 监听地址，必须以 `websocket://` 开头 |
| `count` | `1` | Worker 进程数，最小 1 |
| `signature_url` | `http://127.0.0.1:3010/signature` | 签名服务地址 |
| `cookie` | 空 | 抓取直播间页面时附带的 Cookie，可选 |
| `user_agent` | 见默认配置 | 页面抓取和上游连接使用的 User-Agent |
| `version_code` | `180800` | 抖音 webcast 参数 |
| `webcast_sdk_version` | `1.0.14-beta.0` | 抖音 webcast 参数 |
| `allowed_hosts` | `['live.douyin.com']` | 允许的直播间域名，大小写不敏感 |
| `connect_timeout` | `10` | HTTP 连接超时（秒） |
| `request_timeout` | `15` | HTTP 请求超时（秒） |
| `pid_file` | `null` | PID 文件，由各入口自动设置默认值 |
| `log_file` | `null` | Workerman 日志文件 |
| `stdout_file` | `null` | 标准输出文件 |
| `status_file` | `null` | Workerman 状态文件 |

纯 PHP 配置示例：

```php
<?php

return [
    'listen' => 'websocket://0.0.0.0:4200',
    'count' => 1,
    'signature_url' => 'http://127.0.0.1:3010/signature',
    'allowed_hosts' => ['live.douyin.com'],
    'cookie' => '',
];
```

Laravel 的配置文件支持环境变量：

| 变量 | 对应配置 |
|---|---|
| `DOUYIN_DANMU_LISTEN` | `listen` |
| `DOUYIN_DANMU_COUNT` | `count` |
| `DOUYIN_DANMU_SIGNATURE_URL` | `signature_url` |
| `DOUYIN_DANMU_COOKIE` | `cookie` |
| `DOUYIN_DANMU_USER_AGENT` | `user_agent` |

## 安全说明

- **不要把 4200 端口直接暴露到公网**。本包没有鉴权、限流和 IP 白名单。
- `allowed_hosts` 默认只允许 `live.douyin.com`，不要随意放开。
- 签名服务默认只监听 `127.0.0.1`，不要暴露到公网。
- `cookie` 属于敏感信息，建议通过环境变量或配置文件注入，不要提交到仓库。
- 只抓取你有权访问的直播间。

## 常见问题

**Laravel 项目里没有 `windows.php`？**

`windows.php` 是 webman 自带的 Windows 入口，只用于 webman 项目。
Laravel 请使用 `php artisan douyin-danmu:serve start`。

**运行签名服务报 `require is not defined in ES module scope`？**

宿主项目的 `package.json` 含 `"type": "module"`（Laravel 13 默认如此）时，v2.0.1 及更早版本会
把 `.js` 当成 ESM 加载。升级到 **v2.0.2+** 即可：

```bash
composer update chenggx/douyin-danmu
```

**提示签名服务连接失败或返回 500？**

确认签名服务已启动且 `signature_url` 指向正确地址：

```bash
curl http://127.0.0.1:3010/health
```

**能连上 WebSocket，但收不到消息？**

确认直播间正在开播、房间号正确，并检查日志。抓取被风控时可能返回
`未获取到 ttwid`，可以尝试配置 `cookie`。

**Windows 下 `stop` / `status` 报错？**

Workerman 在 Windows 下不支持这些命令，只能前台 `start`，用 `Ctrl+C` 结束。
webman 则用 `php windows.php`。

**4200 端口被占用？**

修改配置中的 `listen`，例如 `websocket://0.0.0.0:4300`。

## 已知限制

- 依赖 Node.js 签名服务；签名服务不可用时无法建立上游连接。
- `bin/webmssdk.js` 来自抖音网页端，版权归字节跳动所有，仅用于学习研究；分发和使用风险由使用者承担。
- 页面抓取使用同步 Guzzle 请求，会阻塞当前 Worker 进程。
- Windows 下不支持守护进程、`stop`、`status`，只能前台运行。
- 每次客户端发送 URL 都会新建一条上游连接，不复用。
- 32 位 PHP 下 protobuf 的 `uint64` 字段可能有末位精度损失，建议使用 64 位 PHP。

## 开发与测试

```bash
composer install
composer test                  # PHPUnit
node bin/signature-server.js   # 本地调试签名服务
```

`demo/` 是一个可直接运行的 webman 示例项目，详见 [demo/README.md](demo/README.md)。

CI 覆盖 PHP 8.1–8.4、Workerman 4.1/5.x、Guzzle 7/8、protobuf 4/5 和 Node 18–24；
框架冒烟测试覆盖上表的框架版本，见 `.github/workflows/`。

## 许可证

MIT。`bin/webmssdk.js` 的版权与授权情况见文件头注释及上文“已知限制”。
