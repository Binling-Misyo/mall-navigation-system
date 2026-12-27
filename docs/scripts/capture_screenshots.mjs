// 无头 Edge + CDP 截图采集：用于报告配图与生产构建可视验收
// 用法：node capture_screenshots.mjs <输出目录> <user_sess> <shop_sess> <admin_sess>
import { spawn } from 'node:child_process';
import { mkdir, writeFile } from 'node:fs/promises';
import path from 'node:path';

const EDGE = 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe';
const BASE = 'http://mallnav.test';
const PORT = 9333;
const [outDir, userSess, shopSess, adminSess] = process.argv.slice(2);
if (!outDir) {
  console.error('usage: node capture_screenshots.mjs <outDir> [userSess] [shopSess] [adminSess]');
  process.exit(1);
}
await mkdir(outDir, { recursive: true });

const edge = spawn(EDGE, [
  '--headless=new',
  '--disable-gpu',
  '--no-first-run',
  '--no-default-browser-check',
  `--remote-debugging-port=${PORT}`,
  '--user-data-dir=' + path.join(process.env.TEMP || '/tmp', 'mallnav-shot-profile'),
  '--host-resolver-rules=MAP mallnav.test 127.0.0.1',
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
  const events = [];
  ws.addEventListener('message', (ev) => {
    const msg = JSON.parse(ev.data);
    if (msg.id && pending.has(msg.id)) {
      const { resolve, reject } = pending.get(msg.id);
      pending.delete(msg.id);
      msg.error ? reject(new Error(msg.error.message)) : resolve(msg.result);
    } else if (msg.method) {
      events.push(msg);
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
  return { ready, send, ws, events };
}

const shots = [
  { name: '01-home', url: '/', sess: null, wait: 1600 },
  { name: '02-merchants', url: '/merchants', sess: null, wait: 1400 },
  { name: '03-merchant-detail', url: '/merchants/1', sess: null, wait: 1600 },
  { name: '04-navigation-fallback', url: '/navigate/1', sess: null, wait: 1400 },
  { name: '05-login', url: '/login', sess: null, wait: 900 },
  { name: '06-register', url: '/register', sess: null, wait: 900 },
  { name: '07-user-center', url: '/user', sess: userSess, wait: 1600 },
  { name: '08-merchant-dashboard', url: '/merchant-console/dashboard', sess: shopSess, wait: 1800 },
  { name: '09-merchant-shop', url: '/merchant-console/shop', sess: shopSess, wait: 1800 },
  { name: '10-merchant-promotions', url: '/merchant-console/promotions', sess: shopSess, wait: 1500 },
  { name: '11-merchant-comments', url: '/merchant-console/comments', sess: shopSess, wait: 1500 },
  { name: '12-admin-dashboard', url: '/admin/dashboard', sess: adminSess, wait: 2000 },
  { name: '13-admin-merchants', url: '/admin/merchants', sess: adminSess, wait: 1500 },
  { name: '14-admin-users', url: '/admin/users', sess: adminSess, wait: 1500 },
  { name: '15-admin-categories', url: '/admin/categories', sess: adminSess, wait: 1200 },
  { name: '16-admin-comments', url: '/admin/comments', sess: adminSess, wait: 1500 },
  { name: '17-admin-notices', url: '/admin/notices', sess: adminSess, wait: 1200 },
  { name: '18-admin-settings', url: '/admin/settings', sess: adminSess, wait: 1200 },
  { name: '19-404', url: '/no-such-page', sess: null, wait: 900 }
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
    if (shot.sess) {
      await send('Network.setCookie', { name: 'PHPSESSID', value: shot.sess, domain: 'mallnav.test', path: '/', httpOnly: true });
    }
    await send('Page.navigate', { url: BASE + shot.url });
    await sleep(shot.wait);
    const { result: titleRes } = await send('Runtime.evaluate', { expression: 'document.title', returnByValue: true });
    const { data } = await send('Page.captureScreenshot', { format: 'png' });
    await writeFile(path.join(outDir, shot.name + '.png'), Buffer.from(data, 'base64'));
    const { result: urlRes } = await send('Runtime.evaluate', { expression: 'location.pathname', returnByValue: true });
    console.log(`${shot.name}\t${urlRes.value}\ttitle=${titleRes.value}`);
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
