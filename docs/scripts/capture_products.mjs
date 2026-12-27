// 无头 Edge + CDP：商品模块四页截图 + 关键内容断言
// 用法：node capture_products.mjs <输出目录> <商家PHPSESSID> <管理员PHPSESSID>
import { spawn } from 'node:child_process';
import { mkdir, writeFile } from 'node:fs/promises';
import path from 'node:path';

const EDGE = 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe';
const BASE = 'http://localhost:5173';
const PORT = 9335;
const [outDir, shopSid, adminSid] = process.argv.slice(2);
if (!outDir || !shopSid || !adminSid) {
  console.error('usage: node capture_products.mjs <outDir> <shopSid> <adminSid>');
  process.exit(1);
}
await mkdir(outDir, { recursive: true });

const edge = spawn(EDGE, [
  '--headless=new',
  '--disable-gpu',
  '--no-first-run',
  '--no-default-browser-check',
  `--remote-debugging-port=${PORT}`,
  '--user-data-dir=' + path.join(process.env.TEMP || '/tmp', 'mallnav-products-profile'),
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
  {
    name: 'demo-merchant-products',
    url: '/merchant-console/products',
    sid: shopSid,
    wait: 2600,
    mustInclude: ['商品管理', '云朵奶绿', '待审核']
  },
  {
    name: 'demo-admin-products',
    url: '/admin/products?audit_status=0',
    sid: adminSid,
    wait: 2600,
    mustInclude: ['商品审核', '桂花乌龙茶', '待审核']
  },
  {
    name: 'demo-detail-tea-shop',
    url: '/merchants/1',
    sid: '',
    wait: 9500,
    scrollSelector: '.product-card',
    mustInclude: ['在售商品', '云朵奶绿', '杨枝甘露']
  },
  {
    name: 'demo-search-tea',
    url: '/merchants?keyword=' + encodeURIComponent('茶'),
    sid: '',
    wait: 2600,
    mustInclude: ['在售', '茉莉花茶', '茶百道']
  }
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
    if (shot.sid) {
      await send('Network.setCookie', { name: 'PHPSESSID', value: shot.sid, domain: 'localhost', path: '/' });
    } else {
      await send('Network.clearBrowserCookies');
    }
    await send('Page.navigate', { url: BASE + shot.url });
    await sleep(shot.wait);
    if (shot.scrollSelector) {
      await send('Runtime.evaluate', {
        expression: `document.querySelector(${JSON.stringify(shot.scrollSelector)})?.scrollIntoView({ block: 'center' })`
      });
      await sleep(600);
    }
    const { result: textRes } = await send('Runtime.evaluate', {
      expression: 'document.body ? document.body.innerText : ""',
      returnByValue: true
    });
    const text = textRes.value || '';
    const missing = shot.mustInclude.filter((kw) => !text.includes(kw));
    const { data } = await send('Page.captureScreenshot', { format: 'png' });
    await writeFile(path.join(outDir, shot.name + '.png'), Buffer.from(data, 'base64'));
    if (missing.length) {
      failures++;
      console.log(`${shot.name}\tMISSING: ${missing.join(' | ')}`);
    } else {
      console.log(`${shot.name}\tOK`);
    }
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
