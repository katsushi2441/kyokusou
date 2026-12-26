<?php
/**
 * Kurage 浴槽水質台帳 — MCP サーバー（手元の PC に置くブリッジ・1ファイル・依存ライブラリなし）。
 *
 * サーバーに置いた kyokusou.php の AI の窓口（?api=mcp）を、HTTPS 越しに Claude Code / Claude Desktop / Codex などの AI につなぐ。
 * AI ができるのは、読むこと（概要・施設・浴槽・測定・期限・検査・対応・報告書の材料・決まり）と、水質検査の結果と報告書のまとめの下書きを作ることだけ。
 * 下書きは人が台帳の画面で確かめるまで、記録・期限・報告・対応に入らない。登録・変更・削除はできない。
 * お客様の連絡先と住所・社内のメモ・写真・使う人の一覧は、サーバーの側で出さない。
 *
 * サーバー側の準備: kyokusou_config.php に合言葉を入れる（未定義・空なら窓口は閉じている）
 *   define('KY_API_TOKEN', '（php -r "echo bin2hex(random_bytes(32));" で作った文字列）');
 *
 * 手元の PC での登録（Claude Code）:
 *   claude mcp add kyokusou \
 *     -e KYOKUSOU_URL=https://example.co.jp/yokusou/kyokusou.php \
 *     -e KYOKUSOU_TOKEN=（サーバーに入れた合言葉） \
 *     -- php /path/to/kyokusou_mcp.php
 *
 * プロトコル: MCP stdio transport（JSON-RPC 2.0・1行1メッセージ）。
 * MIT License / (c) 株式会社エクスブリッジ
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

$URL = getenv('KYOKUSOU_URL') ?: '';
$TOKEN = getenv('KYOKUSOU_TOKEN') ?: '';

if ($URL === '' || $TOKEN === '') {
    fwrite(STDERR, "KYOKUSOU_URL と KYOKUSOU_TOKEN を環境変数で渡してください。\n例: claude mcp add kyokusou -e KYOKUSOU_URL=https://example.co.jp/yokusou/kyokusou.php -e KYOKUSOU_TOKEN=xxxx -- php " . __FILE__ . "\n");
    exit(1);
}
if (stripos($URL, 'https://') !== 0 && stripos($URL, 'http://127.0.0.1') !== 0 && stripos($URL, 'http://localhost') !== 0) {
    fwrite(STDERR, "KYOKUSOU_URL は https:// で指定してください（合言葉とお客様の情報が平文で流れるため）。\n");
    exit(1);
}

function ky_api(string $cmd, array $args): array
{
    $ch = curl_init($GLOBALS['URL'] . (strpos($GLOBALS['URL'], '?') === false ? '?' : '&') . 'api=mcp');
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode(['cmd' => $cmd, 'args' => $args], JSON_UNESCAPED_UNICODE),
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'X-KYOKUSOU-Token: ' . $GLOBALS['TOKEN']],
        CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 30, CURLOPT_CONNECTTIMEOUT => 10, CURLOPT_FOLLOWLOCATION => false,
    ]);
    $body = curl_exec($ch); $err = curl_error($ch); $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
    if ($body === false) { return [false, 'サーバーにつながりません: ' . $err]; }
    $j = json_decode((string)$body, true);
    if (!is_array($j)) { return [false, 'API の応答が JSON ではありません（HTTP ' . $code . '）。KYOKUSOU_URL が kyokusou.php を指しているか確かめてください。']; }
    if (empty($j['ok'])) { return [false, (string)($j['error'] ?? 'エラー（HTTP ' . $code . '）')]; }
    return [true, json_encode($j['result'], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)];
}

$S = fn(array $props, array $req = []) => ['type' => 'object', 'properties' => $props ?: new stdClass(), 'required' => $req];
$int = fn(string $d) => ['type' => 'integer', 'description' => $d];
$str = fn(string $d) => ['type' => 'string', 'description' => $d];
$en = fn(array $e, string $d) => ['type' => 'string', 'enum' => $e, 'description' => $d];
$T = [
    'summary' => ['概要：施設と設備の数、きょう測定がそろっていない浴槽、水質検査の期限（過ぎた・近い・未確認）、遅れている作業、使用を止めている設備の数、使用を始めて確かめの済んでいない設備の数、終わっていない対応、条例を確かめていない施設、AI の下書きの数。', $S([])],
    'sites' => ['施設の一覧（お客様の名前・基準・測る回数・条例を確かめた日・期限の数）。連絡先と住所は出さない。', $S([])],
    'tubs' => ['1つの施設の浴槽と設備の一覧（湯の使いかた・消毒・見る範囲・検査の期限・作業の期限・止めているか）。', $S(['site_id' => $int('施設の id')], ['site_id'])],
    'measures' => ['1つの設備の、期間の測定（残留塩素・温度・pH・したこと）と、した作業。', $S(['tub_id' => $int('設備の id'), 'from' => $str('始まり（2026-04-01。省くと30日前）'), 'to' => $str('終わり（省くと今日）')], ['tub_id'])],
    'due' => ['水質検査と作業の期限を過ぎた・近い・未確認のもの。止めている設備は期限に入れず、stopped に、再開の前に確かめることと一緒に分けて出す。使用を始めたあとに確かめる設備は resumed_to_check。再開してよいかは言わない（施設と保健所が決める）。', $S(['site_id' => $int('施設の id。省くと全部')])],
    'tests' => ['水質検査の記録（新しい100）。項目ごとの値と基準。', $S(['site_id' => $int('施設の id。省くと全部')])],
    'acts' => ['対応（残留塩素が外れた・検査で菌が出た・患者や疑いの発生など）。初めは終わっていないものだけ。', $S(['site_id' => $int('施設の id。省くと全部'), 'include_done' => ['type' => 'boolean', 'description' => '終わったものも読む']])],
    'report' => ['1つの施設の、1か月の報告書の材料（測定のまとめ・測っていない日・作業・検査・対応）。', $S(['site_id' => $int('施設の id'), 'month' => $str('月（2026-04）')], ['site_id', 'month'])],
    'draft_test' => ['水質検査の結果の下書きを作る（成績書から写すとき）。人が成績書と見比べて確かめるまで記録にならない。成績書に無い項目は推し量らず、渡さない（未入力のまま残る）。', $S(['tub_id' => $int('設備の id'), 'sampled_on' => $str('採水した日（2026-04-01）'), 'reported_on' => $str('結果が出た日'), 'lab' => $str('検査機関'), 'no' => $str('成績書の番号'), 'spot' => $str('採水した場所・時刻'), 'legi' => $en(['nd', 'det'], 'レジオネラ属菌。nd=不検出（10cfu/100mL 未満）・det=検出'), 'legi_n' => $str('検出の数 cfu/100mL（検出のとき）'), 'coli' => $en(['nd', 'le1', 'gt1'], '大腸菌。nd=検出しない・le1=1個/mL 以下で検出・gt1=1個/mL を超えて検出'), 'turb' => $str('濁度（度）'), 'toc' => $str('TOC mg/L'), 'kmno' => $str('過マンガン酸カリウム消費量 mg/L'), 'color' => $str('色度（原湯・上がり用湯だけ）'), 'ph' => $str('pH（原湯・上がり用湯だけ）'), 'remark' => $str('ようす・説明（報告に載る。安全とは書かない）'), 'by' => $str('下書きを作った者の名前')], ['tub_id', 'sampled_on', 'reported_on'])],
    'draft_report' => ['報告書の「お客様へのまとめ」の下書きを作る。人が画面で確かめるまで報告書に入らない。測っていない日・未確認のことを「問題なし」と書かない。', $S(['site_id' => $int('施設の id'), 'month' => $str('月（2026-04）'), 'comment' => $str('まとめ'), 'by' => $str('下書きを作った者の名前')], ['site_id', 'month', 'comment'])],
    'rules' => ['公衆浴場・旅館業の衛生等管理要領などの決まり、菌が出たとき・患者が出たときの順番、確かめる先、出どころ。', $S([])],
];
$TOOLS = []; $MAP = []; foreach ($T as $k => $x) { $TOOLS[] = ['name' => 'ky_' . $k, 'description' => $x[0], 'inputSchema' => $x[1]]; $MAP['ky_' . $k] = $k; }

function reply($id, array $result): void { fwrite(STDOUT, json_encode(['jsonrpc' => '2.0', 'id' => $id, 'result' => $result], JSON_UNESCAPED_UNICODE) . "\n"); fflush(STDOUT); }
function reply_err($id, int $code, string $msg): void { fwrite(STDOUT, json_encode(['jsonrpc' => '2.0', 'id' => $id, 'error' => ['code' => $code, 'message' => $msg]], JSON_UNESCAPED_UNICODE) . "\n"); fflush(STDOUT); }

while (($line = fgets(STDIN)) !== false) {
    $line = trim($line);
    if ($line === '') { continue; }
    $m = json_decode($line, true);
    if (!is_array($m)) { reply_err(null, -32700, 'Parse error'); continue; }
    $id = $m['id'] ?? null;
    $method = (string)($m['method'] ?? '');
    if ($id === null) { continue; }   // 通知（notifications/initialized など）には返事をしない
    switch ($method) {
        case 'initialize':
            reply($id, ['protocolVersion' => (string)($m['params']['protocolVersion'] ?? '2025-06-18'), 'capabilities' => ['tools' => new stdClass()],
                'serverInfo' => ['name' => 'kyokusou', 'version' => '0.1.0'],
                'instructions' => 'Kurage 浴槽水質台帳（水処理会社が、旅館・銭湯・介護施設などの浴槽の残留塩素・水質検査・清掃を記録して報告する台帳）の窓口です。記録は測った時の値と検査の結果で、お湯に菌がいないことや入浴の安全の証明ではありません。「未確認」「測っていない」は問題が無いという意味ではないので、そのまま伝えてください。基準は自治体の条例で違います。菌が出たとき・患者や疑いのある人が出たときは、保健所への連絡と指示を先にしてください。連絡先・住所・社内のメモはこの窓口からは出ません。検査の結果と報告書のまとめは下書きだけ作れ、人が画面で確かめるまで記録になりません。']);
            break;
        case 'ping': reply($id, []); break;
        case 'tools/list': reply($id, ['tools' => $TOOLS]); break;
        case 'tools/call':
            $name = (string)($m['params']['name'] ?? '');
            $args = (array)($m['params']['arguments'] ?? []);
            if (!isset($MAP[$name])) {
                reply($id, ['content' => [['type' => 'text', 'text' => 'この機能は使えません: ' . $name]], 'isError' => true]); break;
            }
            [$ok, $text] = ky_api($MAP[$name], $args);
            reply($id, ['content' => [['type' => 'text', 'text' => $text]], 'isError' => !$ok]);
            break;
        default: reply_err($id, -32601, 'Method not found: ' . $method);
    }
}
