# 抖音直播弹幕抓取（Composer 扩展）

抖音直播间弹幕 WebSocket 服务。同一套核心代码可用于 **webman、Laravel、ThinkPHP 和任意 PHP 项目**。

> 本项目仅作为个人学习项目，请勿用于非法用途。一切违法行为后果自负。

本项目改写自 [Sjj1024/douyin-live](https://github.com/Sjj1024/douyin-live)，签名算法来自抖音网页端 `webmssdk`。

## 运行要求

- PHP >= 8.1（推荐 8.2+）
- Composer 2
- Node.js >= 18（仅签名服务需要）
- PHP 扩展：`zlib`、`json`

`workerman/workerman`、`guzzlehttp/guzzle`、`google/protobuf` 由 Composer 自动安装。
protobuf 要求 `>= 4.33.6`，以避开 [CVE-2026-6409](https://github.com/advisories/GHSA-p2gh-cfq4-4wjc) 的 DoS 问题。

## 安装

```bash
composer require chenggx/douyin-danmu
```

## 1. 启动签名服务

签名服务是一个独立的 Node 进程，PHP 服务每次建立上游连接时都会调用它。**必须先启动签名服务。**

```bash
node vendor/chenggx/douyin-danmu/bin/signature-server.js
```

不需要 `npm install`，脚本不依赖 jsdom 或其他 npm 包。

环境变量：

| 变量 | 默认值 | 说明 |
|---|---|---|
| `SIGNATURE_HOST` | `127.0.0.1` | 监听地址 |
| `SIGNATURE_PORT` | `3010` | 监听端口 |

健康检查与手动测试：

```bash
curl http://127.0.0.1:3010/health
curl -X POST --data '0123456789abcdef0123456789abcdef' \
  http://127.0.0.1:3010/signature
```

## 2. 启动弹幕服务

### webman

`composer require` 时 webman 会通过 `support\Plugin::install` 把配置复制到
`config/plugin/chenggx/douyin-danmu/`，插件进程会自动注册。

```bash
# Linux
php start.php start

# Windows（只支持前台运行）
php windows.php
```

配置修改 `config/plugin/chenggx/douyin-danmu/app.php`。

### Laravel

```bash
php artisan package:discover
php artisan vendor:publish --tag=douyin-danmu
php artisan douyin-danmu:serve start -d
```

配置位于 `config/douyin-danmu.php`。

```bash
php artisan douyin-danmu:serve status
php artisan douyin-danmu:serve stop
```

### ThinkPHP

```bash
php think service:discover
php think douyin-danmu:serve start -d
```

宿主项目可在 `config/douyin-danmu.php` 覆盖默认配置；没有该文件时使用包内模板。

```bash
php think douyin-danmu:serve status
php think douyin-danmu:serve stop
```

### 任意 PHP 项目

```bash
php vendor/bin/douyin-danmu start -d
php vendor/bin/douyin-danmu status
php vendor/bin/douyin-danmu stop
```

配置读取顺序：

1. `--config=/path/to/config.php`
2. 当前工作目录下的 `config/douyin-danmu.php`
3. 内置默认值

未配置 `pid_file` / `log_file` / `stdout_file` / `status_file` 时，默认写入
`./runtime/douyin-danmu/`。

Windows 下 Workerman 不支持守护进程和 `stop/status`，请前台运行 `start`，用 Ctrl+C 结束。

## 配置项

| 配置 | 默认值 | 说明 |
|---|---|---|
| `listen` | `websocket://0.0.0.0:4200` | WebSocket 监听地址，必须以 `websocket://` 开头 |
| `count` | `1` | Worker 进程数，最小 1 |
| `signature_url` | `http://127.0.0.1:3010/signature` | 签名服务地址 |
| `cookie` | 空 | 抓取直播间页面时使用的 Cookie，可选 |
| `user_agent` | 见默认配置 | 页面抓取和上游连接使用的 User-Agent |
| `version_code` | `180800` | 抖音 webcast 参数 |
| `webcast_sdk_version` | `1.0.14-beta.0` | 抖音 webcast 参数 |
| `allowed_hosts` | `['live.douyin.com']` | 允许的直播间域名，大小写不敏感 |
| `connect_timeout` | `10` | HTTP 连接超时（秒） |
| `request_timeout` | `15` | HTTP 请求超时（秒） |
| `pid_file` | `null` | 进程 PID 文件，由各入口自动设置默认值 |
| `log_file` | `null` | Workerman 日志文件 |
| `stdout_file` | `null` | 标准输出文件 |
| `status_file` | `null` | Workerman 状态文件 |

## 客户端协议

连接 `ws://<host>:4200`，发送直播间链接：

```json
{"url":"https://live.douyin.com/619592756125"}
```

随后服务端会持续推送 JSON 消息。当前解析的消息类型：

| 消息类型 | 说明 |
|---|---|
| `WebcastChatMessage` | 弹幕 |
| `WebcastMemberMessage` | 进场 |
| `WebcastGiftMessage` | 礼物 |
| `WebcastLikeMessage` | 点赞 |
| `WebcastSocialMessage` | 关注 |
| `WebcastRoomUserSeqMessage` | 在线人数 |
| `WebcastUpdateFanTicketMessage` | 粉丝团票数更新，关键字段 `roomFanTicketCountText`、`roomFanTicketCount` |
| `WebcastCommonTextMessage` | 通用文本消息，常用于系统或场景提示，关键字段 `user`、`scene` |
| `WebcastProductChangeMessage` | 电商直播间商品变更，关键字段 `updateToast`、`updateProductInfoList`、`updateCategoryInfoList` |
| `WebcastMatchAgainstScoreMessage` | 连麦 PK / 对战比分更新，关键字段 `against`、`matchStatus` |

字段定义见 [`dy.proto`](dy.proto) 中对应的 message。

出错时返回：

```json
{"type":"error","message":"..."}
```

行为说明：

- 客户端断开后，对应的上游抖音连接会被关闭。
- 同一客户端再次发送 URL 时，旧连接先关闭，再建立新连接。
- URL 非法、域名不在 `allowed_hosts`、抓不到 `ttwid`/`roomId`、签名服务不可用时都会返回错误消息，服务本身不会退出。

## 安全说明

- **不要把 4200 端口直接暴露到公网**。v2.0 没有鉴权、限流和 IP 白名单。
- `allowed_hosts` 默认只允许 `live.douyin.com`，不要随意放开。
- 签名服务默认只监听 `127.0.0.1`，不要暴露到公网。
- `cookie` 属于敏感信息，建议通过环境变量或配置文件注入，不要提交到仓库。
- 只抓取你有权访问的直播间。

## 已知限制

- 依赖 Node.js 签名服务；Node 进程不可用时无法建立上游连接。
- `bin/webmssdk.js` 来自抖音网页端，版权归字节跳动所有，仅用于学习研究；分发和使用风险由使用者承担。
- 页面抓取使用同步 Guzzle 请求，会阻塞当前 Worker 进程；v2.0 保持该行为。
- Windows 下不支持守护进程、`stop`、`status`，只能前台运行。
- 每次客户端发送 URL 都会新建一条到抖音的上游连接，不复用。
- 直播间未开播时连接仍然建立，但不会有弹幕消息。
- 32 位 PHP 下 protobuf 的 `uint64` 字段可能有末位精度损失，建议使用 64 位 PHP。

## 开发与测试

```bash
composer install
composer test
```

签名服务：

```bash
node bin/signature-server.js
```

`demo/` 是一个可直接运行的 webman 示例项目，详细说明见 [demo/README.md](demo/README.md)。

CI 覆盖 PHP 8.1–8.4、Workerman 4.1/5.x、Guzzle 7/8、protobuf 4/5 和 Node 18–24；
框架 smoke test 为手动触发，见 `.github/workflows/`。

## 许可证

MIT。`bin/webmssdk.js` 的版权与授权情况见文件头注释及上文“已知限制”。
