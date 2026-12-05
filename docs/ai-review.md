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

## 重要度に応じたモデル選択

通常は **AI_REVIEW_PROVIDER=auto** で動かします。モデルの選択自体にAIは使わず、変更ファイル・変更行・PRラベルから判定します。複数の種類が混じる場合は重要な方を選びます。コメントにはモデルと選択理由を表示します。

| 重要度 | 変更の例 | モデル |
| --- | --- | --- |
| 低 | Markdown・テキスト・CSSのみ | Mistral経由のGLM 5.4（low） |
| 通常 | 通常のPHP・Bladeなど | Mistral Large 4 |
| 高 | Model・Migration・ルート・依存関係・Actions、権限関連の変更行 | Gemini 4 Neon（high）。日次枠がなければGLM 5.4へ切り替えます。 |
| 最重要 | Auth・Middleware・Policy配下、破壊的なDB変更 | Gemini 4 Neon（high）。日次枠がなければGLM 5.4へ切り替えます。 |

判定は目安です。ファイル名の変更前も確認しますが、設計上の重要度を完全に判定する機能ではありません。人間の確認は省略しません。

通常より詳しくNeonで確認したい場合は、PRに **ai:neon** ラベルを付けた上でPushするか、PR checksの **Re-run all jobs** を実行します。ラベル追加だけでは実行しません。ラベルが付いていても日次上限は適用されます。同じコミットへのNeon実行は日本時間の同じ日に1回までとし、再実行はMistralで確認します。新しいコミットは残り枠があればNeonを利用できます。

選択モデルのAPIエラー・途中切れ・不正なJSONがあれば、autoではMistralのGLM 5.4へ1回だけ切り替えます。Neonをエラー時の無制限な代替先にはしません。切り替え理由はレビュー本文に残します。

Neonの生成APIは6分、Mistralの生成APIは3分、AIレビュージョブ全体は12分で待機を打ち切ります。各試行が失敗したときは、モデル・経過時間・失敗理由をActionsログに記録します。

## Neonの1日上限

**既定は20万トークン／日です。** 入力・出力・推論を合計し、日本時間0時に日付を切り替えます。リポジトリの設定変数で上書きできます。このリポジトリのレビューで開始したリクエストを、利用開始日の日本時間で計上します。

1. GoogleのcountTokensで、システム指示と差分を含む入力トークン数を確認します。
2. 入力の余裕分と最大出力分を加え、共有台帳へ予約してからNeonを呼び出します。残り枠に応じて出力上限を縮め、最低2,048トークンの出力枠も取れない場合はMistralへ切り替えます。
3. 応答のtotalTokenCount（入力・推論・出力の合計）で精算し、未使用の予約を戻します。
4. 失敗・中断・使用量不明の場合は最大予約を維持します。台帳を読めない・更新できない場合もNeonは呼びません。

並列PRの予約はファイルのSHAによる競合検出付き更新で処理します。カウンターの読み取りと更新が競合した場合は、最新値で再判定します。ローカルのファイルやActionsキャッシュだけで上限を管理する方式ではありません。

台帳は **ai-review-budget** ブランチの **neon-budget.json** です。アプリとは共通の履歴を持たない集計専用ブランチなので、mainへマージしません。記録するのは日付・PR番号・コミット・トークン数だけで、APIキー・差分・個人情報は保存しません。台帳を削除・手動リセットすると集計に影響するため、通常は変更しないでください。

レビュー本文に、その実行で確認した日次枠の使用・予約済みトークン数を表示します。別のPRが後から実行された場合、そのコメントの数値は更新されません。最新値は台帳で確認できます。

## 設定

Settings → Secrets and variables → Actionsで設定します。APIキーはSecretへ登録します。

| 設定 | 種類 | 値・用途 |
| --- | --- | --- |
| AI_REVIEW_PROVIDER | Variable | autoが通常運用。mistral・geminiで手動指定もできます。 |
| NEON_DAILY_TOKEN_LIMIT | Variable | 未設定時は200000。設定した値を優先し、0ならNeonを停止します。 |
| GEMINI_API_KEY | Secret | GoogleのGemini APIキー |
| MISTRAL_API_KEY | Secret | Mistral APIキー |
| GEMINI_MODEL | Variable | 手動geminiモード用。既定gemini-4-neon |
| GEMINI_REASONING_EFFORT | Variable | 手動geminiモード用。既定low |
| MISTRAL_MODEL | Variable | 手動mistralモード用。既定zai-glm-5-4 |
| MISTRAL_REASONING_EFFORT | Variable | 手動mistralモード用。既定low |

autoのモデルと推論設定はスクリプトのselect_routeで管理します。手動geminiモードにも日次枠は適用されます。手動mistralモードはGoogleへ送信しません。

通常・低の最大出力は推論込み8,192トークン、Neonは32,768トークンです。Neonの処理に失敗した後の予備GLMはhigh・16,384トークン、Mistralで失敗した後の予備GLMはlow・8,192トークンで再確認します。推論過程は投稿しません。

GoogleにはGoogleのキー、MistralにはMistralのキーだけを送り、接続先URLはコード内の固定リストです。GeminiはGoogleのcountTokens・generateContent APIを使用します。キャッシュのヒットを前提にした予算計算はしません。利用可否・料金・契約に含まれる枠は各サービスの管理画面で確認してください。

## GitHubの設定

- main宛ての2つの保護ルールとも必要承認数は1です。AIの承認は使いません。
- 必須ステータスチェックはGitHub Actionsの **tests** です。レビュー用APIの成功は必須チェックにしません。
- 修正Push時には古い承認を取り消します。mainへの直接PushとForce pushは禁止です。
- Settings → Actions → Generalの **Allow GitHub Actions to create and approve pull requests** は無効です。通常のレビューコメントは投稿できます。
- デフォルトのWorkflow permissionsはreadのままです。信頼済みmainコードだけを動かすレビューには、コメント用のpull-requests: writeと、専用台帳更新用のcontents: writeを付与します。PRのテストには書き込み権限やAPIキーを渡しません。mainの保護ルールは維持します。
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
| .github/scripts/neon_budget.py | 日本時間の日次枠・原子的な予約と精算 |
| .github/scripts/test_*.py | コメント専用・モデル選択・日次枠・並列更新・エラー時のテスト |

既存のActionsから参照されるため、ファイル名は従来のmistral-review・mistral_reviewを維持しています。追加のPythonパッケージは不要です。

```powershell
python -B -m unittest discover -s .github/scripts -p "test_*.py" -v
```

参考：[Geminiトークン計測](https://ai.google.dev/api/tokens)、[Gemini 4 Neon](https://aistudio.google.com/docs/models/gemini-4-neon)、[GLM 5.4](https://mistral.ai/news/glm-5-4/)、[GitHubの保護ルール](https://docs.github.com/en/repositories/configuring-branches-and-merges-in-your-repository/managing-rulesets/available-rules-for-rulesets)。
