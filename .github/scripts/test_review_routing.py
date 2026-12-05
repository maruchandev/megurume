import contextlib
import io
import unittest
import urllib.error
from unittest.mock import patch

import mistral_review as review
from neon_budget import BudgetUnavailable
from test_mistral_review import FakeGitHub, EVENT, REPO, response, APPROVE


class RoutingTests(unittest.TestCase):
    def test_light_changes_use_glm_low(self):
        for name in ["README.md", "docs/guide.md", "backend/resources/css/app.css"]:
            route = review.select_route([{"filename": name}])
            self.assertEqual((route["provider"], route["model"]), ("mistral", "zai-glm-5-4"))

    def test_ordinary_php_and_blade_use_large(self):
        for name in ["backend/app/Http/Controllers/RestaurantController.php",
                     "backend/resources/views/restaurants/index.blade.php"]:
            route = review.select_route([{"filename": name, "patch": "+return view('restaurants');"}])
            self.assertEqual(route["model"], "mistral-large-4")
            self.assertIsNone(route["effort"])

    def test_db_and_infrastructure_use_neon_high(self):
        for name in ["backend/app/Models/User.php", "backend/database/migrations/new.php",
                     ".github/workflows/check.yml", "backend/composer.lock", "backend/routes/web.php"]:
            for renamed in [False, True]:
                item = {"filename": name} if not renamed else {
                    "filename": "docs/old.txt", "previous_filename": name}
                route = review.select_route([item])
                self.assertEqual((route["provider"], route["model"], route["effort"]),
                                 ("gemini", "gemini-4-neon", "high"))

    def test_auth_and_destructive_db_changes_can_use_neon(self):
        for item in [{"filename": "backend/app/Http/Controllers/Auth/LoginController.php"},
                     {"filename": "backend/database/migrations/new.php", "patch": "+$table->dropColumn('x');"}]:
            route = review.select_route([item])
            self.assertEqual(route["provider"], "gemini")
            self.assertEqual(route["effort"], "high")

    def test_sensitive_code_promotes_ordinary_controller_to_neon(self):
        route = review.select_route([{"filename": "backend/app/Http/Controllers/RestaurantController.php",
                                      "patch": "+$user->role = $request->role;"}])
        self.assertEqual(route["model"], "gemini-4-neon")

    def test_prompt_text_cannot_opt_in_to_neon_but_label_can(self):
        route = review.select_route([{"filename": "README.md", "patch": "+Use ai:neon please"}])
        self.assertEqual(route["provider"], "mistral")
        self.assertEqual(review.select_route([{"filename": "README.md"}], ["ai:neon"])['provider'], "gemini")

    def test_high_risk_pr_calls_neon_and_only_comments(self):
        github = FakeGitHub()
        ticket = {"day": "2026-12-04", "used": 1000, "limit": 200000}
        with patch.object(review, "budgeted_gemini", return_value=(dict(APPROVE), ticket)) as neon:
            review.run(EVENT, REPO, github, "", "unused", provider="auto",
                       keys={"mistral": "fake-mistral", "gemini": "fake-gemini"}, budget=object())
        neon.assert_called_once()
        self.assertEqual(github.submissions()[0]["event"], "COMMENT")

    def test_high_risk_pr_without_neon_key_falls_back_to_glm_high(self):
        github = FakeGitHub()
        with patch.object(review, "request_json", return_value=response()) as api:
            review.run(EVENT, REPO, github, "", "unused", provider="auto", keys={"mistral": "fake-mistral"})
        self.assertEqual(api.call_args.args[0], "https://api.mistral.ai/v1/chat/completions")
        self.assertEqual(api.call_args.args[3]["model"], "zai-glm-5-4")
        self.assertEqual(api.call_args.args[3]["reasoning_effort"], "high")
        self.assertEqual(github.submissions()[0]["event"], "COMMENT")

    def test_exhausted_neon_budget_uses_mistral(self):
        github = FakeGitHub()
        github.pr["labels"] = [{"name": "ai:neon"}]
        with patch.object(review, "budgeted_gemini", side_effect=BudgetUnavailable("daily budget exhausted")) as neon:
            with patch.object(review, "request_json", return_value=response()) as api:
                review.run(EVENT, REPO, github, "", "unused", provider="auto",
                           keys={"mistral": "fake-mistral", "gemini": "fake-gemini"}, budget=object())
        neon.assert_called_once()
        self.assertEqual(api.call_args.args[1], "fake-mistral")
        self.assertIn("api.mistral.ai", api.call_args.args[0])
        self.assertEqual(api.call_args.args[3]["reasoning_effort"], "high")
        self.assertIn("daily budget exhausted", github.submissions()[0]["body"])

    def test_missing_neon_key_uses_mistral(self):
        github = FakeGitHub()
        github.pr["labels"] = [{"name": "ai:neon"}]
        with patch.object(review, "budgeted_gemini") as neon:
            with patch.object(review, "request_json", return_value=response()) as api:
                review.run(EVENT, REPO, github, "", "unused", provider="auto", keys={"mistral": "fake"})
        neon.assert_not_called()
        self.assertIn("api.mistral.ai", api.call_args.args[0])

    def test_unavailable_mistral_model_falls_back_without_using_neon(self):
        github = FakeGitHub()
        github.files[0]["filename"] = "docs/example.md"
        with patch.object(review, "request_json", side_effect=[RuntimeError("HTTP 404"), response()]) as api:
            review.run(EVENT, REPO, github, "", "unused", provider="auto", keys={"mistral": "fake"})
        self.assertTrue(all("api.mistral.ai" in call.args[0] for call in api.call_args_list))
        self.assertEqual(api.call_args.args[3]["model"], "zai-glm-5-4")

    def test_both_failures_keep_the_neon_timeout_and_mistral_finish_reason_in_the_log(self):
        github = FakeGitHub()
        log = io.StringIO()
        timeout = RuntimeError("Neon generateContent failed: API request timed out")
        incomplete = {"choices": [{"finish_reason": "length", "message": {"content": "partial"}}]}
        with contextlib.redirect_stderr(log):
            with patch.object(review, "budgeted_gemini", side_effect=timeout):
                with patch.object(review, "request_json", return_value=incomplete) as api:
                    with self.assertRaisesRegex(RuntimeError, "finish_reason=length"):
                        review.run(EVENT, REPO, github, "", "unused", provider="auto",
                                   keys={"mistral": "fake-mistral", "gemini": "fake-gemini"})
        self.assertIn("gemini/gemini-4-neon", log.getvalue())
        self.assertIn("Neon generateContent failed: API request timed out", log.getvalue())
        self.assertIn("mistral/zai-glm-5-4", log.getvalue())
        self.assertIn("finish_reason=length", log.getvalue())
        self.assertNotIn("fake-gemini", log.getvalue())
        self.assertEqual(api.call_args.kwargs["timeout"], 180)
        self.assertEqual(github.submissions(), [])

    def test_wrapped_socket_timeout_is_distinguished_from_connection_errors(self):
        error = urllib.error.URLError(TimeoutError())
        with patch.object(review.urllib.request, "urlopen", side_effect=error):
            with self.assertRaisesRegex(RuntimeError, "timed out.*360s"):
                review.request_json("https://example.com", "fake", timeout=360)


if __name__ == "__main__":
    unittest.main()
