// 验证真实地图与步行路线渲染（新 Key），并补拍报告图
import { spawn } from 'node:child_process';
import { mkdir, writeFile } from 'node:fs/promises';
import path from 'node:path';

const EDGE = 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe';
const BASE = 'http://localhost:5173';
const PORT = 9335;
const outDir = process.argv[2] || '.';
await mkdir(outDir, { recursive: true });

const edge = spawn(EDGE, [
  '--headless=new',
  '--use-angle=swiftshader',
  '--enable-unsafe-swiftshader',
  '--no-first-run',
  '--no-default-browser-check',
  `--remote-debugging-port=${PORT}`,
  '--user-data-dir=' + path.join(process.env.TEMP || '/tmp', 'mallnav-mapverify-profile'),
  'about:blank'
], { stdio: 'ignore' });

const sleep = (ms) => new Promise(r => setTimeout(r, ms));

async function waitEndpoint() {
  for (let i = 0; i < 60; i++) {
    try {
      const res = await fetch(`http://127.0.0.1:${PORT}/json/version`);
      if (res.ok) return;
    } catch { }
    await sleep(300);
  }
  throw new Error('CDP endpoint not ready');
}

function cdp(wsUrl) {
  const ws = new WebSocket(wsUrl);
  let id = 0;
  const pending = new Map();
  const logs = [];
  ws.addEventListener('message', (ev) => {
    const msg = JSON.parse(ev.data);
    if (msg.id && pending.has(msg.id)) {
      const { resolve, reject } = pending.get(msg.id);
      pending.delete(msg.id);
      msg.error ? reject(new Error(msg.error.message)) : resolve(msg.result);
    } else if (msg.method === 'Runtime.consoleAPICalled') {
      logs.push('[console.' + msg.params.type + '] ' + msg.params.args.map(a => a.value ?? a.description ?? '').join(' '));
    } else if (msg.method === 'Log.entryAdded') {
      logs.push('[log.' + msg.params.entry.level + '] ' + msg.params.entry.text.slice(0, 200));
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
  return { ready, send, ws, logs };
}

const targets = [
  { name: '03b-merchant-detail-map', url: '/merchants/4', wait: 9000 },
  { name: '04-navigation-route', url: '/navigate/4', wait: 14000 }
];

let failures = 0;
try {
  await waitEndpoint();
  for (const t of targets) {
    const res = await fetch(`http://127.0.0.1:${PORT}/json/new?about:blank`, { method: 'PUT' });
    const target = await res.json();
    const { ready, send, ws, logs } = cdp(target.webSocketDebuggerUrl);
    await ready;
    await send('Page.enable');
    await send('Runtime.enable');
    await send('Log.enable');
    await send('Emulation.setDeviceMetricsOverride', { width: 1440, height: 900, deviceScaleFactor: 1, mobile: false });
    await send('Page.navigate', { url: BASE + t.url });
    await sleep(t.wait);
    const { result } = await send('Runtime.evaluate', {
      expression: `JSON.stringify({
        canvases: document.querySelectorAll('canvas').length,
        markers: document.querySelectorAll('.amap-marker').length,
        routes: document.querySelectorAll('.amap-overlay-route, .amap-route').length,
        failedText: document.body.innerText.includes('地图加载失败') || document.body.innerText.includes('路线规划暂时失败'),
        stepsLoaded: document.body.innerText.includes('全程距离')
      })`,
      returnByValue: true
    });
    const { data } = await send('Page.captureScreenshot', { format: 'png' });
    await writeFile(path.join(outDir, t.name + '.png'), Buffer.from(data, 'base64'));
    console.log(t.name, result.value);
    for (const line of logs.filter(l => !l.includes('[vite]') && !l.includes('favicon') && !l.includes('auth/me'))) console.log('  ', line.slice(0, 300));
    ws.close();
    await fetch(`http://127.0.0.1:${PORT}/json/close/${target.id}`).catch(() => { });
  }
} catch (e) {
  failures++;
  console.error('FATAL:', e.message);
} finally {
  edge.kill();
}
process.exit(failures ? 1 : 0);
