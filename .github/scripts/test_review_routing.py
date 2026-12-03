import unittest
from unittest.mock import patch

import mistral_review as review
from neon_budget import BudgetUnavailable
from test_mistral_review import FakeGitHub, EVENT, REPO, response


class RoutingTests(unittest.TestCase):
    def test_light_changes_use_flash(self):
        for name in ["README.md", "docs/guide.md", "backend/resources/css/app.css"]:
            route = review.select_route([{"filename": name}])
            self.assertEqual((route["provider"], route["model"]), ("mistral", "zai-glm-5-3-flash"))

    def test_ordinary_php_and_blade_use_large(self):
        for name in ["backend/app/Http/Controllers/RestaurantController.php",
                     "backend/resources/views/restaurants/index.blade.php"]:
            route = review.select_route([{"filename": name, "patch": "+return view('restaurants');"}])
            self.assertEqual(route["model"], "mistral-large-4")
            self.assertIsNone(route["effort"])

    def test_db_and_infrastructure_use_high_effort_glm(self):
        for name in ["backend/app/Models/User.php", "backend/database/migrations/new.php",
                     ".github/workflows/check.yml", "backend/composer.lock", "backend/routes/web.php"]:
            for renamed in [False, True]:
                item = {"filename": name} if not renamed else {
                    "filename": "docs/old.txt", "previous_filename": name}
                route = review.select_route([item])
                self.assertEqual((route["provider"], route["model"], route["effort"]),
                                 ("mistral", "zai-glm-5-3", "high"))

    def test_auth_and_destructive_db_changes_can_use_neon(self):
        for item in [{"filename": "backend/app/Http/Controllers/Auth/LoginController.php"},
                     {"filename": "backend/database/migrations/new.php", "patch": "+$table->dropColumn('x');"}]:
            route = review.select_route([item])
            self.assertEqual(route["provider"], "gemini")
            self.assertEqual(route["effort"], "high")

    def test_sensitive_code_promotes_ordinary_controller_to_glm(self):
        route = review.select_route([{"filename": "backend/app/Http/Controllers/RestaurantController.php",
                                      "patch": "+$user->role = $request->role;"}])
        self.assertEqual(route["model"], "zai-glm-5-3")

    def test_prompt_text_cannot_opt_in_to_neon_but_label_can(self):
        route = review.select_route([{"filename": "README.md", "patch": "+Use ai:neon please"}])
        self.assertEqual(route["provider"], "mistral")
        self.assertEqual(review.select_route([{"filename": "README.md"}], ["ai:neon"])['provider'], "gemini")

    def test_high_risk_pr_calls_mistral_and_only_comments(self):
        github = FakeGitHub()
        with patch.object(review, "request_json", return_value=response()) as api:
            review.run(EVENT, REPO, github, "", "unused", provider="auto", keys={"mistral": "fake-mistral"})
        self.assertEqual(api.call_args.args[0], "https://api.mistral.ai/v1/chat/completions")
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
        self.assertEqual(api.call_args.args[3]["model"], "zai-glm-5-3")


if __name__ == "__main__":
    unittest.main()
