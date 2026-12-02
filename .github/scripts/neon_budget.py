"""Atomic, fail-closed Neon token reservations on an isolated accounting branch."""

import base64
import json
import time
from datetime import datetime, timedelta, timezone

BRANCH = "ai-review-budget"
FILE = "neon-budget.json"


class BudgetUnavailable(RuntimeError):
    pass


class NeonBudget:
    def __init__(self, github, limit=100000, now=None):
        if type(limit) is not int or limit < 0:
            raise BudgetUnavailable("Invalid Neon daily token limit")
        self.github = github
        self.limit = limit
        self.now = now or (lambda: datetime.now(timezone.utc))

    def day(self):
        return self.now().astimezone(timezone(timedelta(hours=9))).date().isoformat()

    def load(self):
        item = self.github.call(f"/contents/{FILE}?ref={BRANCH}&nonce={time.time_ns()}")
        try:
            data = json.loads(base64.b64decode(item["content"]).decode("utf-8"))
            if not isinstance(data, dict) or data.get("version") != 1 or not isinstance(data.get("days"), dict):
                raise ValueError()
            for date, day in data["days"].items():
                if datetime.fromisoformat(date).date().isoformat() != date or not isinstance(day, dict):
                    raise ValueError()
                entries = day["entries"]
                if not isinstance(entries, dict) or type(day["used"]) is not int or day["used"] < 0:
                    raise ValueError()
                if any(not isinstance(e, dict) or type(e["tokens"]) is not int or e["tokens"] < 0
                       or e.get("status") not in {"reserved", "settled"} for e in entries.values()):
                    raise ValueError()
                if day["used"] != sum(e["tokens"] for e in entries.values()):
                    raise ValueError()
            return data, item["sha"]
        except (KeyError, TypeError, ValueError, UnicodeError):
            raise BudgetUnavailable("Neon token ledger is invalid; Neon disabled") from None

    def save(self, data, sha, message):
        content = base64.b64encode(json.dumps(data, ensure_ascii=False, sort_keys=True).encode()).decode()
        self.github.call(f"/contents/{FILE}", "PUT", {
            "branch": BRANCH, "sha": sha, "message": message, "content": content})

    def reserve(self, number, commit, prompt_tokens, output_tokens):
        if (type(prompt_tokens) is not int or prompt_tokens < 0
                or type(output_tokens) is not int or output_tokens < 2048):
            raise BudgetUnavailable("Invalid Neon token estimate")
        # Include headroom around countTokens and bound generation (including thinking).
        input_bound = prompt_tokens + max(1024, (prompt_tokens + 9) // 10)
        date = self.day()
        key = f"{number}:{commit}"
        for _ in range(8):
            data, sha = self.load()
            # Keep a week of counters; commits retain older accounting history.
            data["days"] = {d: v for d, v in data["days"].items() if d >= (
                datetime.fromisoformat(date) - timedelta(days=7)).date().isoformat()}
            day = data["days"].setdefault(date, {"used": 0, "entries": {}})
            if key in day["entries"]:
                raise BudgetUnavailable("Neon already requested for this commit today")
            remaining = self.limit - day["used"]
            allowed_output = min(output_tokens, remaining - input_bound)
            if allowed_output < 2048:
                raise BudgetUnavailable(f"Neon daily token budget unavailable: {day['used']}/{self.limit}")
            amount = input_bound + allowed_output
            day["used"] += amount
            day["entries"][key] = {"tokens": amount, "status": "reserved"}
            try:
                self.save(data, sha, f"Reserve Neon tokens {date} PR {number}")
                return {"day": date, "key": key, "reserved": amount,
                        "output": allowed_output, "used": day["used"], "limit": self.limit}
            except RuntimeError as error:
                if getattr(error, "status", None) not in {409, 422}:
                    raise
        raise BudgetUnavailable("Neon budget contention; use Mistral instead")

    def settle(self, ticket, total_tokens):
        if type(total_tokens) is not int or total_tokens <= 0:
            # Missing usage cannot give tokens back; retain the maximum reservation.
            return ticket
        for _ in range(8):
            data, sha = self.load()
            day = data["days"].get(ticket["day"])
            if day is None or ticket["key"] not in day["entries"]:
                raise BudgetUnavailable("Neon token reservation disappeared")
            entry = day["entries"][ticket["key"]]
            if entry["status"] == "settled":
                return {**ticket, "used": day["used"]}
            day["used"] += total_tokens - entry["tokens"]
            entry.update(tokens=total_tokens, status="settled")
            try:
                self.save(data, sha, f"Settle Neon tokens {ticket['day']}")
                return {**ticket, "used": day["used"], "actual": total_tokens}
            except RuntimeError as error:
                if getattr(error, "status", None) not in {409, 422}:
                    raise
        raise BudgetUnavailable("Could not settle Neon tokens; reservation retained")
