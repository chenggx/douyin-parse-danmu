# 抖音弹幕 Composer 扩展 v2.0 实施计划

> 跨会话交接文档。新会话先读本文件，再读项目根目录 `CLAUDE.md`。
> 本文件只描述方案与执行步骤，不代替代码实现。

## 0. 用户已确认的决策

1. 在当前仓库原地改造，不新建仓库。
2. 改造和测试完成后发布 `v2.0.0`，作为里程碑。
3. 尽量支持更多框架、PHP、Workerman、Node 版本。
4. 接受 Node 运行时依赖，以及 `webmssdk.js` 公开分发的授权风险。
5. 真正开始实施/发布时使用全新会话，确保上下文干净。
6. 每个 Phase 完成后停下汇报，不要一口气做完再汇报。

## 1. 最终形态

一个 Composer 包，四种启动入口，共用同一套核心代码。

```text
composer require chenggx/douyin-danmu
```

| 宿主 | 启动方式 |
|---|---|
| webman | `php start.php start`（Linux） / `php windows.php`（Windows） |
| Laravel | `php artisan douyin-danmu:serve start -d` |
| ThinkPHP | `php think douyin-danmu:serve start -d` |
| 任意 PHP | `vendor/bin/douyin-danmu start -d` |

签名服务始终是独立进程：

```bash
node vendor/chenggx/douyin-danmu/bin/signature-server.js
```

客户端协议不变，连接 `ws://host:4200`，发送：

```json
{"url":"https://live.douyin.com/619592756125"}
```

## 2. 成功标准

### 功能

- 四个入口都能启动 WebSocket 服务并监听 4200。
- 发送一个正在直播的抖音直播间链接，能持续收到弹幕 JSON。
- 签名服务不可用、URL 非法、抓不到 roomId 时，返回 `{"type":"error","message":"..."}`，服务不退出。
- 客户端断开后，上游抖音连接被关闭。
- 同一个客户端再次发送 URL 时，旧连接先关闭再建立新连接。

### 集成

- webman：`composer require` 后配置自动复制到 `config/plugin/chenggx/douyin-danmu`，`php start.php start` 自动启动；`composer remove` 后配置被清理。
- Laravel：`php artisan package:discover` 后命令可见，配置可发布，`start/stop/status` 可用。
- ThinkPHP：`php think service:discover` 后命令可见，`start/stop` 可用。
- 通用：`vendor/bin/douyin-danmu start|stop|status` 可用。

### 版本

- 核心代码在 PHP 7.4、8.0、8.1、8.2、8.3、8.4 上通过单元测试。
- Workerman 4.1 和 5.x 至少各验证一次。
- Node 18、20、22、24 至少各验证一次签名服务。
- Laravel 8、10、11、12、13 至少各验证一次自动发现和命令注册。
- ThinkPHP 6.1、8.1 至少各验证一次自动发现和命令注册。
- webman 1.5 和 2.x 至少各验证一次安装和启动。

## 3. 当前仓库基线

- 分支：`main`，当前没有 tag。
- webman 1.5.23，Workerman 4.1.16，Guzzle 7.9.2，protobuf 3.25.4。
- 入口：`app/command/TestTest.php`，解析器：`app/ParseMsg.php`。
- 签名服务：`websdk/server.js` + `websdk/webmssdk.js` + jsdom + npm。
- protobuf：`dy.proto` 生成到 `Douyin/` 和 `GPBMetadata/Dy.php`，共 54 个类。
- 已知死代码：`app/SocketClient.php`、`Kuaishou/Data/Body.php`，不要直接删除，迁移到 `demo/legacy/`。
- README 中的测试房间：`https://live.douyin.com/619592756125`（房间未开播时换一个当前正在直播的房间）。

## 4. 目标目录结构

```text
douyin-parse-danmu/                    # 仓库根 = Composer 包
├── composer.json                      # 新包清单
├── dy.proto                           # protobuf 源文件
├── bin/
│   ├── douyin-danmu                   # 通用 PHP CLI
│   ├── signature-server.js            # 无 npm 依赖
│   └── webmssdk.js
├── config/
│   ├── laravel/douyin-danmu.php
│   └── thinkphp/douyin-danmu.php
├── src/
│   ├── Install.php                    # namespace Chenggx\DouyinDanmu
│   ├── Core/
│   │   ├── Config.php
│   │   ├── Runner.php
│   │   ├── Server.php
│   │   ├── Session.php
│   │   └── MessageParser.php
│   ├── Proto/                         # 重新生成
│   ├── Metadata/                      # 重新生成
│   ├── Laravel/
│   │   ├── DouyinDanmuServiceProvider.php
│   │   └── ServeCommand.php
│   ├── ThinkPHP/
│   │   ├── DouyinDanmuService.php
│   │   └── ServeCommand.php
│   └── config/plugin/chenggx/douyin-danmu/
│       ├── app.php
│       └── process.php
├── tests/
│   ├── Unit/
│   └── Integration/
├── docs/plans/douyin-danmu-v2.md
├── demo/                              # 原 webman 项目，保留为可运行示例
│   ├── composer.json
│   ├── app/
│   ├── config/
│   ├── ... webman 骨架
│   └── legacy/                        # 旧 ParseMsg/TestTest/Kuaishou
├── .gitattributes                     # export-ignore demo/tests/docs
├── .gitignore
├── phpunit.xml
├── README.md                          # 包说明
├── CHANGELOG.md
└── LICENSE
```

包分发时通过 `.gitattributes` 排除 `demo/`、`tests/`、`docs/`、`phpunit.xml`，避免 Packagist 下载体积过大。

## 5. Phase 0：基线保护与目录迁移

### 5.1 创建分支和回滚点

```bash
git checkout main
git checkout -b feat/v2-composer-package
git tag -a pre-v2.0 -m "Baseline before v2.0 Composer package refactor"
```

不 push tag，除非用户明确要求。

### 5.2 把原 webman 项目移到 demo/

使用 `git mv` 保留历史。

```bash
mkdir -p demo demo/legacy
git mv app demo/app
git mv config demo/config
git mv process demo/process
git mv public demo/public
git mv support demo/support
git mv start.php demo/start.php
git mv webman demo/webman
git mv windows.php demo/windows.php
git mv windows.bat demo/windows.bat
git mv start.sh demo/start.sh
git mv Dockerfile demo/Dockerfile
git mv debian.sources demo/debian.sources
git mv composer.json demo/composer.json
git mv composer.lock demo/composer.lock
git mv README.md demo/README.md
git mv wechat.jpg demo/wechat.jpg
git mv edgeOne.png demo/edgeOne.png
git mv Kuaishou demo/legacy/Kuaishou
git mv demo/app/SocketClient.php demo/legacy/SocketClient.php
git mv demo/app/ParseMsg.php demo/legacy/ParseMsg.php
git mv demo/app/command/TestTest.php demo/legacy/TestTest.php
```

说明：

- `demo/app` 保留 webman 骨架需要的 controller、middleware、model、view。
- 旧 `ParseMsg.php`、`TestTest.php`、`SocketClient.php`、`Kuaishou/` 只作为参考，不再参与自动加载。
- `demo/composer.json` 后续增加 path repository，依赖根目录包。

### 5.3 迁移签名服务

```bash
mkdir -p bin
git mv websdk/webmssdk.js bin/webmssdk.js
git rm -r websdk
rm -rf websdk
```

`bin/signature-server.js` 在 Phase 1 新建。`websdk/node_modules` 不入库。

### 5.4 迁移旧 protobuf（临时）

```bash
git mv Douyin demo/legacy/Douyin
git mv GPBMetadata demo/legacy/GPBMetadata
```

新生成代码在 Phase 1 放到 `src/Proto` 和 `src/Metadata`。

### 5.5 处理日志文件

如果 `workerman.log` 已被 Git 跟踪：

```bash
git rm --cached workerman.log
```

`.gitignore` 增加：

```text
/vendor
/demo/vendor
/runtime
/demo/runtime
/node_modules
/demo/config/plugin/
*.log
.env
/tests/.phpunit.result.cache
```

### 5.6 demo 的 composer.json

在 `demo/composer.json` 增加：

```json
{
  "repositories": [
    {
      "type": "path",
      "url": "../",
      "options": {
        "symlink": false
      }
    }
  ],
  "require": {
    "chenggx/douyin-danmu": "*"
  }
}
```

保留原有的 webman 依赖和 `post-package-install` / `post-package-update` / `pre-package-uninstall` 脚本。

同时把 `demo/composer.json` 的 `"php"` 约束从 `>=7.2` 改成 `>=7.4`，并更新 `demo/Dockerfile`：

```dockerfile
FROM php:8.2-cli
```

原 Dockerfile 的 `php:7.2-cli` 与新包的 PHP 约束不兼容。改完后在 `demo/` 执行一次 `composer update`。

### 5.7 Phase 0 验收

```bash
git status
git log --oneline -5
```

确认：

- 根目录不再有 `app/`、`config/`、`start.php`、`webman` 等 webman 骨架。
- `demo/` 下是一个完整的 webman 项目。
- `websdk/` 已移除，`bin/webmssdk.js` 存在。
- 旧生成的 `Douyin/`、`GPBMetadata/` 已移到 `demo/legacy/`。

## 6. Phase 1：核心包 + 通用 CLI

### 6.1 根 composer.json

```json
{
  "name": "chenggx/douyin-danmu",
  "description": "Douyin live danmaku WebSocket service for webman, Laravel, ThinkPHP and plain PHP.",
  "type": "library",
  "license": "MIT",
  "keywords": ["douyin", "danmaku", "webman", "laravel", "thinkphp", "websocket"],
  "require": {
    "php": ">=7.4",
    "workerman/workerman": "^4.1 || ^5.0",
    "guzzlehttp/guzzle": "^7.0 || ^8.0",
    "google/protobuf": "^3.21 || ^4.0 || ^5.0",
    "ext-json": "*",
    "ext-zlib": "*"
  },
  "require-dev": {
    "phpunit/phpunit": "^9.6 || ^10.5"
  },
  "suggest": {
    "workerman/webman-framework": "webman 1.5+ / 2.x 深度集成",
    "illuminate/support": "Laravel 8+ 深度集成",
    "topthink/framework": "ThinkPHP 6+ / 8.x 深度集成"
  },
  "autoload": {
    "psr-4": {
      "Chenggx\\DouyinDanmu\\": "src/"
    }
  },
  "autoload-dev": {
    "psr-4": {
      "Chenggx\\DouyinDanmu\\Tests\\": "tests/"
    }
  },
  "bin": ["bin/douyin-danmu"],
  "extra": {
    "laravel": {
      "providers": [
        "Chenggx\\DouyinDanmu\\Laravel\\DouyinDanmuServiceProvider"
      ]
    },
    "think": {
      "services": [
        "Chenggx\\DouyinDanmu\\ThinkPHP\\DouyinDanmuService"
      ]
    }
  },
  "scripts": {
    "test": "phpunit"
  },
  "config": {
    "sort-packages": true
  }
}
```

注意：**不要在包自己的 composer.json 里写 `post-package-install`**。Composer 只执行根项目的脚本；webman 宿主项目已经有 `support\Plugin::install`，Laravel/ThinkPHP 宿主分别有 `package:discover` / `service:discover`。

### 6.2 重新生成 protobuf

在 `dy.proto` 的 `package douyin;` 下面增加：

```proto
option php_namespace = "Chenggx\\DouyinDanmu\\Proto";
option php_metadata_namespace = "Chenggx\\DouyinDanmu\\Metadata";
```

下载 protoc 25.4（Windows）：

```text
https://github.com/protocolbuffers/protobuf/releases/download/v25.4/protoc-25.4-win64.zip
```

生成：

```bash
mkdir -p build
protoc --php_out=build dy.proto
```

把生成结果放到：

```text
build/Chenggx/DouyinDanmu/Proto/*.php   -> src/Proto/
build/Chenggx/DouyinDanmu/Metadata/Dy.php -> src/Metadata/
```

验证：

```bash
find src/Proto -name '*.php' | wc -l   # 应为 54
php -l src/Metadata/Dy.php
```

如果 protoc 无法下载：临时保留旧生成代码，新增 PSR-4：

```json
"Douyin\\": "src/Douyin/",
"GPBMetadata\\": "src/GPBMetadata/"
```

并在 README 记录命名空间冲突风险。这只是 fallback，优先完成重新生成。

### 6.3 Core 类

目录：`src/Core/`

#### Config.php

默认配置：

```php
[
    'listen' => 'websocket://0.0.0.0:4200',
    'count' => 1,
    'signature_url' => 'http://127.0.0.1:3010/signature',
    'cookie' => '',
    'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36 Edg/126.0.0.0',
    'version_code' => 180800,
    'webcast_sdk_version' => '1.0.14-beta.0',
    'allowed_hosts' => ['live.douyin.com'],
    'connect_timeout' => 10,
    'request_timeout' => 15,
    'pid_file' => null,
    'log_file' => null,
    'stdout_file' => null,
    'status_file' => null,
]
```

要求：

- `normalize(array $config): array` 用 `array_merge(defaults, $config)`。
- `allowed_hosts` 统一成小写数组。
- `listen` 必须以 `websocket://` 开头。
- `signature_url` 必须是 http/https URL。

#### Runner.php

```php
public static function create(array $options): Worker
```

职责：

- 如果设置了 `pid_file` / `log_file` / `stdout_file` / `status_file`，写入对应的 `Worker::$xxx`。
- `new Worker($options['listen'])`。
- 设置 `count`，最小为 1。
- 创建 `Server`，绑定 `onWorkerStart`、`onMessage`、`onClose`。
- 返回 Worker，由调用方执行 `Worker::runAll()`。

注意兼容 Workerman 4/5：`Worker::$statusFile` 用 `property_exists(Worker::class, 'statusFile')` 判断。

#### Server.php

- 维护 `$sessions[$conn->id]`。
- `onMessage($conn, $data)`：
  - `json_decode`，取 `url`。
  - 缺失或非字符串：发送 `{"type":"error","message":"缺少 url"}`。
  - 同一连接已有 session：先 `close()`。
  - 创建 `Session`，传入 `onMessage` 回调，正常消息直接 `json_encode` 后发送。
  - `start($url, $onError)`；`onError` 发送 `{"type":"error","message":$message}`。
- `onClose($conn)`：关闭并移除 session。
- 所有客户端发送使用 `JSON_UNESCAPED_UNICODE`。

#### Session.php

- 构造函数：`__construct(array $options, callable $onMessage)`。
- `start(string $liveUrl, callable $onError): void`：
  1. 校验 URL scheme 和 host 在 `allowed_hosts` 内，否则 `onError('不支持的直播间地址')`。
  2. Guzzle GET 页面，使用配置的 `cookie`、`user_agent`、超时。
  3. 从所有 `Set-Cookie` 里找 `ttwid=([^;]+)`。
  4. 从 HTML 里用现有正则取 `roomId`。
  5. 生成 `user_unique_id`、`x_ms_stub`，POST 到 `signature_url` 取签名。
  6. 拼接 `wss://webcast5-ws-web-lf.douyin.com/webcast/im/push/v2/` URL。
  7. `new AsyncTcpConnection($url)`，`transport = 'ssl'`，设置 `cookie: ttwid=...` 和 `user-agent`。
  8. 绑定 `onMessage`：调用 `MessageParser::onMessage($data, $onAck)`，`$onAck` 里 `$con->send($ack)`。
  9. 绑定 `onError`：`$onError('上游连接错误: ...')`，关闭 session。
  10. `connect()`。
- `close()`：关闭上游连接，置空。
- 任何异常都通过 `onError` 返回，不向 Worker 抛未捕获异常。

保留现有签名参数顺序和 `browser_name` / `browser_version` 推导逻辑。最终 URL 用 `http_build_query` 生成。

#### MessageParser.php

- 构造函数只接收 `callable $onMessage`。
- `onMessage(string $data, callable $onAck): void`：
  - `PushFrame::mergeFromString($data)`。
  - `gzdecode($payload)`，失败则返回。
  - `Response::mergeFromString($decompressed)`。
  - `needAck` 时构造 ACK 并调用 `$onAck($serialized)`。
  - 遍历 `messagesList`，按现有 10 个 method 分发，`serializeToJsonString()` 后 `json_decode`。
  - 非空数组调用 `($this->onMessage)($data)`。
- ACK 构造保持当前实现不变。当前代码是：
  ```php
  $pf->setPayloadType('ack');
  $pf->setLogId($logId);
  $pf->setPayloadType($intInternalExt);
  ```
  第二处 `setPayloadType` 疑似笔误，但 v2.0 先保持行为一致。若联调发现 ACK 有问题，再改为 `setPayload($intInternalExt)`，并在 CHANGELOG 记录。
- 所有 protobuf 类使用 `Chenggx\DouyinDanmu\Proto\...`。

### 6.4 bin/signature-server.js

要求：

- 不依赖 jsdom，不依赖 npm 包。
- 启动前设置最小 stub：
  ```js
  global.window = new Proxy({}, {
    get: (t, p) => (p in t ? t[p] : (typeof p === 'symbol' ? undefined : '')),
    set: (t, p, v) => { t[p] = v; return true; }
  });
  global.document = new Proxy({
    cookie: '',
    referrer: '',
    location: { href: 'https://live.douyin.com/', protocol: 'https:' }
  }, {
    get: (t, p) => (p in t ? t[p] : (typeof p === 'symbol' ? undefined : '')),
    set: (t, p, v) => { t[p] = v; return true; }
  });
  global.navigator = {
    userAgent: 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36 Edg/126.0.0.0',
    language: 'zh-CN',
    platform: 'Win32'
  };
  ```
- `require('./webmssdk.js')`。
- `GET /health` 返回 `ok`。
- `POST /signature` 读取 raw body，调用 `getSignature(body)`，返回 `text/plain`。
- body 上限 64KB。
- 默认监听 `127.0.0.1:3010`，支持 `SIGNATURE_HOST` / `SIGNATURE_PORT`。
- 处理 `SIGTERM` / `SIGINT`，调用 `server.close()`。
- 启动日志输出实际监听地址。

验证：

```bash
node bin/signature-server.js &
curl -s -X POST --data '0123456789abcdef0123456789abcdef' \
  http://127.0.0.1:3010/signature
curl -s http://127.0.0.1:3010/health
```

返回非空签名和 `ok` 即通过。

### 6.5 bin/douyin-danmu

要求：

- `#!/usr/bin/env php`。
- 自动加载：
  ```php
  $autoload = $_composer_autoload_path
      ?? (is_file(dirname(__DIR__) . '/vendor/autoload.php')
          ? dirname(__DIR__) . '/vendor/autoload.php'
          : dirname(__DIR__, 3) . '/autoload.php');
  require $autoload;
  ```
- 配置解析：
  1. `--config=/path/to/config.php`
  2. `getcwd() . '/config/douyin-danmu.php'`
  3. 默认值
- `Config::normalize()`。
- 未设置 pid/log 时，默认放 `getcwd() . '/runtime/douyin-danmu/'`，启动前 `mkdir -p`。
- `Runner::create($options)`，然后 `Worker::runAll()`。
- Windows 下 Workerman 不支持 daemon 和 stop 信号，前台运行即可。

### 6.6 单元测试

`tests/Unit/MessageParserTest.php`：

- 构造一个 `ChatMessage`，填入最小字段。
- 构造 `Message`，method 为 `WebcastChatMessage`，payload 为序列化后的 `ChatMessage`。
- 构造 `Response`，加入该 `Message`。
- 构造 `PushFrame`，payload 为 `gzencode($response->serializeToString())`。
- 调用 `MessageParser::onMessage()`，断言 onMessage 收到包含聊天内容的数组。

`tests/Unit/ConfigTest.php`：

- 默认值合并。
- `allowed_hosts` 大小写归一化。
- 非法 `listen` 抛异常。

`phpunit.xml` 指向 `tests/Unit`。

### 6.7 Phase 1 验收

```bash
composer validate --strict
find src bin -name '*.php' -print0 | xargs -0 -n1 php -l
composer test
node bin/signature-server.js &
php bin/douyin-danmu start
```

另开终端，用 Node 24 内置 WebSocket 或 `wscat` 连接 `ws://127.0.0.1:4200`，发送测试房间链接，确认 30 秒内收到消息。若房间未开播，换一个当前正在直播的房间。

验收后提交：

```bash
git add composer.json src bin tests phpunit.xml dy.proto .gitignore .gitattributes
git commit -m "feat: add framework-agnostic core and standalone CLI"
```

停下汇报，等用户确认后进入 Phase 2。

## 7. Phase 2：webman 深度集成

### 7.1 文件

- `src/Install.php`
- `src/config/plugin/chenggx/douyin-danmu/app.php`
- `src/config/plugin/chenggx/douyin-danmu/process.php`

webman 不需要单独的 `Process` 类，直接把框架无关的 `Core\Server` 作为 handler 即可。`worker_bind` 会按方法名绑定 `onWorkerStart` / `onMessage` / `onClose`。

### 7.2 Install.php

命名空间必须是 `Chenggx\DouyinDanmu`，位置 `src/Install.php`。

```php
namespace Chenggx\DouyinDanmu;

class Install
{
    const WEBMAN_PLUGIN = true;

    protected static $pathRelation = [
        'config/plugin/chenggx/douyin-danmu'
            => 'config/plugin/chenggx/douyin-danmu',
    ];

    public static function install()
    {
        static::installByRelation();
    }

    public static function uninstall()
    {
        static::uninstallByRelation();
    }

    public static function installByRelation()
    {
        foreach (static::$pathRelation as $source => $dest) {
            $parent = dirname(base_path() . '/' . $dest);
            if (!is_dir($parent)) {
                mkdir($parent, 0777, true);
            }
            copy_dir(__DIR__ . '/' . $source, base_path() . '/' . $dest);
            echo "Create $dest\r\n";
        }
    }

    public static function uninstallByRelation()
    {
        foreach (static::$pathRelation as $source => $dest) {
            $path = base_path() . '/' . $dest;
            if (is_dir($path)) {
                remove_dir($path);
                echo "Remove $dest\r\n";
            }
        }
    }
}
```

### 7.3 app.php

```php
return [
    'listen' => 'websocket://0.0.0.0:4200',
    'count' => 1,
    'signature_url' => 'http://127.0.0.1:3010/signature',
    'cookie' => '',
    'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36 Edg/126.0.0.0',
    'version_code' => 180800,
    'webcast_sdk_version' => '1.0.14-beta.0',
    'allowed_hosts' => ['live.douyin.com'],
    'connect_timeout' => 10,
    'request_timeout' => 15,
];
```

### 7.4 process.php

```php
$app = require __DIR__ . '/app.php';

return [
    'douyin-danmu' => [
        'handler' => \Chenggx\DouyinDanmu\Core\Server::class,
        'listen' => $app['listen'],
        'count' => $app['count'] ?? 1,
        'reloadable' => true,
        'constructor' => [$app],
    ],
];
```

### 7.5 handler 说明

`Core\Server` 的构造函数签名是 `__construct(array $options)`，webman 的 `Container::make` 会把 `constructor` 数组按位置传入，正好是 `$app`。不需要再包一层 webman 专用类。

`Core\Server` 必须保持 `final` 也没问题，因为这里用的是组合，不是继承。

### 7.6 demo 验证

```bash
cd demo
composer install
composer require chenggx/douyin-danmu
```

确认：

```text
demo/config/plugin/chenggx/douyin-danmu/app.php
demo/config/plugin/chenggx/douyin-danmu/process.php
```

存在。

启动：

```bash
php start.php start
```

Linux 下确认 4200 监听；Windows 下用 `php windows.php`。

卸载：

```bash
composer remove chenggx/douyin-danmu
```

确认 `demo/config/plugin/chenggx/douyin-danmu` 被清理。

### 7.7 webman 版本兼容

- webman 1.5：Workerman 4，已验证 `windows.php` 会启动 plugin process。
- webman 2.x：Workerman 5，骨架仍然使用 `support\Plugin::install` 和 `config/plugin`，安装机制兼容。
- Phase 2 至少验证 1.5 和 2.x 各一次。
- webman 1.5 的 demo 可以用 PHP 8.2 + Workerman 4.1；webman 2.x 需要 PHP 8.1+ 和 Workerman 5.x。

Phase 2 结束后提交并停下汇报。

## 8. Phase 3：Laravel 深度集成

### 8.1 文件

- `src/Laravel/DouyinDanmuServiceProvider.php`
- `src/Laravel/ServeCommand.php`
- `config/laravel/douyin-danmu.php`

### 8.2 ServiceProvider

```php
namespace Chenggx\DouyinDanmu\Laravel;

use Illuminate\Support\ServiceProvider;

final class DouyinDanmuServiceProvider extends ServiceProvider
{
    public function register()
    {
        $this->mergeConfigFrom(
            __DIR__ . '/../../config/laravel/douyin-danmu.php',
            'douyin-danmu'
        );
    }

    public function boot()
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../../config/laravel/douyin-danmu.php'
                    => config_path('douyin-danmu.php'),
            ], 'douyin-danmu');

            $this->commands([ServeCommand::class]);
        }
    }
}
```

### 8.3 ServeCommand

- 签名：`douyin-danmu:serve {action=start} {--d|daemon}`
- `handle()`：
  ```php
  $options = config('douyin-danmu');
  $action = $this->argument('action') ?: 'start';

  global $argv;
  if (!in_array($action, $argv, true)) {
      $argv[] = $action;
  }
  if ($this->option('daemon') && !in_array('-d', $argv, true)) {
      $argv[] = '-d';
  }

  $options['pid_file'] = $options['pid_file']
      ?: storage_path('app/douyin-danmu.pid');
  $options['log_file'] = $options['log_file']
      ?: storage_path('logs/douyin-danmu.log');
  $options['stdout_file'] = $options['stdout_file']
      ?: storage_path('logs/douyin-danmu.out');
  $options['status_file'] = $options['status_file']
      ?: storage_path('app/douyin-danmu.status');

  \Chenggx\DouyinDanmu\Core\Runner::create($options);
  \Workerman\Worker::runAll();

  return 0;
  ```
- Workerman 的 `parseCommand()` 会扫描整个 `$argv` 找 `start|stop|restart|status`，所以不需要重写 `$argv[0]`。
- Windows 下 `-d` 无效，Command 退化为前台运行。

### 8.4 配置模板

`config/laravel/douyin-danmu.php`：

```php
return [
    'listen' => env('DOUYIN_DANMU_LISTEN', 'websocket://0.0.0.0:4200'),
    'count' => (int) env('DOUYIN_DANMU_COUNT', 1),
    'signature_url' => env('DOUYIN_DANMU_SIGNATURE_URL', 'http://127.0.0.1:3010/signature'),
    'cookie' => env('DOUYIN_DANMU_COOKIE', ''),
    'user_agent' => env('DOUYIN_DANMU_USER_AGENT', 'Mozilla/5.0 ...'),
    'version_code' => 180800,
    'webcast_sdk_version' => '1.0.14-beta.0',
    'allowed_hosts' => ['live.douyin.com'],
    'connect_timeout' => 10,
    'request_timeout' => 15,
];
```

`user_agent` 的默认值复制 `Core\Config` 里的完整 UA。

### 8.5 验证

新建一个 Laravel 项目（Laravel 10/11/12/13 各一次，按 PHP 版本选）：

```bash
composer require chenggx/douyin-danmu
php artisan package:discover
php artisan list | grep douyin
php artisan vendor:publish --tag=douyin-danmu
php artisan douyin-danmu:serve start -d
php artisan douyin-danmu:serve status
php artisan douyin-danmu:serve stop
```

确认 4200 监听、WS 能收到消息、stop 能结束进程。

Phase 3 结束后提交并停下汇报。

## 9. Phase 4：ThinkPHP 深度集成

### 9.1 文件

- `src/ThinkPHP/DouyinDanmuService.php`
- `src/ThinkPHP/ServeCommand.php`
- `config/thinkphp/douyin-danmu.php`

### 9.2 Service

```php
namespace Chenggx\DouyinDanmu\ThinkPHP;

use think\Service;

final class DouyinDanmuService extends Service
{
    public function register()
    {
        if (null === $this->app->config->get('douyin-danmu')) {
            $this->app->config->load(
                __DIR__ . '/../../config/thinkphp/douyin-danmu.php',
                'douyin-danmu'
            );
        }

        $this->commands(ServeCommand::class);
    }
}
```

`Service::commands()` 在 ThinkPHP 6.0、6.1、8.x 均存在，已核对源码。

### 9.3 ServeCommand

- 继承 `think\console\Command`。
- `configure()`：
  ```php
  $this->setName('douyin-danmu:serve')
      ->addArgument('action', Argument::OPTIONAL, 'start|stop|restart|status', 'start')
      ->addOption('daemon', 'd', Option::VALUE_NONE, 'run in daemon mode')
      ->setDescription('Start Douyin danmaku WebSocket service');
  ```
- `execute(Input $input, Output $output)` 与 Laravel 相同，配置从 `$this->app->config->get('douyin-danmu')` 读取。
- pid/log/status 默认放 `$this->app->getRuntimePath()` 下。

### 9.4 配置模板

`config/thinkphp/douyin-danmu.php` 与 Laravel 模板字段一致，不使用 `env()`，直接返回默认值。用户可在宿主项目 `config/douyin-danmu.php` 覆盖。

### 9.5 验证

新建 ThinkPHP 6.1 和 8.1 项目各一次：

```bash
composer require chenggx/douyin-danmu
php think service:discover
php think list | grep douyin
php think douyin-danmu:serve start -d
php think douyin-danmu:serve stop
```

确认 4200 监听、WS 能收到消息。

Phase 4 结束后提交并停下汇报。

## 10. Phase 5：版本矩阵与 CI

### 10.1 Composer 版本约束

按 Phase 1 的 composer.json 执行。Phase 5 根据实测结果收窄：

- `workerman/workerman: ^4.1 || ^5.0`
- `guzzlehttp/guzzle: ^7.0 || ^8.0`
- `google/protobuf: ^3.21 || ^4.0 || ^5.0`

已知要求：

- Workerman 5.x 要求 PHP >=8.1。
- Guzzle 8.x 要求 PHP >=7.4。
- protobuf 5.x 要求 PHP >=8.2。
- webman 2.x 要求 PHP >=8.1 + Workerman ^5.1。
- Laravel 13 要求 PHP >=8.3。
- ThinkPHP 8.1 要求 PHP >=8.0。

### 10.2 GitHub Actions

新增 `.github/workflows/ci.yml`：

- `composer validate --strict`
- `find src bin -name '*.php' -print0 | xargs -0 -n1 php -l`
- PHPUnit 矩阵：PHP 7.4、8.0、8.1、8.2、8.3、8.4
- Workerman 矩阵：4.1、5.x
- Node 矩阵：18、20、22、24，启动 `bin/signature-server.js` 后 `curl /health` 和 `/signature`
- 框架 smoke test 放在手动触发的 workflow 或 release gate：
  - webman 1.5 / 2.x
  - Laravel 8 / 10 / 11 / 12 / 13
  - ThinkPHP 6.1 / 8.1

现有 `.github/workflows/main.yml` 是手动触发的抓取测试，保留或改为 release gate，不要删除。

### 10.3 兼容性验证清单

- [ ] PHP 7.4 + Workerman 4.1 + protobuf 3.25
- [ ] PHP 8.1 + Workerman 5.2 + protobuf 5.37
- [ ] PHP 8.3 + Laravel 13 + Workerman 4.1/5.2
- [ ] PHP 7.4 + Laravel 8
- [ ] PHP 8.0 + ThinkPHP 6.1
- [ ] PHP 8.1 + ThinkPHP 8.1
- [ ] webman 1.5 + Workerman 4.1
- [ ] webman 2.2 + Workerman 5.2
- [ ] Node 18/20/22/24 签名服务
- [ ] Guzzle 7.9 和 Guzzle 8.7

Phase 5 结束后提交并停下汇报。

## 11. Phase 6：发布 v2.0.0

### 11.1 文档

- 根 `README.md`：
  - 四个入口的安装和启动
  - 签名服务部署
  - 配置项说明
  - 客户端协议
  - 安全说明（不要裸露 4200、限制 `allowed_hosts`）
  - 已知限制
- `CHANGELOG.md`：`2.0.0` 条目。
- `LICENSE`：MIT；`bin/webmssdk.js` 增加来源和授权说明。
- `demo/README.md`：保留原 webman 示例说明。
- 更新根 `CLAUDE.md`，让后续会话了解新目录结构。

### 11.2 提交与合并

```bash
git add -A
git commit -m "feat!: package as Composer extension for webman/Laravel/ThinkPHP"
git push origin feat/v2-composer-package
```

按团队习惯开 PR，合并到 `main`。

### 11.3 打 tag

```bash
git checkout main
git pull
git tag -a v2.0.0 -m "v2.0.0: Composer extension for webman, Laravel, ThinkPHP and plain PHP"
git push origin v2.0.0
```

### 11.4 Packagist

1. 打开 `https://packagist.org/packages/submit`。
2. 提交仓库地址 `https://github.com/chenggx/douyin-parse-danmu`。
3. 如果包名 `chenggx/douyin-danmu` 冲突，改用其他 vendor 前缀。
4. 提交后等待自动构建，确认 `v2.0.0` 出现在版本列表。

### 11.5 发布后验证

在三个全新项目里执行：

```bash
composer require chenggx/douyin-danmu:^2.0
```

分别验证 webman、Laravel、ThinkPHP 的安装和启动。再验证一次通用入口。

## 12. 验证命令汇总

```bash
# PHP 语法
find src bin tests -name '*.php' -print0 | xargs -0 -n1 php -l

# Composer 清单
composer validate --strict

# 单元测试
composer test

# 签名服务
node bin/signature-server.js &
curl -s http://127.0.0.1:3010/health
curl -s -X POST --data '0123456789abcdef0123456789abcdef' \
  http://127.0.0.1:3010/signature

# 通用入口
php bin/douyin-danmu start
php bin/douyin-danmu status
php bin/douyin-danmu stop

# webman
cd demo && composer install
php start.php start

# Laravel
php artisan douyin-danmu:serve start -d
php artisan douyin-danmu:serve stop

# ThinkPHP
php think douyin-danmu:serve start -d
php think douyin-danmu:serve stop
```

## 13. 风险与回退

| 风险 | 处理 |
|---|---|
| 去掉 jsdom 后签名被抖音拒绝 | 回退到 jsdom；或让 stub UA 与 jsdom 默认 UA 一致后重试 |
| protoc 无法下载 | 暂时保留旧命名空间，增加 PSR-4 映射，README 记录冲突风险 |
| Guzzle 8 行为不兼容 | 收窄到 `^7.0`，记录在 CHANGELOG |
| Workerman 5 行为不兼容 | 收窄到 `^4.1`；webman 2 暂不支持 |
| protobuf 5 与生成代码不兼容 | 收窄到 `^3.21 || ^4.0` |
| 框架自动发现未触发 | 文档给出 `package:discover` / `service:discover` / `plugin:install` 手动命令 |
| 同步 Guzzle 阻塞 Worker | v2.0 保持现状，README 记录；后续再换异步 HTTP |
| 硬编码 cookie 失效 | 默认不发送 cookie，用户通过配置注入 |
| `webmssdk.js` 授权风险 | 用户已接受；README 和 NOTICE 说明来源 |
| 发布后需要回滚 | `pre-v2.0` tag 和 `v2.0.0` tag 都可回退；webman 配置可由 `composer remove` 清理 |

## 14. 非目标 / 禁止事项

v2.0 不做：

- WS 端口鉴权、限流、IP 白名单
- HTTP 管理接口
- Swoole / Octane 适配
- 异步重写页面抓取
- 多房间复用同一个下游连接
- WebSocket 客户端 SDK
- Docker 镜像重构（`demo/Dockerfile` 保留，暂不发布新镜像）
- 修改 Douyin 消息字段或正常消息 JSON 结构

禁止：

- 不要把 `demo/`、`tests/`、`docs/` 打进 Composer dist，必须用 `.gitattributes export-ignore`。
- 不要在包 composer.json 里写 `post-package-install`，宿主项目才有意义。
- 不要直接删除 `demo/legacy/` 里的旧代码，先保留作参考。
- 不要提交 `vendor/`、`node_modules/`、`runtime/`、`.env`、日志。
- 不要在 `Core\*` 里调用任何框架 helper。
- 不要在一轮里完成所有 Phase，每个 Phase 结束必须停下汇报。

## 15. 新会话启动提示词

把下面这段直接发给新会话：

```text
读取 D:\phpCode\douyin-parse-danmu\docs\plans\douyin-danmu-v2.md，
按 Phase 1 开始实施。不要重新讨论方案；以计划为准，
如果发现计划与当前代码不一致，先记录偏差再继续。
完成 Phase 1 后停下汇报，等我确认再进入 Phase 2。
```

## 16. 执行记录与偏差

### Phase 0（本次补做）

开始 Phase 1 时发现 Phase 0 尚未执行（仓库仍是原 webman 结构），因此先按第 5 节补完 Phase 0，再执行 Phase 1。提交：

- `d1e3add chore: move legacy webman project to demo/ and signature sdk to bin/`

偏差：

- `demo/composer.json` 的 path repository 在分支上解析出 `dev-feat/v2-composer-package`，`"chenggx/douyin-danmu": "*"` 在默认 stable 下无法解析。已在 demo 中增加 `"minimum-stability": "dev"` + `"prefer-stable": true`。
- `symlink: false` 的 path repository 会把根包完整复制进 `demo/vendor/chenggx/douyin-danmu`，包含根 `vendor/`、`runtime/`、`CLAUDE.md` 等，且不会应用 `.gitattributes export-ignore`。`demo/vendor` 已被忽略，不影响提交，但 Phase 2 需要留意。
- `demo/Dockerfile` 只按计划把基础镜像改为 `php:8.2-cli`；其中的 buster 源改写、`cd websdk`、旧 `start.sh` 仍指向已迁移的旧流程，Phase 6 再处理。

### Phase 1（已完成）

提交：

- `e2c2e06 feat: add framework-agnostic core and standalone CLI`

验收结果（本机 PHP 8.4.3、Workerman 5.2.4、Guzzle 8.7.0、protobuf 5.37.0、Node 24.14.0）：

- `composer validate --strict` 通过。
- `src` / `bin` / `tests` 全部通过 `php -l`。
- PHPUnit：6 tests / 14 assertions 通过。
- `node bin/signature-server.js`：`/health` 返回 `ok`，`/signature` 返回非空签名。
- `php bin/douyin-danmu start` 监听 4200；发送 `{"url":"https://live.douyin.com/<房间号>"}` 可收到 `WebcastMemberMessage`、`WebcastRoomUserSeqMessage` 等 JSON。
- 缺少 url / 非法 host 返回 `{"type":"error",...}`；签名服务不可用时返回 error 且服务继续运行；同一连接重复发送 URL 可以正常切换。
- 计划中的测试房间 `619592756125` 当时已下播（status=4），实测改用 `513284597673`（直播中）与 `246210847567`（慢直播）。

计划未覆盖、执行时处理的偏差：

1. **Node 21+ 的 `global.navigator`**：Node 24 中 `navigator` 是只有 getter 的全局属性，计划里的 `global.navigator = {...}` 会直接抛 TypeError。已改用 `Object.defineProperty(global, 'navigator', ...)`。
2. **32 位 PHP 的 `mt_rand`**：本机 PHP 为 x86（32 位），`mt_rand(7300000000000000000, ...)` 的参数会变成 float 并报错。`Session::getUserUniqueId()` 改为拼接 19 位数字字符串，取值范围仍是 7.3e18–7.99e18。
3. **32 位 PHP 的 uint64 精度**：protobuf 读写 uint64 会出现 `Implicit conversion from float-string ... loses precision`，弹幕 JSON 中的 `roomId`/`msgId` 末几位可能与真实值不同。这是 32 位 PHP 的运行限制，64 位环境不受影响。
4. **protoc 生成数量**：protoc 25.4 生成 52 个顶层 PHP 文件 + 嵌套消息 `Rsp/F.php`，共 53 个 Proto 类，加上 `src/Metadata/Dy.php` 共 54 个 PHP 文件（旧代码也是 53 个 Proto 类）。与计划“54 个类”的表述略有出入。
5. **本机证书路径**：本机 `php.ini` 的 `openssl.cafile` 指向已迁走的 `C:\Users\ccc\Desktop\...`，测试时用 `php -d openssl.cafile=...` 启动。属于本地环境问题，不改代码。
6. `phpunit.xml` 按 PHPUnit 10.5 的 schema 编写；Phase 5 的 PHP 7.4 矩阵需要同时兼容 PHPUnit 9.6，届时再调整配置。
7. `.gitignore` 额外忽略根 `.phpunit.result.cache` 与根 `composer.lock`（库包不提交 lock）。

### Phase 2（已完成）

新增文件：

- `src/Install.php`
- `src/config/plugin/chenggx/douyin-danmu/app.php`
- `src/config/plugin/chenggx/douyin-danmu/process.php`

最终验证环境：PHP 8.2.0（x64）、webman-framework 1.5.27、Workerman 4.1.17、demo 通过 `php windows.php` 启动。

验收结果：

- 安装后自动生成 `demo/config/plugin/chenggx/douyin-danmu/{app.php,process.php}`。
- `php windows.php` 的 worker 列表出现 `plugin.chenggx.douyin-danmu.douyin-danmu websocket://0.0.0.0:4200`。
- 向 4200 发送直播链接，能收到 `WebcastMemberMessage`、`WebcastRoomUserSeqMessage` 等 JSON。
- `composer remove chenggx/douyin-danmu` 输出 `Remove config/plugin/chenggx/douyin-danmu`，目录被清理；重新 `composer require` 后配置恢复。

偏差：

1. **`app.php` 必须有 `enable => true`**：webman 的 `Config::loadFromDir()` 对子目录配置要求同目录 `app.php` 的 `enable` 为真，否则整个插件目录（包括 `process.php`）会被跳过。计划 7.3 的模板漏了这一项，已补上。
2. **path repository 不能用 `symlink: false`**：`demo/` 位于包根目录内，Composer 不允许把包安装到自身源码树内部，更新时会报 `cannot install ... inside its source`。已改为默认 symlink 策略；Windows 上 Composer 会创建 junction。
3. **demo 固定 `workerman/webman-framework: 1.5.*` + `workerman/workerman: 4.1.*`**：
   - Workerman 4.2.2 修改了 `Request::file()` 签名，导致 webman 1.5 直接编译失败。
   - 计划 7.7 的“webman 1.5 + `php windows.php` 会启动 plugin process”在本机成立；`support\App` 中的 Windows 限制只影响 `start.php start`，`windows.php` 会单独拉起插件进程。
4. **demo 用 PHP 8.2 运行**：PHP 8.4 下 webman 1.5 的隐式 nullable 弃用告警会被 webman 的 error handler 转成 `ErrorException`，进程反复重启。已在 `demo/composer.json` 增加 `config.platform.php = 8.2.0`，并用 PHP 8.2 重新解析依赖（symfony/console 降到 7.4）。
5. **webman 2.x 尚未验证**：本机没有可用的 WSL 发行版和 Docker，webman 2.x + Workerman 5 需要 Linux 环境。留到 Phase 5 的兼容性矩阵处理。
6. 卸载时 Composer 提示 source 仍存在（junction 的删除提示），属于 Windows junction 的表现，不影响配置清理；重新安装正常。

### Phase 3（已完成）

新增文件：

- `src/Laravel/DouyinDanmuServiceProvider.php`
- `src/Laravel/ServeCommand.php`
- `config/laravel/douyin-danmu.php`

验证环境：PHP 8.2.0、Laravel 11.57.2、Workerman 5.2.4、Node 24。

验收结果：

- `composer require` 后 Laravel 自动发现包，`php artisan list` 可见 `douyin-danmu:serve`。
- `php artisan package:discover` 输出 `chenggx/douyin-danmu ... DONE`。
- `php artisan vendor:publish --tag=douyin-danmu` 成功复制到 `config/douyin-danmu.php`。
- `php artisan douyin-danmu:serve start` 启动 4200，向直播间发送链接可收到 `WebcastMemberMessage`、`WebcastRoomUserSeqMessage` 等 JSON。
- `status` / `stop` 在 Windows 下按保护逻辑返回提示，不会误启动服务。

偏差：

1. **配置键缺失**：计划 8.3 直接访问 `$options['pid_file']`，但 8.4 的配置模板没有这些键；Laravel 会把未定义下标告警转成 `ErrorException`。已改为 `$options['pid_file'] ?? null`。
2. **增加 Windows 保护**：Workerman 4/5 的 `parseCommand()` 在非 Linux 平台直接返回，`stop`/`status` 会退化成“启动服务”。因此在 Windows 下对非 `start` 动作直接提示并返回 1。
3. **start/stop/status 完整闭环未在 Windows 验证**：需要 Linux 环境，留到 Phase 5 的 CI 矩阵。
4. 本次只验证了 Laravel 11；Laravel 8/10/12/13 留到 Phase 5。
5. 测试项目因网络超时用 `composer install --no-dev` 完成，不影响包本身。

### Phase 4（已完成）

新增文件：

- `src/ThinkPHP/DouyinDanmuService.php`
- `src/ThinkPHP/ServeCommand.php`
- `config/thinkphp/douyin-danmu.php`

验证环境：

- ThinkPHP 8.1.4 + PHP 8.2.0 + Workerman 5.2.4
- ThinkPHP 6.1.5 + PHP 8.0.23 + Workerman 4.2.2

验收结果：

- `composer require` 后 `php think service:discover` 自动执行，`vendor/services.php` 包含 `Chenggx\DouyinDanmu\ThinkPHP\DouyinDanmuService`。
- `php think list` 可见 `douyin-danmu:serve`。
- 宿主项目没有 `config/douyin-danmu.php` 时，Service 从包内模板加载配置。
- `php think douyin-danmu:serve start` 监听 4200；两个 ThinkPHP 版本都能收到 `WebcastMemberMessage`、`WebcastRoomUserSeqMessage` 等 JSON。

偏差：

1. **配置键区分**：计划中读取 `$options['pid_file']` 的方式已改为 `$options['pid_file'] ?? null`，避免宿主开启严格错误处理时报错。
2. **增加 Windows 保护**：与 Laravel 相同，Windows 下非 `start` 动作直接提示并返回 1，避免 `stop/status` 退化成启动服务。
3. **start/stop/status 完整闭环未在 Windows 验证**，留到 Phase 5 的 Linux CI。
4. ThinkPHP 6.1 实测使用 Workerman 4.2.2；这与 webman 1.5 不兼容的 4.2.2 无关，纯 CLI 场景正常。

### Phase 5（已完成）

新增文件：

- `.github/workflows/ci.yml`：`composer validate --strict`、PHP 语法检查、PHPUnit 矩阵（PHP 7.4/8.0/8.1/8.2/8.3/8.4，含 Workerman 4.1/5.x、Guzzle 7/8、protobuf 3/4/5 组合）、Node 18/20/22/24 签名服务测试。
- `.github/workflows/framework-smoke.yml`：手动触发或 `v*` tag 触发，覆盖 Laravel 8/10/11/12/13、ThinkPHP 6.1/8.1、webman 1.5/2.x 的安装、命令注册和 start/status/stop。
- 原 `.github/workflows/main.yml` 保留不变。

本地矩阵结果（全部通过，6 tests / 14 assertions）：

| PHP | Workerman | protobuf | Guzzle | PHPUnit |
|---|---|---|---|---|
| 7.4.33 | 4.1.17 | 4.31.1 | 8.7.0 | 9.6.39 |
| 7.4.33（固定旧版） | 4.1.17 | 3.25.9 | 7.18.0 | 9.6.39 |
| 8.0.23 | 4.2.2 | 4.31.1 | 8.7.0 | 9.6.39 |
| 8.1.10 | 5.2.4 | 4.33.6 | 8.7.0 | 10.5.67 |
| 8.1.10（固定旧版） | 4.2.2 | 3.25.9 | 7.18.0 | 10.5.67 |
| 8.2.0 | 5.2.4 | 5.37.0 | 8.7.0 | 10.5.67 |
| 8.4.3 | 5.2.4 | 5.37.0 | 8.7.0 | 10.5.67 |

结论：`workerman/workerman: ^4.1 || ^5.0`、`guzzlehttp/guzzle: ^7.0 || ^8.0`、`google/protobuf: ^3.21 || ^4.0 || ^5.0` 三个约束暂时不需要收窄。PHPUnit 9.6 与 10.5 都能直接使用现有 `phpunit.xml`。

未能在本机验证、交给 CI 的项：

- PHP 8.3（本机未安装）。
- Node 18/20/22（本机只有 Node 24）。
- Laravel 8/10/12/13、webman 2.x 的安装与 start/stop/status（需要 Linux；由 `framework-smoke.yml` 覆盖）。
- Laravel/ThinkPHP 在 Linux 下的完整 `start/status/stop` 闭环（Windows 只验证到前台 start 与保护逻辑）。

偏差：

1. 计划 10.3 的“PHP 8.1 + Workerman 5.2 + protobuf 5.37”组合不可实现：protobuf 5.x 要求 PHP >=8.2。已用 PHP 8.2 覆盖 protobuf 5.37，PHP 8.1 覆盖 protobuf 4.33。
2. 本机 PHP 8.4 是 32 位，仅用于语法/单元测试；CI 使用 64 位多版本矩阵。
3. `framework-smoke.yml` 是本机无法执行的 GitHub Actions 配置，需要在推送后手动触发确认。

### Phase 6（发布）

发布文档：

- 新增根 `README.md`、`CHANGELOG.md`；`LICENSE` 追加 chenggx 版权行。
- `bin/webmssdk.js` 增加来源、版权和授权风险说明。
- `demo/README.md` 改为 webman 示例说明；`demo/Dockerfile` 标注为 v1 旧配置、不再维护。
- 重写根 `CLAUDE.md`；`docs/` 纳入版本库。
- 提交：`ef8c646 docs: prepare v2.0.0 release documentation`。

安全收窄（用户确认）：

- 首次 PR CI 发现 `google/protobuf` 3.x 全系列受 CVE-2026-6409（高危 DoS）影响，
  修复版 4.33.6 要求 PHP >= 8.1。经用户确认，v2.0.0 收紧为：
  - `php: >=8.1`
  - `google/protobuf: ^4.33.6 || ^5.0`
  - PHPUnit 只保留 `^10.5`
- 同步更新 CI 矩阵（PHP 8.1–8.4）、README、CHANGELOG、`demo/composer.json`、`CLAUDE.md`。
- 这意味着计划中 PHP 7.4/8.0 的支持目标被安全原因放弃。

发布执行结果：

- PR #9 已合并到 `main`（merge commit `89c7707`），合并前 CI 22/22 全部成功。
- 框架 smoke test 手动触发后 9/9 成功：
  - Laravel 8（PHP 8.1）、10（8.1）、11（8.2）、12（8.2）、13（8.3）
  - ThinkPHP 6.1（8.1）、8.1（8.2）
  - webman 1.5（8.1）、2.x（8.2）
- `v2.0.0` tag 已创建并推送，指向 `f596734`。
- 用 VCS repository 从 tag 全新安装验证：解析为 `v2.0.0`，`demo/`、`tests/`、`docs/` 未进入安装包；
  用安装包内的签名服务和 `vendor/bin/douyin-danmu` 实测收到弹幕 JSON。
- Packagist 提交需要用户本人的 Packagist 账号，尚未执行。

Phase 6 偏差：

1. 由于最低 PHP 升到 8.1，smoke 矩阵中 Laravel 8 和 ThinkPHP 6.1 改用 PHP 8.1 运行，
   不再是计划里的 PHP 7.4/8.0。
2. 新版 Composer 默认阻止带安全公告的旧框架版本。`framework-smoke.yml` 在兼容性测试中
   显式设置 `policy.advisories.block=false`，仅用于验证旧框架集成，不代表推荐使用这些版本。
3. `demo/` 根目录原有的 `runtime/.gitignore` 和 `CLAUDE.md` 未被 `.gitattributes` 排除，
   会出现在 Composer 安装包中；不影响运行，暂未为改这一点移动已发布的 tag。
