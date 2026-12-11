# Changelog

所有重要变更记录在此文件。

## 未发布

### 文档

- README 整体重写：按“签名服务 → 弹幕服务 → 客户端连接”组织快速开始，
  各框架单独列出 Linux / Windows 启动方式，补充配置项、常见问题与错误说明。

## 2.0.2 - 2026-12-11

### 修复

- 宿主项目的 `package.json` 含 `"type": "module"`（如 Laravel 13）时，
  `bin/signature-server.js` 被当作 ESM 加载而报 `require is not defined`。
  新增 `bin/package.json` 显式声明该目录为 CommonJS。

## 2.0.1 - 2026-12-11

### 修复

- 签名服务屏蔽 `webmssdk.js` 使用旧版 `Buffer()` 触发的 Node.js `DEP0005` 弃用警告。

### 文档

- README 补充全部已解析 webcast 消息类型的说明与关键字段。

## 2.0.0 - 2026-12-11

### 新增

- 发布为 Composer 包 `chenggx/douyin-danmu`，可作为库被其他项目依赖。
- 四种启动入口：
  - webman：自动注册插件进程，`php start.php start`
  - Laravel：`php artisan douyin-danmu:serve`
  - ThinkPHP：`php think douyin-danmu:serve`
  - 任意 PHP：`vendor/bin/douyin-danmu`
- `bin/signature-server.js`：不依赖 jsdom / npm 的独立签名服务，支持 `/health`、`SIGNATURE_HOST`、`SIGNATURE_PORT`。
- `src/Core`：框架无关的 `Config`、`Runner`、`Server`、`Session`、`MessageParser`。
- 统一的 `{"type":"error","message":"..."}` 错误返回；签名服务不可用、URL 非法、抓取失败时服务不退出。
- 客户端断开时关闭上游连接；同一客户端重复发送 URL 时先关闭旧连接。
- 单元测试与 GitHub Actions：
  - PHPUnit 矩阵（PHP 8.1–8.4）
  - Workerman 4.1 / 5.x、Guzzle 7/8、protobuf 4/5 组合
  - Node 18/20/22/24 签名服务测试
  - Laravel / ThinkPHP / webman 手动 smoke test

### 变更

- 目录结构改为 Composer 包布局：`src/`、`bin/`、`config/`、`demo/`、`tests/`。
- 原 webman 项目移动到 `demo/`，作为可运行示例；旧入口和生成代码保留在 `demo/legacy/` 仅供参考。
- protobuf 代码重新生成到 `Chenggx\DouyinDanmu\Proto` 和 `Chenggx\DouyinDanmu\Metadata`。
- 签名服务从 `websdk/`（jsdom + npm）迁移为 `bin/signature-server.js`（无 npm 依赖）。
- webman 插件配置改为 `config/plugin/chenggx/douyin-danmu/`，包含 `enable => true` 与 process 注册。

### 不兼容变更

- 旧的 `php webman test:test start` 入口已移除，改用新的四种入口之一。
- 旧的 `Douyin\`、`GPBMetadata\` 命名空间不再自动加载，统一为 `Chenggx\DouyinDanmu\Proto` / `Chenggx\DouyinDanmu\Metadata`。
- `websdk/` 目录及 `npm install` 流程已移除。
- 最低 PHP 版本提升到 8.1。
- protobuf 约束改为 `^4.33.6 || ^5.0`，不再支持 protobuf 3.x：3.x 全系列受
  [CVE-2026-6409](https://github.com/advisories/GHSA-p2gh-cfq4-4wjc)（高危 DoS）影响，
  修复版本要求 PHP >= 8.1。

### 已知限制

- Windows 下 Workerman 不支持守护进程、`stop`、`status`，只能前台运行。
- 页面抓取仍是同步 Guzzle 请求，会阻塞 Worker。
- 依赖 Node.js 签名服务；`bin/webmssdk.js` 的版权归字节跳动所有，仅用于学习研究。
