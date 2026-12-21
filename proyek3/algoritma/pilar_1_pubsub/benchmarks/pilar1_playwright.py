"""
Playwright Automation untuk Pengujian Pilar 1 (Uji 1A Browser Riil & Uji 1B 30 Sampel).
Jalankan memakai venv Python lokal:
  proyek3/data_scraping/venv/Scripts/python.exe proyek3/algoritma/pilar_1_pubsub/benchmarks/pilar1_playwright.py --mode optimized
"""

import argparse
import json
import math
import time
from pathlib import Path
from playwright.sync_api import sync_playwright

ROOT_DIR = Path(__file__).resolve().parents[4]
MANIFEST_PATH = ROOT_DIR / "storage" / "app" / "realtime_benchmark_manifest.json"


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

    try:
        page.wait_for_url(lambda url: "/login" not in url, timeout=15000)
    except Exception as e:
        page.screenshot(path="debug_login_failed.png")
        raise RuntimeError(
            f"Login gagal untuk {email} (URL tetap di {page.url}). Cek debug_login_failed.png"
        ) from e

    page.wait_for_load_state("domcontentloaded")
    page.wait_for_timeout(500)


def run_uji_1a(playwright, base_url: str, customer: dict, password: str) -> dict:
    browser = playwright.chromium.launch(headless=True)
    context = browser.new_context()
    page = context.new_page()

    login_laravel(page, base_url, customer["email"], password)

    auth_requests = []
    ws_subscribes = []
    subscribed_channels = []
    ws_acks = []
    first_sub_ts = None
    last_ack_ts = None
    last_activity_ts = None

    def on_request_finished(request):
        nonlocal last_activity_ts
        if "/broadcasting/auth" in request.url:
            last_activity_ts = time.perf_counter() * 1000
            sizes = request.sizes()
            auth_requests.append({
                "url": request.url,
                "status": request.response().status if request.response() else None,
                "req_bytes": sizes.get("requestBodySize", 0) + sizes.get("requestHeadersSize", 0),
                "res_bytes": sizes.get("responseBodySize", 0) + sizes.get("responseHeadersSize", 0),
            })

    def on_websocket(ws):
        def on_sent(payload):
            nonlocal first_sub_ts, last_activity_ts
            text = payload if isinstance(payload, str) else str(payload)
            if "pusher:subscribe" in text:
                now_ms = time.perf_counter() * 1000
                if first_sub_ts is None:
                    first_sub_ts = now_ms
                last_activity_ts = now_ms
                ws_subscribes.append(len(text.encode("utf-8")))
                try:
                    outer = json.loads(text)
                    data = outer.get("data", {})
                    if isinstance(data, str):
                        data = json.loads(data)
                    ch = data.get("channel") if isinstance(data, dict) else None
                    if ch:
                        subscribed_channels.append(ch)
                except Exception:
                    pass

        def on_received(payload):
            nonlocal last_ack_ts, last_activity_ts
            text = payload if isinstance(payload, str) else str(payload)
            if "pusher_internal:subscription_succeeded" in text:
                now_ms = time.perf_counter() * 1000
                last_ack_ts = now_ms
                last_activity_ts = now_ms
                ws_acks.append(len(text.encode("utf-8")))

        ws.on("framesent", on_sent)
        ws.on("framereceived", on_received)

    page.on("requestfinished", on_request_finished)
    page.on("websocket", on_websocket)

    t_nav_start = time.perf_counter() * 1000
    page.goto(f"{base_url}/bookings", wait_until="domcontentloaded", timeout=30000)
    last_activity_ts = time.perf_counter() * 1000

    # Tunggu sampai semua auth & subscribe WebSocket selesai dan tenang 1.5 detik (maks 15 detik)
    deadline = time.perf_counter() * 1000 + 15000
    while time.perf_counter() * 1000 < deadline:
        page.wait_for_timeout(150)
        now_ms = time.perf_counter() * 1000
        idle_ms = now_ms - last_activity_ts
        elapsed_ms = now_ms - t_nav_start

        if len(ws_subscribes) > 0:
            if len(ws_acks) >= len(ws_subscribes) and idle_ms >= 1500:
                break
        elif elapsed_ms >= 5000:
            break

    total_auth_bytes = sum(r["req_bytes"] + r["res_bytes"] for r in auth_requests)
    total_ws_bytes = sum(ws_subscribes) + sum(ws_acks)
    init_ms = (last_ack_ts - first_sub_ts) if (first_sub_ts and last_ack_ts) else 0.0

    result = {
        "auth_request_count": len(auth_requests),
        "ws_subscribe_frame_count": len(ws_subscribes),
        "ws_subscription_succeeded_count": len(ws_acks),
        "handshake_bytes_total": total_auth_bytes + total_ws_bytes,
        "handshake_kb": round((total_auth_bytes + total_ws_bytes) / 1024, 3),
        "init_ws_ms": round(init_ms, 2),
        "page_load_total_ms": round(max(0.0, last_activity_ts - t_nav_start), 2),
        "booking_channel_count": sum(
            1 for ch in subscribed_channels if "booking" in ch.lower()
        ),
        "subscribed_channels_sample": subscribed_channels[:10],
    }

    context.close()
    browser.close()
    return result


def run_uji_1b(
    playwright,
    base_url: str,
    customer: dict,
    provider: dict,
    target_booking: dict,
    customer_password: str,
    provider_password: str,
    total_triggers: int = 32,
    warmup: int = 2,
    interval_sec: float = 2.0,
) -> dict:
    browser = playwright.chromium.launch(headless=True)

    # Jendela 1: Customer
    cust_ctx = browser.new_context()
    cust_page = cust_ctx.new_page()
    login_laravel(cust_page, base_url, customer["email"], customer_password)

    ws_events = []

    def on_ws(ws):
        def on_received(payload):
            t_consume = int(round(time.time() * 1000))
            text = payload if isinstance(payload, str) else str(payload)
            try:
                outer = json.loads(text)
            except Exception:
                return

            event_name = outer.get("event", "")
            # Hanya tangkap event BookingStatusUpdated, abaikan BroadcastNotificationCreated
            if not event_name.endswith("BookingStatusUpdated"):
                return

            raw_data = outer.get("data", {})
            inner = json.loads(raw_data) if isinstance(raw_data, str) else raw_data
            sent_at = inner.get("sent_at") if isinstance(inner, dict) else None
            ws_events.append({
                "event": event_name,
                "channel": outer.get("channel"),
                "t_consume": t_consume,
                "sent_at": int(sent_at) if sent_at is not None else None,
            })

        ws.on("framereceived", on_received)

    cust_page.on("websocket", on_ws)
    cust_page.goto(f"{base_url}/bookings", wait_until="domcontentloaded", timeout=30000)
    cust_page.wait_for_timeout(3000)

    # Inject DOM observer ringan untuk menangkap t_render (saat Inertia selesai memperbarui badge status)
    cust_page.evaluate("""() => {
        window.__renderTimestamps = [];
        const observer = new MutationObserver(() => {
            window.__renderTimestamps.push(Date.now());
        });
        observer.observe(document.body, { childList: true, subtree: true, characterData: true });
    }""")

    # Jendela 2: Provider
    prov_ctx = browser.new_context()
    prov_page = prov_ctx.new_page()
    login_laravel(prov_page, base_url, provider["email"], provider_password)

    raw_samples = []
    for i in range(total_triggers):
        next_status = "in_progress" if i % 2 == 0 else "confirmed"
        before_ws_len = len(ws_events)
        before_render_len = cust_page.evaluate("() => window.__renderTimestamps.length")

        t_dispatch = int(round(time.time() * 1000))
        status_code = prov_page.evaluate(
            """async ({ url, status }) => {
                const match = document.cookie.match(/XSRF-TOKEN=([^;]+)/);
                const xsrf = match ? decodeURIComponent(match[1]) : '';
                const res = await fetch(url, {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-XSRF-TOKEN': xsrf,
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json, text/html'
                    },
                    body: JSON.stringify({ status })
                });
                return res.status;
            }""",
            {"url": f"{base_url}/bookings/{target_booking['hash_id']}/status", "status": next_status},
        )

        # Tunggu sampai frame WS masuk di halaman Customer (maks 5 detik)
        deadline = time.time() + 5.0
        while len(ws_events) <= before_ws_len and time.time() < deadline:
            cust_page.wait_for_timeout(20)

        # Beri waktu 150ms agar DOM selesai mutasi oleh Inertia reload
        cust_page.wait_for_timeout(250)
        render_list = cust_page.evaluate(
            "(idx) => window.__renderTimestamps.slice(idx)", before_render_len
        )

        received = len(ws_events) > before_ws_len
        print(
            f"[{i + 1}/{total_triggers}] status={next_status} "
            f"http={status_code} ws_received={received}",
            flush=True,
        )

        if received:
            ev = ws_events[-1]
            t_produce = ev["sent_at"] if ev["sent_at"] is not None else t_dispatch
            t_consume = ev["t_consume"]
            after_consume = [t for t in render_list if t >= t_consume]
            t_render = after_consume[-1] if after_consume else t_consume
            raw_samples.append({
                "trigger_index": i + 1,
                "http_status": status_code,
                "used_server_sent_at": ev["sent_at"] is not None,
                "t_produce": t_produce,
                "t_consume": t_consume,
                "t_render": t_render,
                "L_trans_ms": t_consume - t_produce,
                "L_total_ms": t_render - t_produce,
            })

        time.sleep(interval_sec)

    valid_samples = raw_samples[warmup:]
    for idx, s in enumerate(valid_samples):
        s["sample"] = idx + 1
        s["jitter_ms"] = (
            abs(s["L_trans_ms"] - valid_samples[idx - 1]["L_trans_ms"]) if idx > 0 else None
        )

    cust_ctx.close()
    prov_ctx.close()
    browser.close()

    l_trans = [s["L_trans_ms"] for s in valid_samples]
    l_total = [s["L_total_ms"] for s in valid_samples]
    jitters = [s["jitter_ms"] for s in valid_samples if s["jitter_ms"] is not None]

    def stats(arr):
        if not arr:
            return {"mean": 0, "sd": 0, "min": 0, "max": 0}
        mean = sum(arr) / len(arr)
        sd = math.sqrt(sum((x - mean) ** 2 for x in arr) / max(1, len(arr) - 1))
        return {
            "mean": round(mean, 2),
            "sd": round(sd, 2),
            "min": round(min(arr), 2),
            "max": round(max(arr), 2),
        }

    return {
        "warmup_dropped": warmup,
        "valid_sample_count": len(valid_samples),
        "summary": {
            "L_trans": stats(l_trans),
            "L_total": stats(l_total),
            "jitter_mean_ms": round(sum(jitters) / len(jitters), 2) if jitters else 0,
        },
        "samples": valid_samples,
    }


def main():
    parser = argparse.ArgumentParser()
    parser.add_argument("--mode", required=True, choices=["baseline", "optimized"])
    parser.add_argument("--base-url", default="http://127.0.0.1:8000")
    parser.add_argument("--password", default="password")
    parser.add_argument("--customer-password", default=None)
    parser.add_argument("--provider-password", default=None)
    parser.add_argument("--out", default=None)
    parser.add_argument("--triggers", type=int, default=32)
    args = parser.parse_args()

    customer_pw = args.customer_password or args.password
    provider_pw = args.provider_password or args.password

    manifest = json.loads(MANIFEST_PATH.read_text(encoding="utf-8"))
    customer = manifest["customer"]
    provider = manifest["provider"]
    # Ambil booking paling baru (#100) agar pasti tampil di halaman 1 (/bookings) Baseline
    target_booking = manifest["bookings"][-1]

    with sync_playwright() as p:
        res_1a = run_uji_1a(p, args.base_url, customer, customer_pw)
        res_1b = run_uji_1b(
            p,
            args.base_url,
            customer,
            provider,
            target_booking,
            customer_pw,
            provider_pw,
            total_triggers=args.triggers,
        )

    out_path = Path(args.out or (Path(__file__).parent / f"pilar1_playwright_{args.mode}.json"))
    output = {
        "mode": args.mode,
        "base_url": args.base_url,
        "uji_1a": res_1a,
        "uji_1b": res_1b,
    }
    out_path.write_text(json.dumps(output, indent=2), encoding="utf-8")
    print(f"Hasil tersimpan ke {out_path}")
    print("Uji 1A:", json.dumps(res_1a, indent=2))
    print("Uji 1B Summary:", json.dumps(res_1b["summary"], indent=2))


if __name__ == "__main__":
    main()
