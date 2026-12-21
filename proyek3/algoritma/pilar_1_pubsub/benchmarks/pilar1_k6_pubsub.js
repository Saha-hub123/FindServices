import http from 'k6/http';
import ws from 'k6/ws';
import { check, sleep } from 'k6';
import { Counter, Trend } from 'k6/metrics';

// Konfigurasi via Environment Variable (-e KEY=VALUE)
const BASE_URL = __ENV.BASE_URL || 'http://findservices.test';
const WS_URL = __ENV.WS_URL || 'ws://127.0.0.1:8080/app/icocmarononizhhl5c3r?protocol=7&client=js&version=8.4.0&flash=false';
const MODE = (__ENV.MODE || 'optimized').toLowerCase(); // 'baseline' | 'optimized'
const TEST_CASE = (__ENV.TEST_CASE || '1C').toUpperCase(); // '1A' | '1C'
const BOOKING_COUNT = parseInt(__ENV.BOOKING_COUNT || '50', 10);
const ITERATIONS_1A = parseInt(__ENV.ITERATIONS || '5', 10);
const VUS_1C = parseInt(__ENV.VUS || '30', 10);
const PUBLISH_START_SEC = parseInt(__ENV.PUBLISH_START_SEC || (MODE === 'baseline' ? '15' : '5'), 10);
const PUBLISH_DURATION_SEC = parseInt(__ENV.PUBLISH_DURATION_SEC || '45', 10);
const SUBSCRIBER_HOLD_MS = parseInt(
    __ENV.SUBSCRIBER_HOLD_MS || String((PUBLISH_START_SEC + PUBLISH_DURATION_SEC + 5) * 1000),
    10
);
const AUTH_BATCH_SIZE = parseInt(__ENV.AUTH_BATCH_SIZE || '6', 10);

const CUSTOMER_EMAIL = __ENV.CUSTOMER_EMAIL || 'user@findservices.test';
const CUSTOMER_PASSWORD = __ENV.CUSTOMER_PASSWORD || 'password';
const PROVIDER_EMAIL = __ENV.PROVIDER_EMAIL || 'admin@findservices.test';
const PROVIDER_PASSWORD = __ENV.PROVIDER_PASSWORD || 'password';
const TRIGGER_MODE = (__ENV.TRIGGER_MODE || 'booking').toLowerCase(); // 'booking' | 'test_latency'

const manifest = JSON.parse(open('../../../../storage/app/realtime_benchmark_manifest.json'));

// Custom Metrics
const authRequestsCount = new Counter('pilar1_auth_requests');
const subscribeFramesCount = new Counter('pilar1_subscribe_frames');
const subscribeCompletedCount = new Counter('pilar1_subscribe_completed');
const handshakeBytesTotal = new Counter('pilar1_handshake_bytes');
const initSubscribeDuration = new Trend('pilar1_init_subscribe_ms', true);
const messagesDelivered = new Counter('pilar1_messages_delivered');
const deliveryLatencyMs = new Trend('pilar1_delivery_latency_ms', true);

export const options = TEST_CASE === '1A'
    ? {
        scenarios: {
            handshake_test: {
                executor: 'per-vu-iterations',
                vus: 1,
                iterations: ITERATIONS_1A,
                maxDuration: '5m',
                exec: 'runHandshake1A',
            },
        },
    }
    : {
        scenarios: {
            subscribers: {
                executor: 'per-vu-iterations',
                vus: VUS_1C,
                iterations: 1,
                maxDuration: `${PUBLISH_START_SEC + PUBLISH_DURATION_SEC + 30}s`,
                exec: 'runSubscriber1C',
            },
            publisher: {
                executor: 'constant-arrival-rate',
                rate: parseInt(__ENV.PUBLISH_RATE || '1', 10),
                timeUnit: '1s',
                duration: `${PUBLISH_DURATION_SEC}s`,
                startTime: `${PUBLISH_START_SEC}s`,
                preAllocatedVUs: 2,
                maxVUs: 10,
                exec: 'runPublisher1C',
            },
        },
    };

function getXsrfToken(jar) {
    const cookies = jar.cookiesForURL(BASE_URL);
    if (cookies['XSRF-TOKEN'] && cookies['XSRF-TOKEN'].length > 0) {
        return decodeURIComponent(cookies['XSRF-TOKEN'][0]);
    }
    return '';
}

function loginLaravel(email, password) {
    const jar = http.cookieJar();
    http.get(`${BASE_URL}/login`, { jar });
    const xsrf = getXsrfToken(jar);

    const postRes = http.post(
        `${BASE_URL}/login`,
        JSON.stringify({
            email: email,
            password: password,
        }),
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

    check(postRes, {
        'login status 200/204/302': (r) => [200, 204, 302].includes(r.status),
    });

    return {
        jar,
        xsrf: getXsrfToken(jar),
    };
}

function getTargetChannels() {
    if (MODE === 'baseline') {
        // Ambil BOOKING_COUNT terbaru dan balik urutan agar booking #100 tersubscribe di awal
        const slice = manifest.bookings.slice(-BOOKING_COUNT).reverse();
        return slice.map((b) => `private-booking.${b.hash_id}`);
    }
    // Optimized: 1 multiplexed channel per user (hash_id)
    return [`private-user.${manifest.customer.hash_id}.bookings`];
}

function subscribeChannelsOverSocket(socket, channels, session, onAllSubscribed) {
    let subscribedCount = 0;
    const tStart = Date.now();
    let socketId = null;

    socket.on('message', (raw) => {
        const msg = JSON.parse(raw);

        if (msg.event === 'pusher:connection_established') {
            const inner = JSON.parse(msg.data);
            socketId = inner.socket_id;

            for (let i = 0; i < channels.length; i += AUTH_BATCH_SIZE) {
                const chunk = channels.slice(i, i + AUTH_BATCH_SIZE);
                const batchReqs = chunk.map((ch) => [
                    'POST',
                    `${BASE_URL}/broadcasting/auth`,
                    {
                        socket_id: socketId,
                        channel_name: ch,
                    },
                    {
                        jar: session.jar,
                        headers: {
                            'X-XSRF-TOKEN': session.xsrf,
                            'X-Requested-With': 'XMLHttpRequest',
                            Accept: 'application/json',
                        },
                    },
                ]);

                const responses = http.batch(batchReqs);

                for (let j = 0; j < responses.length; j++) {
                    const authRes = responses[j];
                    const ch = chunk[j];

                    authRequestsCount.add(1);
                    handshakeBytesTotal.add((authRes.body || '').length);

                    if (authRes.status !== 200) {
                        console.error(`Auth failed for ${ch}: HTTP ${authRes.status} -> ${authRes.body}`);
                        continue;
                    }

                    let authData;
                    try {
                        authData = JSON.parse(authRes.body);
                    } catch (e) {
                        console.error(`Invalid JSON for ${ch}: HTTP ${authRes.status} -> ${authRes.body}`);
                        continue;
                    }
                    const subPayload = JSON.stringify({
                        event: 'pusher:subscribe',
                        data: {
                            auth: authData.auth,
                            channel: ch,
                        },
                    });

                    socket.send(subPayload);
                    subscribeFramesCount.add(1);
                    handshakeBytesTotal.add(subPayload.length);
                }
            }
        } else if (msg.event === 'pusher_internal:subscription_succeeded') {
            subscribedCount += 1;
            if (subscribedCount === channels.length) {
                initSubscribeDuration.add(Date.now() - tStart);
                subscribeCompletedCount.add(1);
                if (onAllSubscribed) onAllSubscribed();
            }
        } else if (
            msg.event === 'App\\Events\\BookingStatusUpdated' ||
            msg.event === 'App\\Events\\TestLatency'
        ) {
            const tConsume = Date.now();
            messagesDelivered.add(1);
            try {
                const payload = typeof msg.data === 'string' ? JSON.parse(msg.data) : msg.data;
                if (payload && payload.sent_at) {
                    const latency = tConsume - Number(payload.sent_at);
                    if (latency >= 0) {
                        deliveryLatencyMs.add(latency);
                    }
                }
            } catch (_) {
                // Abaikan jika payload tidak memiliki sent_at
            }
        }
    });
}

// Uji 1A: Jumlah Subscription & Auth Handshake
export function runHandshake1A() {
    const session = loginLaravel(CUSTOMER_EMAIL, CUSTOMER_PASSWORD);
    const channels = getTargetChannels();

    ws.connect(WS_URL, {}, (socket) => {
        subscribeChannelsOverSocket(socket, channels, session, () => {
            socket.close();
        });
        socket.setTimeout(() => {
            socket.close();
        }, 60000);
    });

    sleep(0.5);
}

// Uji 1C: 30 VU Subscriber tetap terhubung sepanjang durasi publish
export function runSubscriber1C() {
    const session = loginLaravel(CUSTOMER_EMAIL, CUSTOMER_PASSWORD);
    const channels = getTargetChannels();

    ws.connect(WS_URL, {}, (socket) => {
        subscribeChannelsOverSocket(socket, channels, session, null);
        socket.setTimeout(() => {
            socket.close();
        }, SUBSCRIBER_HOLD_MS);
    });
}

// Publisher per-VU state agar tidak login ulang setiap iterasi
let providerSession = null;
let toggleIdx = 0;

export function runPublisher1C() {
    if (TRIGGER_MODE === 'test_latency') {
        const res = http.post(
            `${BASE_URL}/api/test-latency`,
            JSON.stringify({ type: 'booking' }),
            { headers: { 'Content-Type': 'application/json', Accept: 'application/json' } }
        );
        check(res, { 'test-latency fired': (r) => r.status === 200 });
        return;
    }

    if (!providerSession) {
        providerSession = loginLaravel(PROVIDER_EMAIL, PROVIDER_PASSWORD);
    }

    const targetBooking = manifest.bookings[manifest.bookings.length - 1];
    const nextStatus = toggleIdx % 2 === 0 ? 'in_progress' : 'confirmed';
    toggleIdx += 1;

    const res = http.patch(
        `${BASE_URL}/bookings/${targetBooking.hash_id}/status`,
        JSON.stringify({ status: nextStatus }),
        {
            jar: providerSession.jar,
            headers: {
                'Content-Type': 'application/json',
                'X-XSRF-TOKEN': providerSession.xsrf,
                'X-Requested-With': 'XMLHttpRequest',
                Accept: 'application/json, text/html',
            },
        }
    );

    check(res, {
        'booking status updated': (r) => r.status >= 200 && r.status < 400,
    });
}

export function handleSummary(data) {
    const delivered = data.metrics.pilar1_messages_delivered?.values?.count || 0;
    const authTotal = data.metrics.pilar1_auth_requests?.values?.count || 0;
    const subFramesTotal = data.metrics.pilar1_subscribe_frames?.values?.count || 0;
    const bytesTotal = data.metrics.pilar1_handshake_bytes?.values?.count || 0;
    const completedSubs = data.metrics.pilar1_subscribe_completed?.values?.count || 0;

    const durationSec = (data.state?.testRunDurationMs || 60000) / 1000;
    const activeSec = TEST_CASE === '1C' ? PUBLISH_DURATION_SEC : durationSec;
    const lStar = activeSec > 0 ? delivered / activeSec : 0;
    const avgLatencyMs = data.metrics.pilar1_delivery_latency_ms?.values?.avg || 0;
    const pStar = avgLatencyMs > 0 ? lStar / (avgLatencyMs / 1000) : 0;

    const summary = {
        mode: MODE,
        test_case: TEST_CASE,
        booking_count: BOOKING_COUNT,
        duration_sec: Number(durationSec.toFixed(3)),
        publish_duration_sec: TEST_CASE === '1C' ? PUBLISH_DURATION_SEC : 0,
        subscribed_completed: completedSubs,
        auth_requests: authTotal,
        subscribe_frames: subFramesTotal,
        handshake_bytes: bytesTotal,
        ...(TEST_CASE === '1A'
            ? {
                auth_requests_per_iter: authTotal / ITERATIONS_1A,
                subscribe_frames_per_iter: subFramesTotal / ITERATIONS_1A,
                handshake_bytes_per_iter: bytesTotal / ITERATIONS_1A,
            }
            : {}),
        init_subscribe_avg_ms: Number((data.metrics.pilar1_init_subscribe_ms?.values?.avg || 0).toFixed(2)),
        messages_delivered: delivered,
        L_star_msgs_per_sec: Number(lStar.toFixed(4)),
        T_avg_latency_ms: Number(avgLatencyMs.toFixed(2)),
        P_star_throughput: Number(pStar.toFixed(2)),
    };

    const outFile = __ENV.OUT_FILE || `pilar1_${TEST_CASE.toLowerCase()}_${MODE}_B${BOOKING_COUNT}.json`;
    return {
        [outFile]: JSON.stringify(summary, null, 2),
        stdout: `\n=== PILAR 1 k6 SUMMARY (${MODE.toUpperCase()} | ${TEST_CASE} | B=${BOOKING_COUNT}) ===\n${JSON.stringify(summary, null, 2)}\n`,
    };
}