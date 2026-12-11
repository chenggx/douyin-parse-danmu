#!/usr/bin/env node
'use strict';

process.noDeprecation = true;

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
Object.defineProperty(global, 'navigator', {
    configurable: true,
    writable: true,
    value: {
        userAgent: 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36 Edg/126.0.0.0',
        language: 'zh-CN',
        platform: 'Win32'
    }
});

const http = require('http');
const getSignature = require('./webmssdk.js');

const host = process.env.SIGNATURE_HOST || '127.0.0.1';
const port = parseInt(process.env.SIGNATURE_PORT || '3010', 10);
const maxBodySize = 64 * 1024;

const server = http.createServer((req, res) => {
    if (req.method === 'GET' && req.url === '/health') {
        res.writeHead(200, { 'Content-Type': 'text/plain' });
        res.end('ok');
        return;
    }

    if (req.method === 'POST' && req.url === '/signature') {
        const chunks = [];
        let size = 0;
        let rejected = false;

        req.on('data', (chunk) => {
            if (rejected) {
                return;
            }
            size += chunk.length;
            if (size > maxBodySize) {
                rejected = true;
                res.writeHead(413, { 'Content-Type': 'text/plain' });
                res.end('Payload Too Large');
                return;
            }
            chunks.push(chunk);
        });

        req.on('end', () => {
            if (rejected) {
                return;
            }
            try {
                const signature = getSignature(Buffer.concat(chunks).toString());
                res.writeHead(200, { 'Content-Type': 'text/plain' });
                res.end(signature);
            } catch (err) {
                res.writeHead(500, { 'Content-Type': 'text/plain' });
                res.end('Error');
            }
        });
        return;
    }

    res.writeHead(404, { 'Content-Type': 'text/plain' });
    res.end('Not Found');
});

server.listen(port, host, () => {
    console.log(`Signature server listening on http://${host}:${port}`);
});

process.on('SIGTERM', () => server.close(() => process.exit(0)));
process.on('SIGINT', () => server.close(() => process.exit(0)));
