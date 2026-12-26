# AI のつなぎ方（MCP）

Claude Code・Claude Desktop・Codex などから台帳を読めます。AI ができる書き込みは、水質検査の結果と、報告書のまとめの**下書き**だけです。下書きは、人が画面で確かめるまで、期限・報告書・対応に入りません。測定や作業の記録、登録・変更・削除はできません。設定しなければ窓口は閉じています。

## 窓口から出さないもの

お客様の電話・メール・住所と窓口の人、契約の中身、施設の住所と保健所の電話、社内のメモ、写真と書類、使う人の一覧。

## サーバー側

```php
define('KY_API_TOKEN', '（php -r "echo bin2hex(random_bytes(32));" で作った文字列）');
```

窓口は `kyokusou.php?api=mcp`、合言葉は `X-KYOKUSOU-Token` の見出しで送ります。同じ接続元から10分に10回まちがえると、しばらく止まります。

## 手元の PC（Claude Code の例）

```sh
claude mcp add kyokusou \
  -e KYOKUSOU_URL=https://example.co.jp/yokusou/kyokusou.php \
  -e KYOKUSOU_TOKEN=（サーバーに入れた合言葉） \
  -- php /path/to/kyokusou_mcp.php
```

URL は https にしてください。手元の PC にも PHP（curl の拡張つき）が要ります。

| 名前 | 内容 |
|---|---|
| `ky_summary` | 概要（きょう測定がそろっていない浴槽、検査の期限、遅れている作業、対応、条例が未確認の施設） |
| `ky_sites` / `ky_tubs` | 施設／施設の浴槽と設備（範囲・検査と作業の期限） |
| `ky_measures` | 1つの設備の期間の測定と作業 |
| `ky_due` | 期限を過ぎた・近い・未確認のもの。止めている設備は `stopped`、使用を始めて確かめの済んでいない設備は `resumed_to_check` に分けて出す |
| `ky_tests` / `ky_acts` | 水質検査の記録／対応 |
| `ky_report` | 1か月の報告書の材料 |
| `ky_draft_test` | 水質検査の結果の下書き（成績書から写す） |
| `ky_draft_report` | 報告書のまとめの下書き |
| `ky_rules` | 決まり・菌が出たときの順番・確かめる先・出どころ |

使い方の例：「今月、残留塩素が範囲から外れた浴槽と、そのときしたことを並べて」「この成績書の結果を下書きにして」「11月の報告書のまとめを下書きして」

お客様と施設の名前・測定の中身が AI のサービスに送られます。使う前に、会社の決まりとお客様との約束を確かめてください。
