// 无头 Edge + CDP 截图：验证高德真实地图并采集演示截图
// 用法：node capture_demo.mjs <输出目录>
import { spawn } from 'node:child_process';
import { mkdir, writeFile } from 'node:fs/promises';
import path from 'node:path';

const EDGE = 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe';
const BASE = 'http://localhost:5173';
const PORT = 9334;
const outDir = process.argv[2];
if (!outDir) {
  console.error('usage: node capture_demo.mjs <outDir>');
  process.exit(1);
}
await mkdir(outDir, { recursive: true });

const edge = spawn(EDGE, [
  '--headless=new',
  '--disable-gpu',
  '--no-first-run',
  '--no-default-browser-check',
  `--remote-debugging-port=${PORT}`,
  '--user-data-dir=' + path.join(process.env.TEMP || '/tmp', 'mallnav-demo-profile'),
  'about:blank'
], { stdio: 'ignore' });

const sleep = (ms) => new Promise(r => setTimeout(r, ms));

async function waitEndpoint() {
  for (let i = 0; i < 60; i++) {
    try {
      const res = await fetch(`http://127.0.0.1:${PORT}/json/version`);
      if (res.ok) return;
    } catch { /* not ready */ }
    await sleep(300);
  }
  throw new Error('CDP endpoint not ready');
}

async function newTarget() {
  const res = await fetch(`http://127.0.0.1:${PORT}/json/new?about:blank`, { method: 'PUT' });
  return res.json();
}

function cdp(wsUrl) {
  const ws = new WebSocket(wsUrl);
  let id = 0;
  const pending = new Map();
  ws.addEventListener('message', (ev) => {
    const msg = JSON.parse(ev.data);
    if (msg.id && pending.has(msg.id)) {
      const { resolve, reject } = pending.get(msg.id);
      pending.delete(msg.id);
      msg.error ? reject(new Error(msg.error.message)) : resolve(msg.result);
    }
  });
  const ready = new Promise((resolve, reject) => {
    ws.addEventListener('open', resolve);
    ws.addEventListener('error', reject);
  });
  const send = (method, params = {}) => new Promise((resolve, reject) => {
    const mid = ++id;
    pending.set(mid, { resolve, reject });
    ws.send(JSON.stringify({ id: mid, method, params }));
  });
  return { ready, send, ws };
}

const shots = [
  { name: 'demo-home', url: '/', wait: 2200 },
  { name: 'demo-merchants', url: '/merchants', wait: 1800 },
  { name: 'demo-detail-starbucks', url: '/merchants/4', wait: 9500 },
  { name: '04-navigation-map', url: '/navigate/4', wait: 10000 }
];

let failures = 0;
try {
  await waitEndpoint();
  for (const shot of shots) {
    const target = await newTarget();
    const { ready, send, ws } = cdp(target.webSocketDebuggerUrl);
    await ready;
    await send('Page.enable');
    await send('Network.enable');
    await send('Emulation.setDeviceMetricsOverride', { width: 1440, height: 900, deviceScaleFactor: 1, mobile: false });
    await send('Page.navigate', { url: BASE + shot.url });
    await sleep(shot.wait);
    const { result: titleRes } = await send('Runtime.evaluate', { expression: 'document.title', returnByValue: true });
    const { data } = await send('Page.captureScreenshot', { format: 'png' });
    await writeFile(path.join(outDir, shot.name + '.png'), Buffer.from(data, 'base64'));
    console.log(`${shot.name}\ttitle=${titleRes.value}`);
    ws.close();
    await fetch(`http://127.0.0.1:${PORT}/json/close/${target.id}`).catch(() => {});
  }
} catch (e) {
  failures++;
  console.error('FATAL:', e.message);
} finally {
  edge.kill();
}
process.exit(failures ? 1 : 0);
