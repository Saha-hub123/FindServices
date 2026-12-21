"""
Benchmark Pilar 3 - Idle Bandwidth 5 Menit (.har + WS Frame Capture)
Mengukur beban HTTP polling 10 detik (Baseline http://127.0.0.1:8000) vs
Full-Duplex WebSocket idle (Optimized http://findservices.test) selama 300 detik.
"""

import argparse
import json
import time
from pathlib import Path
from playwright.sync_api import sync_playwright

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


def run_idle_session(playwright, mode: str, base_url: str, customer: dict, password: str, duration_sec: int) -> dict:
    print(f"\n=== [IDLE {duration_sec}s] Mode={mode} ({base_url}/dashboard) ===", flush=True)
    har_path = OUT_DIR / f"pilar3_idle_{mode}.har"
    browser = playwright.chromium.launch(headless=True)

    # Login di context biasa dulu supaya HAR hanya merekam jendela idle /dashboard
    auth_ctx = browser.new_context()
    auth_page = auth_ctx.new_page()
    login_laravel(auth_page, base_url, customer["email"], password)
    storage_state = auth_ctx.storage_state()
    auth_ctx.close()

    ctx = browser.new_context(storage_state=storage_state, record_har_path=str(har_path))
    page = ctx.new_page()

    # Mulai buka /dashboard, tunggu 3 detik agar initial page load + initial WS handshake selesai
    page.goto(f"{base_url}/dashboard", wait_until="domcontentloaded", timeout=30000)
    page.wait_for_timeout(3000)

    t_idle_start = time.time()
    http_idle_reqs = []
    ws_idle_frames_sent = []
    ws_idle_frames_recv = []

    def on_req_finished(req):
        if time.time() < t_idle_start:
            return
        sizes = req.sizes()
        res = req.response()
        http_idle_reqs.append({
            "ts": round(time.time() - t_idle_start, 2),
            "method": req.method,
            "url": req.url,
            "status": res.status if res else None,
            "is_inertia": bool(req.headers.get("x-inertia")),
            "req_bytes": sizes.get("requestHeadersSize", 0) + sizes.get("requestBodySize", 0),
            "res_bytes": sizes.get("responseHeadersSize", 0) + sizes.get("responseBodySize", 0),
        })

    def attach_ws_listeners(ws):
        def on_sent(payload):
            if time.time() < t_idle_start:
                return
            text = payload if isinstance(payload, str) else str(payload)
            ws_idle_frames_sent.append({"ts": round(time.time() - t_idle_start, 2), "bytes": len(text.encode("utf-8")), "payload": text[:120]})

        def on_recv(payload):
            if time.time() < t_idle_start:
                return
            text = payload if isinstance(payload, str) else str(payload)
            ws_idle_frames_recv.append({"ts": round(time.time() - t_idle_start, 2), "bytes": len(text.encode("utf-8")), "payload": text[:120]})

        ws.on("framesent", on_sent)
        ws.on("framereceived", on_recv)

    page.on("requestfinished", on_req_finished)
    page.on("websocket", attach_ws_listeners)

    # Tunggu juga websocket yang mungkin sudah terbuat sebelumnya via reload ringan?
    # Tidak: di /dashboard Optimized, attach listener sebelum goto sudah cukup; jika ada ws baru akan tertangkap.
    # Untuk WS yang sudah terbuka saat goto() awal, kita pasang listener sebelum goto() dengan flag recording!
    ctx.close()
    browser.close()

    # Jalankan ulang dengan listener terpasang sebelum goto() namun filter waktu t_idle_start sesudah 3 detik!
    browser = playwright.chromium.launch(headless=True)
    ctx = browser.new_context(storage_state=storage_state, record_har_path=str(har_path))
    page = ctx.new_page()

    recording_active = False
    t_idle_start = 0.0
    http_idle_reqs = []
    ws_idle_frames_sent = []
    ws_idle_frames_recv = []

    def on_req_finished2(req):
        if not recording_active:
            return
        sizes = req.sizes()
        res = req.response()
        http_idle_reqs.append({
            "ts": round(time.time() - t_idle_start, 2),
            "method": req.method,
            "url": req.url,
            "status": res.status if res else None,
            "is_inertia": bool(req.headers.get("x-inertia")),
            "req_bytes": sizes.get("requestHeadersSize", 0) + sizes.get("requestBodySize", 0),
            "res_bytes": sizes.get("responseHeadersSize", 0) + sizes.get("responseBodySize", 0),
        })

    def on_ws2(ws):
        def on_sent(payload):
            if not recording_active:
                return
            text = payload if isinstance(payload, str) else str(payload)
            ws_idle_frames_sent.append({"ts": round(time.time() - t_idle_start, 2), "bytes": len(text.encode("utf-8")), "payload": text[:120]})

        def on_recv(payload):
            if not recording_active:
                return
            text = payload if isinstance(payload, str) else str(payload)
            ws_idle_frames_recv.append({"ts": round(time.time() - t_idle_start, 2), "bytes": len(text.encode("utf-8")), "payload": text[:120]})

        ws.on("framesent", on_sent)
        ws.on("framereceived", on_recv)

    page.on("requestfinished", on_req_finished2)
    page.on("websocket", on_ws2)

    page.goto(f"{base_url}/dashboard", wait_until="domcontentloaded", timeout=30000)
    page.wait_for_timeout(3000)

    t_idle_start = time.time()
    recording_active = True
    print(f"[{mode}] Recording idle traffic for {duration_sec}s...", flush=True)
    for elapsed_step in range(0, duration_sec, 30):
        chunk = min(30, duration_sec - elapsed_step)
        page.wait_for_timeout(chunk * 1000)
        print(
            f"[{mode}] t={elapsed_step + chunk}/{duration_sec}s | http_reqs={len(http_idle_reqs)} | ws_frames={len(ws_idle_frames_sent) + len(ws_idle_frames_recv)}",
            flush=True,
        )

    recording_active = False
    ctx.close()
    browser.close()

    total_http_bytes = sum(r["req_bytes"] + r["res_bytes"] for r in http_idle_reqs)
    app_http_reqs = [r for r in http_idle_reqs if base_url in r["url"]]
    app_http_bytes = sum(r["req_bytes"] + r["res_bytes"] for r in app_http_reqs)
    total_ws_bytes = sum(f["bytes"] for f in ws_idle_frames_sent) + sum(f["bytes"] for f in ws_idle_frames_recv)
    minutes = duration_sec / 60.0

    return {
        "mode": mode,
        "base_url": base_url,
        "duration_sec": duration_sec,
        "har_file": har_path.name,
        "http_polling_requests": len(app_http_reqs),
        "http_all_requests": len(http_idle_reqs),
        "http_requests_per_min": round(len(app_http_reqs) / minutes, 2),
        "http_total_bytes": app_http_bytes,
        "http_all_bytes": total_http_bytes,
        "http_avg_pdu_bytes": round(app_http_bytes / len(app_http_reqs), 2) if app_http_reqs else 0,
        "ws_frames_sent": len(ws_idle_frames_sent),
        "ws_frames_received": len(ws_idle_frames_recv),
        "ws_total_payload_bytes": total_ws_bytes,
        "total_idle_bytes": app_http_bytes + total_ws_bytes,
        "idle_bytes_per_min": round((app_http_bytes + total_ws_bytes) / minutes, 2),
        "sample_http_requests": app_http_reqs[:5],
        "sample_ws_frames": (ws_idle_frames_sent + ws_idle_frames_recv)[:10],
    }


def main():
    parser = argparse.ArgumentParser()
    parser.add_argument("--baseline-url", default="http://127.0.0.1:8000")
    parser.add_argument("--optimized-url", default="http://findservices.test")
    parser.add_argument("--customer-password", default="user1234")
    parser.add_argument("--duration", type=int, default=300)
    parser.add_argument("--out", default=str(OUT_DIR / "pilar3_idle_5min.json"))
    args = parser.parse_args()

    manifest = json.loads(MANIFEST_PATH.read_text(encoding="utf-8"))
    customer = manifest["customer"]

    with sync_playwright() as p:
        base_res = run_idle_session(p, "baseline", args.baseline_url, customer, args.customer_password, args.duration)
        opt_res = run_idle_session(p, "optimized", args.optimized_url, customer, args.customer_password, args.duration)

    b_tot = base_res["total_idle_bytes"]
    o_tot = opt_res["total_idle_bytes"]
    b_req = base_res["http_polling_requests"]
    o_req = opt_res["http_polling_requests"]

    summary = {
        "duration_sec": args.duration,
        "http_req_reduction_pct": round((b_req - o_req) / b_req * 100.0, 2) if b_req > 0 else 0.0,
        "bandwidth_reduction_pct": round((b_tot - o_tot) / b_tot * 100.0, 2) if b_tot > 0 else 0.0,
    }

    output = {
        "benchmark": "Pilar 3 - Idle 5-Min HTTP Polling vs WebSocket HAR",
        "baseline": base_res,
        "optimized": opt_res,
        "comparison": summary,
    }
    Path(args.out).write_text(json.dumps(output, indent=2), encoding="utf-8")
    print("\nSaved to", args.out)
    print(json.dumps(summary, indent=2))


if __name__ == "__main__":
    main()
