// CDP 交互截图：审核弹窗、评价回复弹窗
import { spawn } from 'node:child_process';
import { mkdir, writeFile } from 'node:fs/promises';
import path from 'node:path';

const EDGE = 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe';
const BASE = 'http://mallnav.test';
const PORT = 9334;
const [outDir, , shopSess, adminSess] = process.argv.slice(2);
await mkdir(outDir, { recursive: true });

const edge = spawn(EDGE, [
  '--headless=new', '--disable-gpu', '--no-first-run', '--no-default-browser-check',
  `--remote-debugging-port=${PORT}`,
  '--user-data-dir=' + path.join(process.env.TEMP || '/tmp', 'mallnav-shot-profile2'),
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

const steps = [
  {
    name: '20-admin-audit-dialog', sess: adminSess,
    url: '/admin/merchants', wait: 1600,
    click: `(() => {
      const rows = [...document.querySelectorAll('.el-table__body tr')];
      const row = rows.find(r => r.textContent.includes('苏宁易购'));
      if (!row) return 'row not found';
      const btn = [...row.querySelectorAll('button, .el-button')].find(b => b.textContent.trim() === '审核');
      if (!btn) return 'btn not found';
      btn.click(); return 'ok';
    })()`,
    after: 800
  },
  {
    name: '21-merchant-reply-dialog', sess: shopSess,
    url: '/merchant-console/comments', wait: 1600,
    click: `(() => {
      const btn = [...document.querySelectorAll('.el-table__body button, .el-table__body .el-button')]
        .find(b => b.textContent.trim() === '回复');
      if (!btn) return 'btn not found';
      btn.click(); return 'ok';
    })()`,
    after: 800
  }
];

try {
  await waitEndpoint();
  for (const s of steps) {
    const target = await newTarget();
    const { ready, send, ws } = cdp(target.webSocketDebuggerUrl);
    await ready;
    await send('Page.enable');
    await send('Network.enable');
    await send('Emulation.setDeviceMetricsOverride', { width: 1440, height: 900, deviceScaleFactor: 1, mobile: false });
    if (s.sess) {
      await send('Network.setCookie', { name: 'PHPSESSID', value: s.sess, domain: 'mallnav.test', path: '/', httpOnly: true });
    }
    await send('Page.navigate', { url: BASE + s.url });
    await sleep(s.wait);
    const { result } = await send('Runtime.evaluate', { expression: s.click, returnByValue: true });
    await sleep(s.after || 500);
    const { data } = await send('Page.captureScreenshot', { format: 'png' });
    await writeFile(path.join(outDir, s.name + '.png'), Buffer.from(data, 'base64'));
    console.log(`${s.name}\tclick=${result.value}`);
    ws.close();
    await fetch(`http://127.0.0.1:${PORT}/json/close/${target.id}`).catch(() => {});
  }
} catch (e) {
  console.error('FATAL:', e.message);
} finally {
  edge.kill();
}
