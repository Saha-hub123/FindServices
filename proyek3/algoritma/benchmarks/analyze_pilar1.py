"""
Skrip Analisis Statistik Hasil Pengujian Pilar 1 (Baseline vs Optimized).
Menghitung Mean, SD, Jitter, CI 95%, Shapiro-Wilk (jika scipy ada),
Mann-Whitney U, Welch's t-test, dan Cohen's d.
"""

import argparse
import json
import math
from pathlib import Path
import numpy as np

try:
    from scipy import stats as sp_stats
    HAS_SCIPY = True
except ImportError:
    HAS_SCIPY = False


def cohens_d(a: np.ndarray, b: np.ndarray) -> float:
    n1, n2 = len(a), len(b)
    if n1 < 2 or n2 < 2:
        return 0.0
    var1 = np.var(a, ddof=1)
    var2 = np.var(b, ddof=1)
    pooled_sd = math.sqrt(((n1 - 1) * var1 + (n2 - 1) * var2) / (n1 + n2 - 2))
    if pooled_sd == 0:
        return 0.0
    return float((np.mean(a) - np.mean(b)) / pooled_sd)


def ci95(arr: np.ndarray) -> float:
    # t_0.025,29 = 2.045 untuk n=30; fallback normal 1.96 untuk n besar
    t_crit = 2.045 if len(arr) == 30 else 1.96
    return float(t_crit * (np.std(arr, ddof=1) / math.sqrt(len(arr))))


def mann_whitney_p(a: np.ndarray, b: np.ndarray) -> float:
    if HAS_SCIPY:
        return float(sp_stats.mannwhitneyu(a, b, alternative="two-sided").pvalue)
    # Aproksimasi normal Mann-Whitney U jika scipy tidak terpasang
    combined = np.concatenate([a, b])
    order = np.argsort(combined, kind="mergesort")
    ranks = np.empty_like(order, dtype=float)
    ranks[order] = np.arange(1, len(combined) + 1)
    # Tangani ties sederhana dengan rata-rata rank
    _, inv, counts = np.unique(combined, return_inverse=True, return_counts=True)
    for idx_val, cnt in enumerate(counts):
        if cnt > 1:
            mask = inv == idx_val
            ranks[mask] = np.mean(ranks[mask])
    n1, n2 = len(a), len(b)
    r1 = np.sum(ranks[:n1])
    u1 = r1 - n1 * (n1 + 1) / 2.0
    mu = n1 * n2 / 2.0
    sigma = math.sqrt(n1 * n2 * (n1 + n2 + 1) / 12.0)
    if sigma == 0:
        return 1.0
    z = abs(u1 - mu) / sigma
    # Two-sided p-value menggunakan complementary error function
    return float(math.erfc(z / math.sqrt(2.0)))


def compare_metric(name: str, base_vals: list[float], opt_vals: list[float]) -> dict:
    a = np.array(base_vals, dtype=float)
    b = np.array(opt_vals, dtype=float)
    mean_a, sd_a = float(np.mean(a)), float(np.std(a, ddof=1))
    mean_b, sd_b = float(np.mean(b)), float(np.std(b, ddof=1))
    diff_pct = ((mean_a - mean_b) / mean_a * 100.0) if mean_a != 0 else 0.0

    shapiro_p_a = float(sp_stats.shapiro(a).pvalue) if HAS_SCIPY and len(a) >= 3 else None
    shapiro_p_b = float(sp_stats.shapiro(b).pvalue) if HAS_SCIPY and len(b) >= 3 else None

    if HAS_SCIPY and shapiro_p_a and shapiro_p_b and shapiro_p_a > 0.05 and shapiro_p_b > 0.05:
        test_name = "Welch t-test"
        p_val = float(sp_stats.ttest_ind(a, b, equal_var=False).pvalue)
    else:
        test_name = "Mann-Whitney U"
        p_val = mann_whitney_p(a, b)

    return {
        "metric": name,
        "baseline_mean": round(mean_a, 2),
        "baseline_sd": round(sd_a, 2),
        "baseline_ci95": round(ci95(a), 2),
        "optimized_mean": round(mean_b, 2),
        "optimized_sd": round(sd_b, 2),
        "optimized_ci95": round(ci95(b), 2),
        "improvement_pct": round(diff_pct, 2),
        "test": test_name,
        "p_value": p_val,
        "cohens_d": round(cohens_d(a, b), 3),
    }


def main():
    parser = argparse.ArgumentParser()
    parser.add_argument("--baseline", required=True)
    parser.add_argument("--optimized", required=True)
    args = parser.parse_args()

    base = json.loads(Path(args.baseline).read_text(encoding="utf-8"))
    opt = json.loads(Path(args.optimized).read_text(encoding="utf-8"))

    b_samples = base["uji_1b"]["samples"]
    o_samples = opt["uji_1b"]["samples"]

    res_trans = compare_metric(
        "L_trans (ms)",
        [s["L_trans_ms"] for s in b_samples],
        [s["L_trans_ms"] for s in o_samples],
    )
    res_total = compare_metric(
        "L_total (ms)",
        [s["L_total_ms"] for s in b_samples],
        [s["L_total_ms"] for s in o_samples],
    )
    res_jitter = compare_metric(
        "Jitter (ms)",
        [s["jitter_ms"] for s in b_samples if s["jitter_ms"] is not None],
        [s["jitter_ms"] for s in o_samples if s["jitter_ms"] is not None],
    )

    print(json.dumps({"L_trans": res_trans, "L_total": res_total, "Jitter": res_jitter}, indent=2))


if __name__ == "__main__":
    main()
