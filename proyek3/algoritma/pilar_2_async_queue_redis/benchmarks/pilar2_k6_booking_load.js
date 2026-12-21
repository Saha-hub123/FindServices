import http from 'k6/http';
import { check } from 'k6';

const BASE_URL = __ENV.BASE_URL || 'http://findservices.test';
const MODE = (__ENV.MODE || 'optimized').toLowerCase();
const VUS = parseInt(__ENV.VUS || '10', 10);
const DURATION = __ENV.DURATION || '30s';
const PROVIDER_EMAIL = __ENV.PROVIDER_EMAIL || 'admin@admin.com';
const PROVIDER_PASSWORD = __ENV.PROVIDER_PASSWORD || 'admin123';

const manifest = JSON.parse(open('../../../../storage/app/realtime_benchmark_manifest.json'));

export const options = {
  scenarios: {
    booking_status_load: {
      executor: 'constant-vus',
      vus: VUS,
      duration: DURATION,
    },
  },
  summaryTrendStats: ['avg', 'min', 'med', 'p(75)', 'p(90)', 'p(95)', 'p(99)', 'max'],
};

function getXsrfToken(jar) {
  const cookies = jar.cookiesForURL(BASE_URL);
  if (cookies['XSRF-TOKEN'] && cookies['XSRF-TOKEN'].length > 0) {
    return decodeURIComponent(cookies['XSRF-TOKEN'][0]);
  }
  return '';
}

let session = null;
let iter = 0;

export default function () {
  if (!session) {
    const jar = http.cookieJar();
    http.get(`${BASE_URL}/login`, { jar });
    const xsrf = getXsrfToken(jar);
    const loginRes = http.post(
      `${BASE_URL}/login`,
      JSON.stringify({ email: PROVIDER_EMAIL, password: PROVIDER_PASSWORD }),
      {
        jar,
        headers: {
          'Content-Type': 'application/json',
          'X-XSRF-TOKEN': xsrf,
          'X-Requested-With': 'XMLHttpRequest',
          Accept: 'application/json, text/html',
        },
      }
    );
    check(loginRes, { 'login ok': (r) => [200, 204, 302].includes(r.status) });
    session = { jar, xsrf: getXsrfToken(jar) };
  }

  // Distribusikan PATCH antar booking manifest per VU untuk mengurangi lock kontensi 1 row tunggal
  const booking = manifest.bookings[(__VU + iter) % manifest.bookings.length];
  const nextStatus = iter % 2 === 0 ? 'in_progress' : 'confirmed';
  iter += 1;

  const res = http.patch(
    `${BASE_URL}/bookings/${booking.hash_id}/status`,
    JSON.stringify({ status: nextStatus }),
    {
      jar: session.jar,
      redirects: 0,
      headers: {
        'Content-Type': 'application/json',
        'X-XSRF-TOKEN': session.xsrf,
        'X-Requested-With': 'XMLHttpRequest',
        Accept: 'application/json, text/html',
      },
    }
  );

  check(res, {
    'status 200/302': (r) => r.status === 200 || r.status === 302,
  });
}

export function handleSummary(data) {
  const reqs = data.metrics.http_reqs?.values || {};
  const dur = data.metrics.http_req_duration?.values || {};
  const failed = data.metrics.http_req_failed?.values || {};

  const out = {
    mode: MODE,
    base_url: BASE_URL,
    vus: VUS,
    duration: DURATION,
    http_reqs_count: reqs.count || 0,
    throughput_rps: Number((reqs.rate || 0).toFixed(2)),
    failed_rate: Number((failed.rate || 0).toFixed(4)),
    latency_ms: {
      avg: Number((dur.avg || 0).toFixed(2)),
      min: Number((dur.min || 0).toFixed(2)),
      p50: Number((dur.med || 0).toFixed(2)),
      p75: Number((dur['p(75)'] || 0).toFixed(2)),
      p95: Number((dur['p(95)'] || 0).toFixed(2)),
      p99: Number((dur['p(99)'] || 0).toFixed(2)),
      max: Number((dur.max || 0).toFixed(2)),
    },
  };

  return {
    stdout: JSON.stringify(out, null, 2) + '\n',
    [`proyek3/algoritma/pilar_2_async_queue_redis/benchmarks/pilar2_k6_${MODE}_${VUS}vu.json`]: JSON.stringify(out, null, 2),
  };
}
