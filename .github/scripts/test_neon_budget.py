import base64
import json
import threading
import unittest
from concurrent.futures import ThreadPoolExecutor
from datetime import datetime, timezone
from unittest.mock import patch

import mistral_review as review
from neon_budget import NeonBudget, BudgetUnavailable


class Store:
    def __init__(self):
        self.data = {"version": 1, "days": {}}
        self.version = 0
        self.lock = threading.Lock()
        self.conflict_once = False

    def call(self, path, method="GET", payload=None):
        with self.lock:
            if method == "GET":
                return {"sha": str(self.version), "content": base64.b64encode(json.dumps(self.data).encode()).decode()}
            if payload["sha"] != str(self.version) or self.conflict_once:
                self.conflict_once = False
                raise review.APIError(409)
            self.data = json.loads(base64.b64decode(payload["content"]))
            self.version += 1
            return {}


NOW = datetime(2026, 12, 2, 3, 0, tzinfo=timezone.utc)
PAYLOAD = {"model": "gemini-4-neon", "max_tokens": 8192, "reasoning_effort": "low",
           "messages": [{"role": "system", "content": "review"}, {"role": "user", "content": "diff"}]}
ANSWER = {"candidates": [{"finishReason": "STOP", "content": {"parts": [
    {"thought": True, "text": "private thinking"},
    {"text": json.dumps({"summary": "確認しました。", "findings": []})}]}}],
    "usageMetadata": {"promptTokenCount": 1000, "candidatesTokenCount": 500,
                      "thoughtsTokenCount": 1000, "totalTokenCount": 2500}}


class BudgetTests(unittest.TestCase):
    def setUp(self):
        self.store = Store()
        self.budget = NeonBudget(self.store, 100000, now=lambda: NOW)

    def test_reserve_and_settle_include_thinking_and_refund_only_unused_reservation(self):
        ticket = self.budget.reserve(5, "sha", 1000, 8192)
        self.assertEqual(ticket["reserved"], 10216)
        self.assertEqual(self.budget.settle(ticket, 2500)["used"], 2500)
        self.assertEqual(self.budget.settle(ticket, 2500)["used"], 2500)

    def test_same_commit_does_not_repeat_neon_today(self):
        self.budget.reserve(5, "sha", 1000, 8192)
        with self.assertRaisesRegex(BudgetUnavailable, "already"):
            self.budget.reserve(5, "sha", 1000, 8192)

    def test_limit_zero_blocks_generation(self):
        budget = NeonBudget(self.store, 0, now=lambda: NOW)
        with patch.object(review, "request_json", return_value={"totalTokens": 1000}) as api:
            with self.assertRaises(BudgetUnavailable):
                review.budgeted_gemini("fake", PAYLOAD, set(), budget, 5, "sha")
        self.assertEqual(api.call_count, 1)
        self.assertTrue(api.call_args.args[0].endswith(":countTokens"))

    def test_remaining_budget_reduces_output_limit(self):
        budget = NeonBudget(self.store, 6000, now=lambda: NOW)
        ticket = budget.reserve(5, "sha", 1000, 8192)
        self.assertEqual(ticket["output"], 3976)
        self.assertEqual(ticket["used"], 6000)
        with self.assertRaises(BudgetUnavailable):
            budget.reserve(6, "new", 1000, 8192)

    def test_parallel_reservations_never_overbook_daily_limit(self):
        def reserve(number):
            try:
                return self.budget.reserve(number, str(number), 1000, 8192)["reserved"]
            except BudgetUnavailable:
                return 0
        with ThreadPoolExecutor(max_workers=8) as pool:
            amounts = list(pool.map(reserve, range(20)))
        used = self.store.data["days"]["2026-12-02"]["used"]
        self.assertLessEqual(used, 100000)
        self.assertEqual(sum(amounts), used)

    def test_compare_and_swap_conflict_reloads_ledger(self):
        self.store.conflict_once = True
        self.assertEqual(self.budget.reserve(5, "sha", 1000, 8192)["used"], 10216)

    def test_japan_midnight_resets_without_deleting_previous_usage(self):
        clock = [datetime(2026, 12, 2, 14, 59, tzinfo=timezone.utc)]
        budget = NeonBudget(self.store, 6000, now=lambda: clock[0])
        budget.reserve(5, "sha", 1000, 8192)
        clock[0] = datetime(2026, 12, 2, 15, 0, tzinfo=timezone.utc)
        self.assertEqual(budget.reserve(5, "sha", 1000, 8192)["day"], "2026-12-03")
        self.assertEqual(len(self.store.data["days"]), 2)

    def test_missing_usage_retains_full_reservation(self):
        ticket = self.budget.reserve(5, "sha", 1000, 8192)
        self.budget.settle(ticket, None)
        self.assertEqual(self.store.data["days"]["2026-12-02"]["used"], ticket["reserved"])

    def test_corrupt_ledger_fails_closed(self):
        self.store.data = {"version": 1, "days": {"2026-12-02": {"used": 0, "entries": {
            "x": {"tokens": 999, "status": "reserved"}}}}}
        with self.assertRaises(BudgetUnavailable):
            self.budget.reserve(5, "sha", 1000, 8192)

    def test_native_request_counts_complete_prompt_and_settles_real_total(self):
        with patch.object(review, "request_json", side_effect=[{"totalTokens": 1000}, ANSWER]) as api:
            result, ticket = review.budgeted_gemini("fake", PAYLOAD, set(), self.budget, 5, "sha")
        self.assertEqual(result["summary"], "確認しました。")
        self.assertNotIn("private thinking", json.dumps(result))
        self.assertEqual(ticket["used"], 2500)
        counted, generated = api.call_args_list
        self.assertTrue(counted.args[0].endswith(":countTokens"))
        self.assertTrue(generated.args[0].endswith(":generateContent"))
        self.assertEqual(counted.kwargs["auth"], "gemini")
        self.assertEqual(generated.kwargs["timeout"], 360)
        self.assertEqual(counted.args[3]["generateContentRequest"]["contents"], generated.args[3]["contents"])

    def test_api_failure_keeps_reservation_and_does_not_retry_generation(self):
        with patch.object(review, "request_json", side_effect=[{"totalTokens": 1000}, RuntimeError("HTTP 429")]) as api:
            with self.assertRaisesRegex(RuntimeError, "Neon generateContent failed: HTTP 429"):
                review.budgeted_gemini("fake", PAYLOAD, set(), self.budget, 5, "sha")
        self.assertEqual(api.call_count, 2)
        self.assertEqual(self.store.data["days"]["2026-12-02"]["used"], 10216)


if __name__ == "__main__":
    unittest.main()
