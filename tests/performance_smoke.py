#!/usr/bin/env python3
"""Bounded performance/DoS smoke test (#59).

Small fixed concurrency and request count: this checks the stack stays
responsive under a modest burst, it is not a load or DoS tool.
"""
import concurrent.futures
import sys
import time
import urllib.request

BASE = (sys.argv[1] if len(sys.argv) > 1 else "http://localhost").rstrip("/")
REQUESTS = 24
WORKERS = 6
MAX_SECONDS = 20


def fetch(_):
    started = time.monotonic()
    with urllib.request.urlopen(BASE + "/", timeout=10) as response:
        body = response.read()
    return response.status, len(body), time.monotonic() - started


def main():
    started = time.monotonic()
    with concurrent.futures.ThreadPoolExecutor(max_workers=WORKERS) as pool:
        results = list(pool.map(fetch, range(REQUESTS)))
    elapsed = time.monotonic() - started
    failures = [r for r in results if r[0] != 200 or r[1] == 0]
    slowest = max(r[2] for r in results)
    print(f"performance smoke: {REQUESTS} requests, {WORKERS} workers, "
          f"{elapsed:.2f}s total, slowest {slowest:.2f}s")
    if failures or elapsed > MAX_SECONDS:
        print(f"FAIL: failures={failures} elapsed={elapsed:.2f}s")
        return 1
    return 0


if __name__ == "__main__":
    sys.exit(main())
