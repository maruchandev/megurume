# Mistral AIによるPRレビュー

## チームの運用

必要なApproveは2件のままにします。通常は **AIが1件、PR作成者以外の人間が1件** を担当します。AIは自動マージしません。条件が揃った後、人がSquash and mergeします。

GitHubの「承認2件」という設定だけでは、その内訳をAI・人間に固定できません。この運用では人間の確認を必ず1名残してください。設定で厳密に人間の確認を必須にする場合は、人間だけの組織チームを作り、全ファイルに対してそのチームの承認1件を要求する設定を別途追加します。承認2件の設定だけなら、人間2名の承認でも条件を満たします。

## 動く順番

1. 同じリポジトリの作業ブランチから、main宛てにPRを作ります。
2. PR checksが、変更したPHPの書式（Pint）とLaravel全体のテストを実行します。DBはメモリ上のSQLiteを使います。
3. 完了すると、mainに入っているレビュー用スクリプトがPRの差分をMistralへ送ります。
4. テスト成功・差分の確認完了・修正が必要な指摘なしの場合、github-actions[bot]が対象コミットへApproveを投稿します。
5. 指摘がある場合は、Files changedの該当行へコメントし、PR全体のレビュー本文にも内容を残します。追加行・変更後の文脈行はRIGHT、削除行はLEFTです。差分内で位置を確認できない指摘は、行に付けず本文に残します。
6. 作成者以外の人間が動作と差分を確認し、Approveします。
7. 競合など他の条件も満たしたら、人がマージします。

修正をPushしたらテストとAIレビューを再実行します。現在のルールでは、人間の承認もPushで無効になる場合があるため、最後の修正後に承認を集めます。

AIに指摘がある場合、判断が不確かな場合、APIエラーの場合、差分が多すぎる場合は、AIのApproveを出しません。AI自身の承認は再レビュー前に取り消し、人間の承認はこの処理では取り消しません。

レビュー基盤（.github/workflows・.github/scripts）の変更は、自分自身の承認機構をAIに承認させないため対象外です。導入時を含め、この変更は人間2名で確認します。AIが使えない場合も、必要に応じて人間2名が確認する運用にできます。

## GitHubで必要な設定

1. Settings → Secrets and variables → Actions → New repository secretに、名前 **MISTRAL_API_KEY** でMistralのAPIキーを登録します。キーはチャットやソースコードに貼りません。
2. Settings → Actions → General → Workflow permissionsで、**Allow GitHub Actions to create and approve pull requests** を有効にします。デフォルトの権限はreadのままで構いません。レビューのジョブだけがpull-requests: writeを使います。
   組織ポリシーでチェックできない場合は、先に[maruchanlabの組織Actions設定](https://github.com/organizations/maruchanlab/settings/actions)を組織管理者が確認します。組織側が禁止している設定は、リポジトリ単体では有効化できません。
3. この設定ファイルを含むPRを、人間2名で確認してmainへマージします。workflow_runのレビュー処理は、mainに入った後から有効になります。
4. 次の小さなPRで、BotのApproveと人間1名のApproveがGitHubの必要承認数に計上されることを確認します。キーと権限が未設定の状態では、AIによる承認は検証できません。

モデルを変える場合は、ActionsのRepository variable **MISTRAL_MODEL** に、利用できるモデルIDを登録します。未指定時は **zai-glm-5-3（GLM 5.3）** です。Mistral API経由で利用するZ.ai製のコード向けモデルで、既存のMISTRAL_API_KEYを使用します。利用料金とモデルの利用可否はMistralの契約によります。

推論の強さはRepository variable **MISTRAL_REASONING_EFFORT** で変更できます。未指定時は **low**、GLM 5.3ではlow・high・maxを使用できます。出力上限は推論を含め8,192トークンです。推論過程はレビューに掲載せず、最終回答のJSONだけを使用します。上限に達して回答が途中で切れた場合は承認しません。他のモデルへ変えるときは、そのモデルで利用できる推論設定も確認してください。

PRが既に開いている場合は、mainへの導入後、ActionsのPR checksから対象PRの実行を選び、Re-run all jobsを実行すると再レビューできます。コンフリクトがあるPRではpull_requestのテストが動かないため、先に競合を解消します。DraftとForkのPRはAI承認の対象外です。

## 送信する内容と制限

- Mistralへ送るのは、GitHubが返すファイル名とテキスト差分です。コードが外部APIへ送信され、API利用料が発生します。
- .env、秘密鍵、DBファイルなどと、その名前からリネームされたファイルは送信しません。対象に含まれていた場合は、差分全体を確認できていないため承認しません。コード内へ直書きされた秘密情報まで完全に検出する機能ではありません。
- 1回の上限は30ファイル、差分合計60,000文字、1ファイル8,000文字です。画像などの差分未取得や、上限による省略があれば承認しません。
- 行コメントの位置はGitHubの差分から検証します。同じ行への複数の指摘はまとめ、レビュー中に対象コミットやmainが変わった場合は投稿を見送ります。
- レビューの処理ではPRのコードや生成物を実行しません。PRコードのテストと、APIキーを扱うレビューは別ジョブ・別ワークフローで実行します。
- AIの判定は誤る場合があります。設計との整合性や画面の使い勝手は、人間も確認します。

## 設定を書く場所

| ファイル | 役割 |
| --- | --- |
| .github/workflows/pr-checks.yml | PRのテスト・Pint。APIキーは渡しません。 |
| .github/workflows/mistral-review.yml | テスト完了後のレビュー起動。mainのスクリプトを使います。 |
| .github/scripts/mistral_review.py | 差分取得、Mistral呼び出し、Approveまたはコメントの投稿 |
| .github/scripts/test_mistral_review.py | 承認判定とエラー時の動作のテスト |

Pythonの標準ライブラリだけを使用します。スクリプトのテストは次で実行できます。

```powershell
python -B -m unittest discover -s .github/scripts -p "test_*.py" -v
```

参考：[GitHub ActionsのApprove設定](https://docs.github.com/en/repositories/managing-your-repositorys-settings-and-features/enabling-features-for-your-repository/managing-github-actions-settings-for-a-repository)、[GitHubのルール設定](https://docs.github.com/en/repositories/configuring-branches-and-merges-in-your-repository/managing-rulesets/available-rules-for-rulesets)、[Mistral Chat API](https://docs.mistral.ai/api/endpoint/chat)、[GLM 5.3](https://docs.mistral.ai/models/zai-glm-5-3)、[推論モデルの応答形式](https://docs.mistral.ai/inference/conversations/reasoning)。
