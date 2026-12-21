"""
Benchmark Pilar 3 - Kurniawan et al. (2025): 30 Sampel End-to-End Notification Delivery Delay
Mengukur:
1. Baseline (HTTP Polling 10 detik di AuthenticatedLayout.vue pada http://127.0.0.1:8000)
2. Optimized (WebSocket Reverb BroadcastNotificationCreated via Redis pada http://findservices.test)
3. Optimized Direct WS (ShouldBroadcastNow via TestLatency pada ws://127.0.0.1:8080)

Menghitung statistik persis Tabel 3 Kurniawan et al. (2025):
Mean Delay, SD, Min, Max, 95% Confidence Interval (mean +/- t * SD/sqrt(n)),
Speedup (x lebih cepat), Shapiro-Wilk, Welch's t-test / Mann-Whitney U, dan Cohen's d.
"""

import argparse
import json
import math
import time
from pathlib import Path
import numpy as np
from playwright.sync_api import sync_playwright

try:
    from scipy import stats as sp_stats
    HAS_SCIPY = True
except ImportError:
    HAS_SCIPY = False

ROOT_DIR = Path(__file__).resolve().parents[4]
MANIFEST_PATH = ROOT_DIR / "storage" / "app" / "realtime_benchmark_manifest.json"
OUT_DIR = Path(__file__).resolve().parent


def login_laravel(page, base_url: str, email: str, password: str) -> None:
    page.goto(f"{base_url}/login", wait_until="domcontentloaded")
    page.wait_for_selector('input[type="email"]', timeout=15000)
    page.fill('input[type="email"]', email)
    page.fill('input[type="password"]', password)

    submit_btn = page.get_by_role("button", name="Masuk Akun")
    if submit_btn.count() > 0:
        submit_btn.first.click()
    else:
        page.locator('form button:not([type="button"]):not([type="reset"])').first.click()

    page.wait_for_url(lambda url: "/login" not in url, timeout=15000)
    page.wait_for_load_state("domcontentloaded")
    page.wait_for_timeout(500)


def trigger_status_update(prov_page, base_url: str, booking_hash: str, status: str) -> int:
    return prov_page.evaluate(
        """async ({ url, status }) => {
            const match = document.cookie.match(/XSRF-TOKEN=([^;]+)/);
            const xsrf = match ? decodeURIComponent(match[1]) : '';
            const res = await fetch(url, {
                method: 'PATCH',
                redirect: 'manual',
                headers: {
                    'Content-Type': 'application/json',
                    'X-XSRF-TOKEN': xsrf,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json, text/html'
                },
                body: JSON.stringify({ status })
            });
            return res.status === 0 ? 302 : res.status;
        }""",
        {"url": f"{base_url}/bookings/{booking_hash}/status", "status": status},
    )


def run_baseline_polling(
    playwright,
    base_url: str,
    customer: dict,
    provider: dict,
    target_booking: dict,
    customer_pw: str,
    provider_pw: str,
    total_triggers: int = 32,
    warmup: int = 2,
) -> dict:
    print("\n=== [PILAR 3 BASELINE] Kurniawan 30-Sample HTTP Polling (10s interval) ===", flush=True)
    browser = playwright.chromium.launch(headless=True)
    cust_ctx = browser.new_context()
    cust_page = cust_ctx.new_page()
    login_laravel(cust_page, base_url, customer["email"], customer_pw)

    seen_ids = set()
    latest_polls = []

    def on_response(res):
        try:
            if res.request.headers.get("x-inertia") and "/dashboard" in res.url and res.status == 200:
                t_recv = int(round(time.time() * 1000))
                body = res.json()
                notifs = body.get("props", {}).get("auth", {}).get("notifications", [])
                latest_polls.append({
                    "t_recv": t_recv,
                    "notifications": notifs,
                })
        except Exception:
            pass

    cust_page.on("response", on_response)
    cust_page.goto(f"{base_url}/dashboard", wait_until="domcontentloaded", timeout=30000)

    # Catat ID notifikasi awal yang sudah ada sebelum trigger dimulai
    initial_notifs = cust_page.evaluate(
        "() => (window.__page?.props?.auth?.notifications) || []"
    )
    if not initial_notifs:
        # Tunggu minimal 1 poll atau baca dari DOM props Inertia app attribute
        data_page = cust_page.locator("#app").get_attribute("data-page")
        if data_page:
            parsed = json.loads(data_page)
            initial_notifs = parsed.get("props", {}).get("auth", {}).get("notifications", [])
    for n in initial_notifs:
        if "id" in n:
            seen_ids.add(n["id"])

    # Tunggu 1 siklus polling awal (~11s) agar loop 10s sudah stabil & kita tahu baseline phase
    print("Waiting 1 initial polling cycle (~11s)...", flush=True)
    t_wait_end = time.time() + 12.0
    while len(latest_polls) == 0 and time.time() < t_wait_end:
        cust_page.wait_for_timeout(100)
    if latest_polls:
        for n in latest_polls[-1]["notifications"]:
            if "id" in n:
                seen_ids.add(n["id"])

    prov_ctx = browser.new_context()
    prov_page = prov_ctx.new_page()
    login_laravel(prov_page, base_url, provider["email"], provider_pw)

    raw_samples = []
    # Interval 11.33s (~1.33s geser per trigger modulo 10s) agar menyapu fase 0..10s merata tanpa numpuk 2 trigger di 1 poll
    for i in range(total_triggers):
        next_status = "in_progress" if i % 2 == 0 else "confirmed"
        before_poll_idx = len(latest_polls)
        t_fallback_send = int(round(time.time() * 1000))
        http_status = trigger_status_update(prov_page, base_url, target_booking["hash_id"], next_status)

        matched = None
        deadline = time.time() + 15.0
        while time.time() < deadline:
            cust_page.wait_for_timeout(50)
            while before_poll_idx < len(latest_polls):
                poll = latest_polls[before_poll_idx]
                before_poll_idx += 1
                new_items = [n for n in poll["notifications"] if n.get("id") not in seen_ids]
                if new_items:
                    for n in new_items:
                        seen_ids.add(n["id"])
                    newest = new_items[0]
                    t_prod = int(newest.get("data", {}).get("sent_at") or t_fallback_send)
                    matched = {
                        "trigger_index": i + 1,
                        "http_status": http_status,
                        "used_server_sent_at": "sent_at" in newest.get("data", {}),
                        "notification_id": newest.get("id"),
                        "t_produce": t_prod,
                        "t_consume": poll["t_recv"],
                        "delay_ms": max(0, poll["t_recv"] - t_prod),
                    }
                    break
            if matched:
                break

        print(
            f"[Baseline {i+1}/{total_triggers}] http={http_status} "
            f"delivered={matched is not None} delay={matched['delay_ms'] if matched else None}ms",
            flush=True,
        )
        if matched:
            raw_samples.append(matched)

        # Jeda antar trigger: tunggu 1.33s sesudah poll tertangkap agar fase siklus berikutnya bergeser ~1.33s!
        if i < total_triggers - 1:
            shift_ms = 330 + ((i * 1130) % 8500)
            cust_page.wait_for_timeout(shift_ms)

    valid = raw_samples[warmup:]
    for idx, s in enumerate(valid):
        s["sample"] = idx + 1

    cust_ctx.close()
    prov_ctx.close()
    browser.close()
    return {
        "mode": "baseline_http_polling",
        "base_url": base_url,
        "warmup_dropped": warmup,
        "valid_sample_count": len(valid),
        "summary": summarize_samples([s["delay_ms"] for s in valid]),
        "samples": valid,
    }


def run_optimized_websocket(
    playwright,
    base_url: str,
    customer: dict,
    provider: dict,
    target_booking: dict,
    customer_pw: str,
    provider_pw: str,
    total_triggers: int = 32,
    warmup: int = 2,
) -> dict:
    print("\n=== [PILAR 3 OPTIMIZED] Kurniawan 30-Sample WebSocket Notification (Queued Redis -> Reverb) ===", flush=True)
    browser = playwright.chromium.launch(headless=True)
    cust_ctx = browser.new_context()
    cust_page = cust_ctx.new_page()
    login_laravel(cust_page, base_url, customer["email"], customer_pw)

    ws_notifs = []
    http_polling_count = 0

    def on_request(req):
        nonlocal http_polling_count
        if req.headers.get("x-inertia") and "/dashboard" in req.url:
            http_polling_count += 1

    def on_ws(ws):
        def on_received(payload):
            t_consume = int(round(time.time() * 1000))
            text = payload if isinstance(payload, str) else str(payload)
            try:
                outer = json.loads(text)
            except Exception:
                return
            event_name = outer.get("event", "")
            if "BroadcastNotificationCreated" not in event_name:
                return
            raw_data = outer.get("data", {})
            inner = json.loads(raw_data) if isinstance(raw_data, str) else raw_data
            sent_at = inner.get("sent_at") if isinstance(inner, dict) else None
            ws_notifs.append({
                "event": event_name,
                "channel": outer.get("channel"),
                "t_consume": t_consume,
                "sent_at": int(sent_at) if sent_at is not None else None,
                "notification_id": inner.get("id") if isinstance(inner, dict) else None,
            })
        ws.on("framereceived", on_received)

    cust_page.on("request", on_request)
    cust_page.on("websocket", on_ws)
    cust_page.goto(f"{base_url}/dashboard", wait_until="domcontentloaded", timeout=30000)
    cust_page.wait_for_timeout(2500)

    prov_ctx = browser.new_context()
    prov_page = prov_ctx.new_page()
    login_laravel(prov_page, base_url, provider["email"], provider_pw)

    raw_samples = []
    for i in range(total_triggers):
        next_status = "in_progress" if i % 2 == 0 else "confirmed"
        before_len = len(ws_notifs)
        t_fallback = int(round(time.time() * 1000))
        http_status = trigger_status_update(prov_page, base_url, target_booking["hash_id"], next_status)

        deadline = time.time() + 6.0
        while len(ws_notifs) <= before_len and time.time() < deadline:
            cust_page.wait_for_timeout(20)

        if len(ws_notifs) > before_len:
            ev = ws_notifs[-1]
            t_prod = ev["sent_at"] if ev["sent_at"] is not None else t_fallback
            s = {
                "trigger_index": i + 1,
                "http_status": http_status,
                "used_server_sent_at": ev["sent_at"] is not None,
                "notification_id": ev["notification_id"],
                "t_produce": t_prod,
                "t_consume": ev["t_consume"],
                "delay_ms": max(0, ev["t_consume"] - t_prod),
            }
            raw_samples.append(s)
            print(
                f"[Optimized-Queue {i+1}/{total_triggers}] http={http_status} "
                f"sent_at={ev['sent_at'] is not None} delay={s['delay_ms']}ms",
                flush=True,
            )
        else:
            print(f"[Optimized-Queue {i+1}/{total_triggers}] TIMEOUT waiting WS notif", flush=True)

        cust_page.wait_for_timeout(1200)

    valid = raw_samples[warmup:]
    for idx, s in enumerate(valid):
        s["sample"] = idx + 1

    cust_ctx.close()
    prov_ctx.close()
    browser.close()
    return {
        "mode": "optimized_websocket_queued",
        "base_url": base_url,
        "polling_requests_detected": http_polling_count,
        "warmup_dropped": warmup,
        "valid_sample_count": len(valid),
        "summary": summarize_samples([s["delay_ms"] for s in valid]),
        "samples": valid,
    }


def run_direct_ws_test_latency(playwright, base_url: str, total_triggers: int = 32, warmup: int = 2) -> dict:
    """Mengukur 30 sampel Full-Duplex WS langsung (ShouldBroadcastNow via /api/test-latency)."""
    print("\n=== [PILAR 3 OPTIMIZED-DIRECT] Kurniawan 30-Sample WebSocket Direct (ShouldBroadcastNow) ===", flush=True)
    browser = playwright.chromium.launch(headless=True)
    ctx = browser.new_context()
    page = ctx.new_page()

    # Halaman minimal untuk membuka WebSocket Reverb ke test-channel via browser Chromium riil
    page.set_content("""<!doctype html><html><body><script>
      window.__wsEvents = [];
      window.__wsReady = false;
      const ws = new WebSocket('ws://127.0.0.1:8080/app/icocmarononizhhl5c3r?protocol=7&client=js&version=8.4.0&flash=false');
      ws.onmessage = (ev) => {
        const t = Date.now();
        const m = JSON.parse(ev.data);
        if (m.event === 'pusher:connection_established') {
          ws.send(JSON.stringify({ event: 'pusher:subscribe', data: { channel: 'test-channel' } }));
        } else if (m.event === 'pusher_internal:subscription_succeeded') {
          window.__wsReady = true;
        } else if (m.event.includes('TestLatency')) {
          const inner = typeof m.data === 'string' ? JSON.parse(m.data) : m.data;
          window.__wsEvents.push({ sent_at: Math.round(inner.sent_at), t_consume: t });
        }
      };
    </script></body></html>""")

    for _ in range(50):
        if page.evaluate("() => window.__wsReady"):
            break
        page.wait_for_timeout(100)

    raw_samples = []
    for i in range(total_triggers):
        before = page.evaluate("() => window.__wsEvents.length")
        t_fire = int(round(time.time() * 1000))
        ctx.request.post(
            f"{base_url}/api/test-latency",
            data=json.dumps({"type": "booking"}),
            headers={"Content-Type": "application/json", "Accept": "application/json"},
        )
        deadline = time.time() + 3.0
        while page.evaluate("() => window.__wsEvents.length") <= before and time.time() < deadline:
            page.wait_for_timeout(10)

        events = page.evaluate("() => window.__wsEvents")
        if len(events) > before:
            ev = events[-1]
            raw_samples.append({
                "trigger_index": i + 1,
                "t_produce": ev["sent_at"],
                "t_consume": ev["t_consume"],
                "t_http_fire": t_fire,
                "delay_ms": max(0, ev["t_consume"] - ev["sent_at"]),
            })
        page.wait_for_timeout(200)

    valid = raw_samples[warmup:]
    for idx, s in enumerate(valid):
        s["sample"] = idx + 1

    ctx.close()
    browser.close()
    print(f"Direct WS valid samples: {len(valid)}, summary={summarize_samples([s['delay_ms'] for s in valid])}", flush=True)
    return {
        "mode": "optimized_websocket_direct_now",
        "base_url": base_url,
        "warmup_dropped": warmup,
        "valid_sample_count": len(valid),
        "summary": summarize_samples([s["delay_ms"] for s in valid]),
        "samples": valid,
    }


def summarize_samples(arr: list[float]) -> dict:
    if not arr:
        return {"n": 0, "mean": 0, "sd": 0, "min": 0, "max": 0, "ci95": 0}
    a = np.array(arr, dtype=float)
    mean = float(np.mean(a))
    sd = float(np.std(a, ddof=1)) if len(a) > 1 else 0.0
    t_crit = 2.045 if len(a) == 30 else 1.96
    ci = t_crit * (sd / math.sqrt(len(a)))
    return {
        "n": int(len(a)),
        "mean": round(mean, 2),
        "sd": round(sd, 2),
        "min": round(float(np.min(a)), 2),
        "max": round(float(np.max(a)), 2),
        "ci95": round(float(ci), 2),
        "p50": round(float(np.percentile(a, 50)), 2),
        "p95": round(float(np.percentile(a, 95)), 2),
        "p99": round(float(np.percentile(a, 99)), 2),
    }


def compare_distributions(name: str, base_vals: list[float], opt_vals: list[float]) -> dict:
    a = np.array(base_vals, dtype=float)
    b = np.array(opt_vals, dtype=float)
    mean_a, mean_b = float(np.mean(a)), float(np.mean(b))
    sd_a, sd_b = float(np.std(a, ddof=1)), float(np.std(b, ddof=1))
    pooled = math.sqrt(((len(a) - 1) * sd_a**2 + (len(b) - 1) * sd_b**2) / max(1, len(a) + len(b) - 2))
    d = (mean_a - mean_b) / pooled if pooled > 0 else 0.0

    shapiro_a = float(sp_stats.shapiro(a).pvalue) if HAS_SCIPY and len(a) >= 3 else None
    shapiro_b = float(sp_stats.shapiro(b).pvalue) if HAS_SCIPY and len(b) >= 3 else None
    if HAS_SCIPY and shapiro_a and shapiro_b and shapiro_a > 0.05 and shapiro_b > 0.05:
        test_name = "Welch t-test"
        p_val = float(sp_stats.ttest_ind(a, b, equal_var=False).pvalue)
    elif HAS_SCIPY:
        test_name = "Mann-Whitney U"
        p_val = float(sp_stats.mannwhitneyu(a, b, alternative="two-sided").pvalue)
    else:
        test_name = "Mann-Whitney U (scipy unavailable)"
        p_val = None

    return {
        "comparison": name,
        "baseline_mean": round(mean_a, 2),
        "optimized_mean": round(mean_b, 2),
        "reduction_pct": round((mean_a - mean_b) / mean_a * 100.0, 2) if mean_a > 0 else 0.0,
        "speedup_x": round(mean_a / mean_b, 2) if mean_b > 0 else 0.0,
        "shapiro_p_baseline": shapiro_a,
        "shapiro_p_optimized": shapiro_b,
        "test": test_name,
        "p_value": p_val,
        "cohens_d": round(d, 3),
    }


def main():
    parser = argparse.ArgumentParser()
    parser.add_argument("--baseline-url", default="http://127.0.0.1:8000")
    parser.add_argument("--optimized-url", default="http://findservices.test")
    parser.add_argument("--customer-password", default="user1234")
    parser.add_argument("--provider-password", default="admin123")
    parser.add_argument("--triggers", type=int, default=32)
    parser.add_argument("--warmup", type=int, default=2)
    parser.add_argument("--out", default=str(OUT_DIR / "pilar3_kurniawan_30samples.json"))
    args = parser.parse_args()

    manifest = json.loads(MANIFEST_PATH.read_text(encoding="utf-8"))
    customer = manifest["customer"]
    provider = manifest["provider"]
    target_booking = manifest["bookings"][-1]

    with sync_playwright() as p:
        res_base = run_baseline_polling(
            p, args.baseline_url, customer, provider, target_booking,
            args.customer_password, args.provider_password, args.triggers, args.warmup,
        )
        res_opt_queue = run_optimized_websocket(
            p, args.optimized_url, customer, provider, target_booking,
            args.customer_password, args.provider_password, args.triggers, args.warmup,
        )
        res_opt_direct = run_direct_ws_test_latency(
            p, args.optimized_url, args.triggers, args.warmup,
        )

    base_delays = [s["delay_ms"] for s in res_base["samples"]]
    opt_q_delays = [s["delay_ms"] for s in res_opt_queue["samples"]]
    opt_d_delays = [s["delay_ms"] for s in res_opt_direct["samples"]]

    stats_summary = {
        "polling_vs_ws_queued": compare_distributions("Polling 10s vs WebSocket Queued (Redis)", base_delays, opt_q_delays),
        "polling_vs_ws_direct": compare_distributions("Polling 10s vs WebSocket Direct (ShouldBroadcastNow)", base_delays, opt_d_delays),
    }

    output = {
        "benchmark": "Pilar 3 - Kurniawan et al. (2025) 30-Sample Delay",
        "baseline": res_base,
        "optimized_queued": res_opt_queue,
        "optimized_direct": res_opt_direct,
        "statistical_comparison": stats_summary,
    }
    Path(args.out).write_text(json.dumps(output, indent=2), encoding="utf-8")
    print("\nSaved to", args.out)
    print(json.dumps(stats_summary, indent=2))


if __name__ == "__main__":
    main()
