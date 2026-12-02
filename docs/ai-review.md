# AIレビューの使い方

## チームの運用

**AIはコメント専用、人間1名がApproveします。** 作成者以外の、書き込み権限を持つメンバーが差分と動作を確認してください。AIはApprove・Request changes・自動マージを行いません。

マージには、人間1名の有効なApproveと、必須チェック **tests** の成功が必要です。testsではPythonのレビュー処理テスト、変更したPHPのPint、Laravel全体のテストを実行します。修正をPushしたら、テストとAIレビューを再実行し、古い人間の承認も取り消して再確認します。

AIに指摘があっても、それだけでマージを禁止する設定にはしていません。指摘の妥当性と修正の要否は人間が判断します。AIのAPIエラーでレビューできない場合も、人間の確認とtestsの成功は省略しません。

## 動く順番

1. 同じリポジトリの作業ブランチからmain宛てにPRを作成します。
2. PR checksがPintと自動テストを実行します。DBはメモリ上のSQLiteです。
3. 完了後、mainの信頼済みスクリプトが差分をAIへ送ります。
4. AI reviewが日本語の要約と指摘をCommentとして投稿します。行位置を確認できた指摘はFiles changedの該当行にも表示します。
5. 人間がAIの指摘・差分・動作を確認し、必要なら修正を依頼します。修正後は再レビューします。
6. 作成者以外の人間1名がApproveし、tests成功・競合解消などの条件が揃ったら、人がSquash and mergeします。

設計との整合性・画面の使い勝手・AIの見逃しは、人間も確認してください。

## モデルの設定

Settings → Secrets and variables → Actionsで設定します。APIキーはSecretへ登録し、チャットやコードへ貼りません。

| 設定 | 種類 | 既定値・用途 |
| --- | --- | --- |
| AI_REVIEW_PROVIDER | Variable | gemini。mistralへ変更すればGLMを使用できます。 |
| GEMINI_API_KEY | Secret | GoogleのGemini APIキー |
| GEMINI_MODEL | Variable | gemini-4-neon（Gemini 4 Neon） |
| GEMINI_REASONING_EFFORT | Variable | low |
| MISTRAL_API_KEY | Secret | Mistral APIキー。mistral選択時のみ使用します。 |
| MISTRAL_MODEL | Variable | zai-glm-5-3（GLM 5.3） |
| MISTRAL_REASONING_EFFORT | Variable | low。GLMではhigh・maxも利用できます。 |

1回につき選択した接続先だけを呼び出します。GoogleにはGeminiのキー、MistralにはMistralのキーを使用し、他方へキーを送りません。接続先URLはコード内の固定リストです。GeminiはGoogle公式のOpenAI互換エンドポイントを使用します。APIの利用可否・料金・上限は各契約によります。

出力上限は推論を含め8,192トークンです。推論過程は投稿せず、最終回答のJSONだけを使用します。回答の途中切れや不正なJSONではレビューを投稿せず、Actionsを失敗させます。エラー後に手動で別プロバイダーへ切り替えられます。自動で別サービスへコードを送ることはしません。

## GitHubの設定

- main宛ての2つの保護ルールとも必要承認数は1です。AIの承認は使いません。
- 必須ステータスチェックはGitHub Actionsの **tests** です。レビュー用APIの成功は必須チェックにしません。
- 修正Push時には古い承認を取り消します。mainへの直接PushとForce pushは禁止です。
- Settings → Actions → Generalの **Allow GitHub Actions to create and approve pull requests** は無効です。通常のレビューコメントは投稿できます。
- デフォルトのWorkflow permissionsはreadのままです。レビューのジョブだけにpull-requests: writeを付与します。
- 従来のAIのApproveは、人間1名の承認へ移行する際に取り消します。人間の承認は移行処理で取り消しません。

既存PRを再レビューするときは、ActionsのPR checksで対象PRの **Re-run all jobs** を実行します。新しいAI reviewが完了後に起動します。Draft・Fork・競合のあるPRは対象外です。

## 送信する内容と制限

- 選択したAIへ送るのは、GitHubが返すファイル名とテキスト差分です。
- .env、秘密鍵、DBファイルなどと、その名前からリネームされたファイルは送信しません。コードへ直書きされた秘密情報まで完全に検出する機能ではありません。
- 上限は30ファイル、合計60,000文字、1ファイル8,000文字です。差分が省略された場合は、本文に未確認範囲を明記します。
- 行位置は差分から検証します。位置不明の指摘は本文に残します。レビュー中に対象コミットやmainが変わった場合は投稿を見送ります。
- APIキーを扱うレビューではPRコードや生成物を実行しません。PRコードのテストとAPIキーを使うレビューは、別のワークフローで実行します。

## 設定を書く場所

| ファイル | 役割 |
| --- | --- |
| .github/workflows/pr-checks.yml | 秘密情報を使わないPRテスト・Pint |
| .github/workflows/mistral-review.yml | AI reviewの起動と接続先・Secretの指定 |
| .github/scripts/mistral_review.py | 差分取得、AI呼び出し、コメントのみの投稿 |
| .github/scripts/test_mistral_review.py | 承認しないこと、行コメント、エラー時の動作のテスト |

既存のActionsから参照されるため、ファイル名は従来のmistral-review・mistral_reviewを維持しています。追加のPythonパッケージは不要です。

```powershell
python -B -m unittest discover -s .github/scripts -p "test_*.py" -v
```

参考：[Gemini OpenAI互換API](https://ai.google.dev/gemini-api/docs/openai)、[Gemini 4 Neon](https://aistudio.google.com/docs/models/gemini-4-neon)、[GLM 5.3](https://docs.mistral.ai/models/zai-glm-5-3)、[GitHubの保護ルール](https://docs.github.com/en/repositories/configuring-branches-and-merges-in-your-repository/managing-rulesets/available-rules-for-rulesets)。
