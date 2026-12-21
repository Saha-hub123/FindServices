/**
 * Benchmark Pilar 3 - Agyemang et al. (2022) Point-to-Point RTT & PDU Overhead
 * Parameter persis jurnal Section 5:
 * - 21 ukuran payload: 0 s.d. 1000 bytes (kenaikan 50 bytes)
 * - HTTP Polling Request-Response (GET /api/benchmark/echo-payload?bytes=N)
 *   vs Full-Duplex WebSocket Push (POST /api/test-latency -> Reverb ws://127.0.0.1:8080)
 *
 * Jalankan: node proyek3/algoritma/pilar_3_websocket_polling/benchmarks/pilar3_agyemang_rtt_sweep.mjs
 */

import fs from 'node:fs';
import http from 'node:http';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const BASE_URL = process.env.BASE_URL || 'http://findservices.test';
const WS_URL = process.env.WS_URL || 'ws://127.0.0.1:8080/app/icocmarononizhhl5c3r?protocol=7&client=js&version=8.4.0&flash=false';
const ITERATIONS = parseInt(process.env.ITERATIONS || '30', 10);
const PAYLOAD_SIZES = Array.from({ length: 21 }, (_, i) => i * 50); // 0, 50, ..., 1000 B

function wsFrameHeaderBytes(payloadLen, masked = false) {
  const ext = payloadLen >= 126 ? 2 : 0;
  const mask = masked ? 4 : 0;
  return 2 + ext + mask;
}

function stats(arr) {
  const n = arr.length;
  const mean = arr.reduce((a, b) => a + b, 0) / n;
  const variance = n > 1 ? arr.reduce((a, b) => a + (b - mean) ** 2, 0) / (n - 1) : 0;
  const sd = Math.sqrt(variance);
  const sorted = [...arr].sort((a, b) => a - b);
  const p = (q) => sorted[Math.min(n - 1, Math.floor((q / 100) * n))];
  return {
    mean: Number(mean.toFixed(3)),
    sd: Number(sd.toFixed(3)),
    p50: Number(p(50).toFixed(3)),
    p95: Number(p(95).toFixed(3)),
    min: Number(sorted[0].toFixed(3)),
    max: Number(sorted[n - 1].toFixed(3)),
  };
}

function httpGetOnce(urlStr, agent) {
  return new Promise((resolve, reject) => {
    const u = new URL(urlStr);
    const t0 = performance.now();
    const req = http.request(
      {
        hostname: u.hostname,
        port: u.port || 80,
        path: u.pathname + u.search,
        method: 'GET',
        agent,
        headers: {
          Accept: 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
        },
      },
      (res) => {
        const chunks = [];
        res.on('data', (c) => chunks.push(c));
        res.on('end', () => {
          const t1 = performance.now();
          const bodyBuf = Buffer.concat(chunks);
          // Rekonstruksi wire HTTP header request + response (rawHeaders pairs)
          const reqHeaderLen = Buffer.byteLength(req._header || '');
          let resHeaderStr = `HTTP/${res.httpVersion} ${res.statusCode} ${res.statusMessage}\r\n`;
          for (let i = 0; i < res.rawHeaders.length; i += 2) {
            resHeaderStr += `${res.rawHeaders[i]}: ${res.rawHeaders[i + 1]}\r\n`;
          }
          resHeaderStr += '\r\n';
          const resHeaderLen = Buffer.byteLength(resHeaderStr);
          resolve({
            rttMs: t1 - t0,
            pduBytes: reqHeaderLen + resHeaderLen + bodyBuf.length,
            reqHeaderLen,
            resHeaderLen,
            bodyBytes: bodyBuf.length,
          });
        });
      }
    );
    req.on('error', reject);
    req.end();
  });
}

async function measureHttpPolling(sizeBytes, iterations) {
  const agent = new http.Agent({ keepAlive: true });
  const url = `${BASE_URL}/api/benchmark/echo-payload?bytes=${sizeBytes}`;
  // Warm-up 3
  for (let i = 0; i < 3; i++) await httpGetOnce(url, agent);

  const rtts = [];
  const pdus = [];
  for (let i = 0; i < iterations; i++) {
    const r = await httpGetOnce(url, agent);
    rtts.push(r.rttMs);
    pdus.push(r.pduBytes);
  }
  agent.destroy();
  const s = stats(rtts);
  const avgPdu = pdus.reduce((a, b) => a + b, 0) / pdus.length;
  return {
    payload_bytes: sizeBytes,
    iterations,
    rtt_mean_ms: s.mean,
    rtt_sd_ms: s.sd,
    rtt_p50_ms: s.p50,
    rtt_p95_ms: s.p95,
    avg_pdu_bytes: Number(avgPdu.toFixed(1)),
    overhead_bytes: Number((avgPdu - sizeBytes).toFixed(1)),
  };
}

function connectWsAndSubscribe(wsUrl, channel) {
  return new Promise((resolve, reject) => {
    const ws = new WebSocket(wsUrl);
    const waiters = [];
    ws.onerror = (e) => reject(new Error(e.message || 'WS error'));
    ws.onmessage = (ev) => {
      const tWallMs = Date.now();
      const tPerf = performance.now();
      const msg = JSON.parse(ev.data);
      if (msg.event === 'pusher:connection_established') {
        ws.send(JSON.stringify({ event: 'pusher:subscribe', data: { channel } }));
      } else if (msg.event === 'pusher_internal:subscription_succeeded') {
        resolve({ ws, waiters });
      } else if ((msg.event || '').includes('TestLatency')) {
        const w = waiters.shift();
        if (w) w({ msg, raw: ev.data, tWallMs, tPerf });
      }
    };
  });
}

async function measureWsPush(sizeBytes, iterations) {
  const { ws, waiters } = await connectWsAndSubscribe(WS_URL, 'test-channel');

  async function fireOnce() {
    const p = new Promise((resolve, reject) => {
      const timer = setTimeout(() => reject(new Error('WS timeout')), 5000);
      waiters.push((res) => {
        clearTimeout(timer);
        resolve(res);
      });
    });
    const tPost = performance.now();
    await fetch(`${BASE_URL}/api/test-latency`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
      body: JSON.stringify({ type: 'raw_bytes', bytes: sizeBytes }),
    });
    const res = await p;
    const inner = typeof res.msg.data === 'string' ? JSON.parse(res.msg.data) : res.msg.data;
    const sentAtMs = Number(inner.sent_at || res.tWallMs);
    const serverToWsMs = Math.max(0, res.tWallMs - sentAtMs);
    const e2eMs = res.tPerf - tPost;
    const frameBytes = Buffer.byteLength(res.raw, 'utf8');
    const wirePdu = wsFrameHeaderBytes(frameBytes, false) + frameBytes;
    return { serverToWsMs, e2eMs, wirePdu };
  }

  for (let i = 0; i < 3; i++) await fireOnce();

  const deliv = [];
  const e2e = [];
  const pdus = [];
  for (let i = 0; i < iterations; i++) {
    const r = await fireOnce();
    deliv.push(r.serverToWsMs);
    e2e.push(r.e2eMs);
    pdus.push(r.wirePdu);
  }
  ws.close();

  const sd = stats(deliv);
  const se = stats(e2e);
  const avgPdu = pdus.reduce((a, b) => a + b, 0) / pdus.length;
  return {
    payload_bytes: sizeBytes,
    iterations,
    ws_delivery_mean_ms: sd.mean,
    ws_delivery_sd_ms: sd.sd,
    ws_delivery_p50_ms: sd.p50,
    ws_delivery_p95_ms: sd.p95,
    e2e_trigger_to_ws_mean_ms: se.mean,
    avg_ws_pdu_bytes: Number(avgPdu.toFixed(1)),
    ws_frame_header_bytes: wsFrameHeaderBytes(Math.round(avgPdu), false),
  };
}

async function main() {
  console.log(`Running Agyemang et al. (2022) 21-point sweep (0..1000B, step 50B, n=${ITERATIONS}/pt)...`);
  const points = [];
  for (const sz of PAYLOAD_SIZES) {
    const httpRes = await measureHttpPolling(sz, ITERATIONS);
    const wsRes = await measureWsPush(sz, ITERATIONS);
    const pduSavePct = Number((((httpRes.avg_pdu_bytes - wsRes.avg_ws_pdu_bytes) / httpRes.avg_pdu_bytes) * 100).toFixed(2));
    points.push({
      payload_bytes: sz,
      http_polling: httpRes,
      websocket: wsRes,
      pdu_byte_saving_pct: pduSavePct,
    });
    console.log(
      `[${String(sz).padStart(4)} B] HTTP RTT=${httpRes.rtt_mean_ms.toFixed(2)}ms PDU=${httpRes.avg_pdu_bytes.toFixed(0)}B | ` +
      `WS Deliv=${wsRes.ws_delivery_mean_ms.toFixed(2)}ms E2E=${wsRes.e2e_trigger_to_ws_mean_ms.toFixed(2)}ms PDU=${wsRes.avg_ws_pdu_bytes.toFixed(0)}B | ` +
      `PDU Save=${pduSavePct}%`
    );
  }

  const outPath = path.join(__dirname, 'pilar3_agyemang_rtt_sweep.json');
  fs.writeFileSync(
    outPath,
    JSON.stringify(
      {
        benchmark: 'Pilar 3 - Agyemang et al. (2022) Payload Sweep 0..1000B (step 50B)',
        base_url: BASE_URL,
        ws_url: WS_URL,
        iterations_per_size: ITERATIONS,
        points,
      },
      null,
      2
    )
  );
  console.log('Saved:', outPath);
}

main().catch((err) => {
  console.error(err);
  process.exit(1);
});
