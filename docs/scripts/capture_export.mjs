// 验证管理端 CSV 导出：点击导出按钮 → 检查下载文件落盘与内容
import { spawn } from 'node:child_process';
import { mkdir, readFile, readdir } from 'node:fs/promises';
import path from 'node:path';

const EDGE = 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe';
const BASE = 'http://mallnav.test';
const PORT = 9335;
const [outDir, , , adminSess] = process.argv.slice(2);
const dlDir = path.resolve(outDir, '../exports');
await mkdir(outDir, { recursive: true });
await mkdir(dlDir, { recursive: true });

const edge = spawn(EDGE, [
  '--headless=new', '--disable-gpu', '--no-first-run', '--no-default-browser-check',
  `--remote-debugging-port=${PORT}`,
  '--user-data-dir=' + path.join(process.env.TEMP || '/tmp', 'mallnav-shot-profile3'),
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

const jobs = [
  { name: '13-admin-merchants', url: '/admin/merchants', btn: '导出 CSV', file: 'merchants_' },
  { name: '16-admin-comments', url: '/admin/comments', btn: '导出 CSV', file: 'comments_' }
];

try {
  await waitEndpoint();
  for (const job of jobs) {
    const target = await newTarget();
    const { ready, send, ws } = cdp(target.webSocketDebuggerUrl);
    await ready;
    await send('Page.enable');
    await send('Network.enable');
    await send('Emulation.setDeviceMetricsOverride', { width: 1440, height: 900, deviceScaleFactor: 1, mobile: false });
    await send('Network.setCookie', { name: 'PHPSESSID', value: adminSess, domain: 'mallnav.test', path: '/', httpOnly: true });
    try {
      await send('Browser.setDownloadBehavior', { behavior: 'allow', downloadPath: dlDir });
    } catch {
      await send('Page.setDownloadBehavior', { behavior: 'allow', downloadPath: dlDir });
    }
    await send('Page.navigate', { url: BASE + job.url });
    await sleep(1800);
    const { result } = await send('Runtime.evaluate', {
      expression: `(() => {
        const btn = [...document.querySelectorAll('button')].find(b => b.textContent.includes('导出 CSV'));
        if (!btn) return 'btn not found';
        btn.click(); return 'ok';
      })()`, returnByValue: true
    });
    await sleep(1800);
    const { data } = await send('Page.captureScreenshot', { format: 'png' });
    const { writeFile } = await import('node:fs/promises');
    await writeFile(path.join(outDir, job.name + '.png'), Buffer.from(data, 'base64'));
    const files = (await readdir(dlDir)).filter(f => f.startsWith(job.file));
    console.log(`${job.name}\tclick=${result.value}\tdownloaded=${files.join(',') || 'NONE'}`);
    if (files.length) {
      const text = await readFile(path.join(dlDir, files[0]), 'utf8');
      console.log('  head: ' + text.split('\n').slice(0, 2).join(' | ').slice(0, 160));
    }
    ws.close();
    await fetch(`http://127.0.0.1:${PORT}/json/close/${target.id}`).catch(() => {});
  }
} catch (e) {
  console.error('FATAL:', e.message);
} finally {
  edge.kill();
}
