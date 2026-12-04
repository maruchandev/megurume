import copy
import json
import unittest
from unittest.mock import patch

import mistral_review as review

REPO = "example/project"
SHA = "a" * 40
FILES = [{"filename": "backend/app/Models/Example.php", "patch": "@@ -1 +1 @@\n-old\n+new",
          "changes": 2, "status": "modified"}]
APPROVE = {"verdict": "approve", "summary": "具体的な問題は見つかりませんでした。", "findings": []}
EVENT = {"workflow_run": {"event": "pull_request", "name": "PR checks",
                          "path": ".github/workflows/pr-checks.yml",
                          "head_repository": {"full_name": REPO},
                          "pull_requests": [{"number": 7}], "head_sha": SHA,
                          "conclusion": "success"}}


class FakeGitHub:
    def __init__(self):
        self.calls = []
        self.reviews = []
        self.comments = []
        self.files = copy.deepcopy(FILES)
        self.stale_after_review = False
        self.base_changed_after_review = False
        self.pr_reads = 0
        self.pr = {"state": "open", "draft": False, "base": {"ref": "main", "sha": "c" * 40},
                   "head": {"sha": SHA, "repo": {"full_name": REPO}}, "changed_files": 1,
                   "title": "テストPR", "body": "PR本文です"}

    def pages(self, path):
        return self.comments if path.startswith("/issues/") else self.reviews

    def call(self, path, method="GET", payload=None):
        self.calls.append((path, method, payload))
        if method == "POST" and path.startswith("/issues/"):
            self.comments.append({"user": {"login": review.BOT}, **payload})
        if method != "GET":
            return {}
        if "/files?" in path:
            return self.files
        self.pr_reads += 1
        pr = copy.deepcopy(self.pr)
        if self.stale_after_review and self.pr_reads > 1:
            pr["head"]["sha"] = "b" * 40
        if self.base_changed_after_review and self.pr_reads > 1:
            pr["base"]["sha"] = "d" * 40
        return pr

    def submissions(self):
        return [body for path, method, body in self.calls if method == "POST" and "event" in body]


def response(body=APPROVE):
    return {"choices": [{"finish_reason": "stop", "message": {"content": json.dumps(body)}}]}


class ReviewTests(unittest.TestCase):
    def setUp(self):
        self.github = FakeGitHub()
        self.event = copy.deepcopy(EVENT)

    def run_review(self, result=None):
        with patch.object(review, "request_json", return_value=response() if result is None else result) as api:
            review.run(self.event, REPO, self.github, "not-a-real-key", "test-model")
        return api

    def test_review_keeps_pr_material_out_of_system_prompt(self):
        self.github.pr["body"] = "PR本文です {{TRUSTED_DESIGN_EXCERPTS}}"
        self.github.files[0]["patch"] += "\n+UNTRUSTED-DIFF"
        with patch.object(review, "load_repo_doc", return_value="TRUSTED-RULES"):
            api = self.run_review()
        system, user = api.call_args.args[3]["messages"]
        self.assertEqual((system["role"], user["role"]), ("system", "user"))
        self.assertIn("TRUSTED-RULES", system["content"])
        for text in ("テストPR", "PR本文です", "UNTRUSTED-DIFF", "{{"):
            self.assertNotIn(text, system["content"])
        materials = json.loads(user["content"])
        self.assertEqual(materials["title"], "テストPR")
        self.assertEqual(materials["body"], "PR本文です {{TRUSTED_DESIGN_EXCERPTS}}")
        self.assertIn("UNTRUSTED-DIFF", materials["changes"][0]["patch"])
        self.assertTrue(materials["tests_passed"])

    def test_model_approve_cannot_produce_github_approval(self):
        api = self.run_review()
        vote = self.github.submissions()[0]
        self.assertEqual((vote["event"], vote["commit_id"]), ("COMMENT", SHA))
        self.assertEqual(api.call_args.args[0], "https://api.mistral.ai/v1/chat/completions")
        payload = api.call_args.args[3]
        self.assertNotIn("not-a-real-key", json.dumps(payload))

    def test_findings_do_not_approve(self):
        self.run_review(response({"verdict": "approve", "summary": "権限判定が必要です。",
                                  "findings": [{"file": FILES[0]["filename"], "severity": "P1",
                                                "message": "対象データの所有者を確認してください。"}]}))
        self.assertEqual(self.github.submissions()[0]["event"], "COMMENT")

    def test_failed_tests_do_not_approve(self):
        self.event["workflow_run"]["conclusion"] = "failure"
        self.run_review()
        self.assertEqual(self.github.submissions()[0]["event"], "COMMENT")

    def test_review_infrastructure_changes_require_human_review(self):
        self.github.files[0]["filename"] = ".github/workflows/pr-checks.yml"
        self.run_review()
        self.assertEqual(self.github.submissions()[0]["event"], "COMMENT")

    def test_private_file_and_renamed_private_file_are_not_sent(self):
        for private in ["backend/.env", "keys/private.pem", "backend/database/data.sql"]:
            with self.subTest(private=private):
                changes, omitted = review.collect_changes([
                    {**FILES[0], "filename": "public.txt", "previous_filename": private}], 1)
                self.assertEqual(changes, [])
                self.assertEqual(len(omitted), 1)

    def test_missing_binary_and_truncated_patches_cannot_approve(self):
        variants = [dict(FILES[0], patch=None), dict(FILES[0], changes=100),
                    dict(FILES[0], patch="+" + "x" * (review.MAX_PATCH + 1))]
        for item in variants:
            with self.subTest(item=item["changes"]):
                changes, omitted = review.collect_changes([item], 1)
                self.assertTrue(omitted)
                self.assertEqual(changes == [], item["patch"] is None)

    def test_file_count_limit_prevents_approval(self):
        changes, omitted = review.collect_changes(FILES, 101)
        self.assertTrue(omitted)
        self.assertEqual(len(changes), 1)

    def test_fork_and_old_test_run_are_skipped_before_mistral(self):
        for field in ["fork", "old"]:
            with self.subTest(field=field):
                github = FakeGitHub()
                if field == "fork":
                    github.pr["head"]["repo"]["full_name"] = "fork/project"
                else:
                    github.pr["head"]["sha"] = "b" * 40
                with patch.object(review, "request_json") as api:
                    review.run(self.event, REPO, github, "fake", "model")
                    api.assert_not_called()
                self.assertEqual(github.submissions(), [])

    def test_commit_changed_during_review_is_not_approved(self):
        self.github.stale_after_review = True
        self.run_review()
        self.assertEqual(self.github.submissions(), [])

    def test_previous_ai_vote_is_dismissed_but_human_vote_is_preserved(self):
        self.github.reviews = [
            {"id": 1, "user": {"login": review.BOT}, "state": "APPROVED", "body": review.MARKER},
            {"id": 2, "user": {"login": "human"}, "state": "APPROVED", "body": "OK"}]
        with self.assertRaisesRegex(RuntimeError, "MISTRAL_API_KEY"):
            review.run(self.event, REPO, self.github, "", "model")
        dismissals = [path for path, method, body in self.github.calls if method == "PUT"]
        self.assertEqual(dismissals, ["/pulls/7/reviews/1/dismissals"])
        self.assertEqual(self.github.submissions(), [])

    def test_invalid_or_incomplete_model_response_fails_without_approval(self):
        for result in [{"choices": [{"finish_reason": "stop", "message": {"content": "not JSON"}}]},
                       {"choices": [{"finish_reason": "length", "message": {"content": json.dumps(APPROVE)}}]},
                       response({"summary": [], "findings": []})]:
            with self.subTest(result=result):
                with self.assertRaises(RuntimeError):
                    self.run_review(result)
                self.assertEqual(self.github.submissions(), [])

    def test_api_failure_cannot_submit_approval(self):
        with patch.object(review, "request_json", side_effect=RuntimeError("HTTP 429")):
            with self.assertRaises(RuntimeError):
                review.run(self.event, REPO, self.github, "fake", "model")
        self.assertEqual(self.github.submissions(), [])

    def test_model_cannot_ping_people(self):
        body = review.render_review({"summary": "@someone を確認", "findings": []}, SHA,
                                    True, [], "model")
        self.assertNotIn("@someone", body)

    def test_reasoning_trace_is_not_used_or_published_as_review(self):
        answer = {"verdict": "comment", "summary": "確認が必要です。", "findings": []}
        result = {"choices": [{"finish_reason": "stop", "message": {"content": [
            {"type": "thinking", "thinking": [{"type": "text", "text": json.dumps(APPROVE)}]},
            {"type": "text", "text": json.dumps(answer)},
        ]}}]}
        self.run_review(result)
        vote = self.github.submissions()[0]
        self.assertEqual(vote["event"], "COMMENT")
        self.assertIn(answer["summary"], vote["body"])
        self.assertNotIn(APPROVE["summary"], vote["body"])

    def test_chunked_final_json_remains_a_comment(self):
        text = json.dumps(APPROVE)
        self.run_review({"choices": [{"finish_reason": "stop", "message": {"content": [
            {"type": "text", "text": text[:20]}, {"type": "text", "text": text[20:]},
        ]}}]})
        self.assertEqual(self.github.submissions()[0]["event"], "COMMENT")

    def test_missing_or_invalid_final_chunks_cannot_approve(self):
        for content in [[], [{"type": "thinking", "thinking": []}],
                        [{"type": "text", "text": 123}], ["not a chunk"],
                        [{"type": "tool_call", "text": json.dumps(APPROVE)}]]:
            with self.subTest(content=content):
                with self.assertRaises(RuntimeError):
                    self.run_review({"choices": [{"finish_reason": "stop",
                                                   "message": {"content": content}}]})
                self.assertEqual(self.github.submissions(), [])

    def test_reasoning_budget_and_effort_are_sent_to_mistral(self):
        with patch.object(review, "request_json", return_value=response()) as api:
            review.run(self.event, REPO, self.github, "fake", "zai-glm-5-4", "low")
        payload = api.call_args.args[3]
        self.assertEqual(payload["max_tokens"], 8192)
        self.assertEqual(payload["reasoning_effort"], "low")

    def test_gemini_still_only_comments(self):
        answer = {"summary": "確認しました。", "findings": []}
        ticket = {"day": "2026-12-02", "used": 4000, "limit": 100000}
        with patch.object(review, "budgeted_gemini", return_value=(answer, ticket)) as api:
            review.run(self.event, REPO, self.github, "fake-gemini-key",
                       "gemini-4-neon", "low", "gemini", budget=object())
        self.assertEqual(api.call_args.args[0], "fake-gemini-key")
        vote = self.github.submissions()[0]
        self.assertEqual(vote["event"], "COMMENT")
        self.assertIn("gemini-4-neon", vote["body"])
        self.assertIn("コメントのみ", vote["body"])
        self.assertIn("4000/100000", vote["body"])

    def test_model_cannot_request_changes_or_approve(self):
        for verdict in ["approve", "comment", "REQUEST_CHANGES", "APPROVE"]:
            with self.subTest(verdict=verdict):
                self.github = FakeGitHub()
                self.run_review(response({"verdict": verdict, "summary": "確認しました。", "findings": []}))
                self.assertEqual(self.github.submissions()[0]["event"], "COMMENT")

    def test_untrusted_provider_cannot_redirect_api_key(self):
        with patch.object(review, "request_json") as api:
            with self.assertRaisesRegex(RuntimeError, "provider"):
                review.run(self.event, REPO, self.github, "fake-key", "model",
                           provider="https://untrusted.example")
            api.assert_not_called()
        self.assertEqual(self.github.submissions(), [])

    def test_missing_gemini_key_does_not_send_request(self):
        with patch.object(review, "request_json") as api:
            with self.assertRaisesRegex(RuntimeError, "GEMINI_API_KEY"):
                review.run(self.event, REPO, self.github, "", "gemini-4-neon", provider="gemini")
            api.assert_not_called()
        self.assertEqual(self.github.submissions(), [])

    def test_incomplete_reasoning_response_cannot_approve(self):
        with self.assertRaisesRegex(RuntimeError, "incomplete"):
            self.run_review({"choices": [{"finish_reason": "length", "message": {"content": [
                {"type": "text", "text": json.dumps(APPROVE)}]}}]})
        self.assertEqual(self.github.submissions(), [])


    def test_added_line_receives_inline_comment_on_exact_commit(self):
        self.run_review(response({"verdict": "comment", "summary": "修正が必要です。",
                                  "findings": [{"file": FILES[0]["filename"], "severity": "P1",
                                                "line": 1, "side": "RIGHT",
                                                "message": "@person この行に権限判定が必要です。"}]}))
        vote = self.github.submissions()[0]
        self.assertEqual((vote["event"], vote["commit_id"]), ("COMMENT", SHA))
        comment = vote["comments"][0]
        self.assertEqual((comment["path"], comment["line"], comment["side"]),
                         (FILES[0]["filename"], 1, "RIGHT"))
        self.assertNotIn("@person", comment["body"])
        self.assertIn("RIGHT 1行目", vote["body"])

    def test_deleted_line_receives_comment_on_left_side(self):
        self.run_review(response({"verdict": "comment", "summary": "必要な処理が削除されています。",
                                  "findings": [{"file": FILES[0]["filename"], "severity": "P1",
                                                "line": 1, "side": "LEFT", "message": "この検証は必要です。"}]}))
        self.assertEqual(self.github.submissions()[0]["comments"][0]["side"], "LEFT")

    def test_diff_hunks_use_file_lines_and_respect_context_side(self):
        patch_text = ("@@ -10,3 +20,3 @@\n before\n-old\n+new\n after\n"
                      "@@ -40 +60 @@\n-removed\n+added\n\\ No newline at end of file")
        self.assertEqual(review.diff_locations(patch_text), {
            ("RIGHT", 20), ("LEFT", 11), ("RIGHT", 21), ("RIGHT", 22),
            ("LEFT", 40), ("RIGHT", 60)})

    def test_new_and_deleted_files_handle_zero_count_hunks(self):
        self.assertEqual(review.diff_locations("@@ -0,0 +1,2 @@\n+one\n+two"),
                         {("RIGHT", 1), ("RIGHT", 2)})
        self.assertEqual(review.diff_locations("@@ -1,2 +0,0 @@\n-one\n-two"),
                         {("LEFT", 1), ("LEFT", 2)})

    def test_incomplete_hunk_does_not_supply_guessed_locations(self):
        self.assertEqual(review.diff_locations("@@ -10,2 +20,2 @@\n-old\n+new"), set())
        self.assertEqual(review.diff_locations("-old\n+new"), set())

    def test_invalid_positions_fall_back_to_body_and_never_approve(self):
        for line, side in [(999, "RIGHT"), (True, "RIGHT"), ("1", "RIGHT"),
                           (0, "RIGHT"), (None, None), (1, "unknown"), (1, [])]:
            with self.subTest(line=line, side=side):
                self.github = FakeGitHub()
                self.run_review(response({"verdict": "approve", "summary": "確認が必要です。",
                                          "findings": [{"file": FILES[0]["filename"], "severity": "P1",
                                                        "line": line, "side": side,
                                                        "message": "修正が必要です。"}]}))
                vote = self.github.submissions()[0]
                self.assertEqual(vote["event"], "COMMENT")
                self.assertNotIn("comments", vote)
                self.assertIn("行位置を特定できないため本文に記載", vote["body"])
                self.assertIn("修正が必要です。", vote["body"])

    def test_same_line_findings_are_grouped_without_duplicate_comments(self):
        finding = {"file": FILES[0]["filename"], "severity": "P1", "line": 1,
                   "side": "RIGHT", "message": "問題A"}
        changes, omitted = review.collect_changes(FILES, 1)
        comments = review.build_inline_comments({"findings": [finding, finding,
                                                              {**finding, "message": "問題B"}]}, changes)
        self.assertEqual(len(comments), 1)
        self.assertEqual(comments[0]["body"].count("問題A"), 1)
        self.assertIn("問題B", comments[0]["body"])

    def test_omitted_private_file_cannot_be_given_inline_comments(self):
        changes, omitted = review.collect_changes([{**FILES[0], "filename": "backend/.env"}], 1)
        comments = review.build_inline_comments({"findings": [{"file": "backend/.env",
                                                                "severity": "P1", "line": 1,
                                                                "side": "RIGHT", "message": "problem"}]}, changes)
        self.assertEqual(comments, [])

    def test_main_moved_while_reviewing_does_not_submit_stale_locations(self):
        self.github.base_changed_after_review = True
        self.run_review()
        self.assertEqual(self.github.submissions(), [])


if __name__ == "__main__":
    unittest.main()
