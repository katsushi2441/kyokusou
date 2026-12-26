<?php
/**
 * Kurage 浴槽水質台帳 — 共通の部品（入力・データベース・ログイン・画面・写真・CSV の部品・AI の窓口の入口）。
 * MIT License / (c) 株式会社エクスブリッジ
 */
const KY_FIELD_EDIT_DAYS = 7;                        // 巡回の担当と施設の人が、自分の記録を直せる日数（それより前は事務が直す）
const KY_PASS_MIN = 10;                              // 合言葉の最低の文字数

function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function ky_self(): string { return (string)strtok((string)($_SERVER['REQUEST_URI'] ?? '/kyokusou.php'), '?'); }
function ky_u(string $p = '', array $q = array()): string { $q = ($p !== '' ? array('p' => $p) : array()) + $q; return ky_self() . ($q ? '?' . http_build_query($q) : ''); }
function ky_https(): bool { return (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' && $_SERVER['HTTPS'] !== '') || strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https'; }
function ky_path(): string { return rtrim(str_replace('\\', '/', dirname(ky_self())), '/') . '/'; }
function ky_now(): string { return date('Y-m-d H:i:s'); }
function ky_today(): string { return defined('KY_TODAY') ? KY_TODAY : date('Y-m-d'); }
/** 日付の入力を Y-m-d にする（2026-04-01・2026/4/1・2026年4月1日・令和8年4月1日・20260401）。読めない・暦に無い日付は ''。 */
function ky_date(string $s): string
{
    $s = trim(mb_convert_kana($s, 'as', 'UTF-8'));
    $era = array('令和' => 2018, 'R' => 2018, '平成' => 1988, 'H' => 1988, '昭和' => 1925, 'S' => 1925);
    $rng = array(2018 => array('2019-05-01', '9999-12-31'), 1988 => array('1989-01-08', '2019-04-30'), 1925 => array('1926-12-25', '1989-01-07'));
    if (preg_match('/^(令和|平成|昭和|R|H|S)\s*(\d{1,2}|元)\s*[年.\/-]\s*(\d{1,2})\s*[月.\/-]\s*(\d{1,2})\s*日?$/u', $s, $m)) {
        $b = $era[$m[1]]; $y = ($m[2] === '元' ? 1 : (int)$m[2]) + $b; $mo = (int)$m[3]; $d = (int)$m[4];
        if (!checkdate($mo, $d, $y)) return '';
        $r = sprintf('%04d-%02d-%02d', $y, $mo, $d); return $r >= $rng[$b][0] && $r <= $rng[$b][1] ? $r : '';
    }
    if (preg_match('/^(\d{4})\s*[年.\/-]\s*(\d{1,2})\s*[月.\/-]\s*(\d{1,2})\s*日?$/u', $s, $m) || preg_match('/^(\d{4})(\d{2})(\d{2})$/', $s, $m)) { $y = (int)$m[1]; $mo = (int)$m[2]; $d = (int)$m[3]; }
    else return '';
    return $y >= 1900 && checkdate($mo, $d, $y) ? sprintf('%04d-%02d-%02d', $y, $mo, $d) : '';
}
function ky_ym(string $s): string { return preg_match('/^(\d{4})-(\d{2})$/', $s, $m) && (int)$m[2] >= 1 && (int)$m[2] <= 12 && (int)$m[1] >= 2000 ? $s : ''; }
function ky_days(string $from, string $to): int { return (int)round((strtotime($to . ' 12:00') - strtotime($from . ' 12:00')) / 86400); }
function ky_add_days(string $ymd, int $n): string { return $ymd === '' ? '' : date('Y-m-d', strtotime($ymd . ' 12:00 ' . ($n >= 0 ? '+' : '') . $n . ' days')); }
/** 月を足す。足した先の月に同じ日が無ければ、その月の最後の日にする。 */
function ky_add_months(string $ymd, int $months): string
{
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $ymd, $m)) return '';
    $t = (int)$m[1] * 12 + (int)$m[2] - 1 + $months; $y = intdiv($t, 12); $mo = $t % 12 + 1;
    return sprintf('%04d-%02d-%02d', $y, $mo, min((int)$m[3], (int)date('t', mktime(0, 0, 0, $mo, 1, $y))));
}
function ky_month_end(string $ymd): string { return date('Y-m-t', strtotime(substr($ymd, 0, 7) . '-01 12:00')); }
/** 整数の入力（全角も）。読めなければ null。 */
function ky_int(string $s): ?int { $s = trim(mb_convert_kana($s, 'as', 'UTF-8')); return preg_match('/^\d{1,5}$/', $s) ? (int)$s : null; }

/** 数（残留塩素は小数2けた、温度は1けた）。0 も入れられる。空は ''、読めなければ null。 */
function ky_num(string $s, float $max, int $dec = 1): ?string
{
    $s = trim(str_replace('．', '.', mb_convert_kana($s, 'as', 'UTF-8'))); if ($s === '') return '';
    if (!preg_match('/^\d{1,6}(\.\d{1,' . $dec . '})?$/', $s) || (float)$s > $max) return null;
    return str_contains($s = sprintf('%.' . $dec . 'f', (float)$s), '.') ? rtrim(rtrim($s, '0'), '.') : $s;
}
/** 時刻（9:05・0905・９時５分）を 09:05 にする。読めなければ ''。 */
function ky_time(string $s): string { $s = trim(mb_convert_kana($s, 'as', 'UTF-8')); return (preg_match('/^(\d{1,2})\s*[:時]\s*(\d{1,2})\s*分?$/u', $s, $m) || preg_match('/^(\d{2})(\d{2})$/', $s, $m)) && (int)$m[1] < 24 && (int)$m[2] < 60 ? sprintf('%02d:%02d', $m[1], $m[2]) : ''; }

/* ================= データの置き場 ================= */
function ky_sandbox(): string
{
    static $id = null;
    if ($id !== null) return $id;
    $id = '';
    if (!KY_DEMO) return $id;
    $c = (string)($_COOKIE['ky_d'] ?? '');
    if (preg_match('/^[a-f0-9]{16}$/', $c) && is_dir(KY_DATA_DIR . '/demo/' . $c)) $id = $c;
    elseif (preg_match('/bot|crawl|spider|slurp|preview|fetch|curl|python|http|monitor/i', (string)($_SERVER['HTTP_USER_AGENT'] ?? 'bot'))) return $id = '0000000000000000';
    else $id = bin2hex(random_bytes(8));
    if ($id !== $c && PHP_SAPI !== 'cli') setcookie('ky_d', $id, array('expires' => time() + 86400 * 2, 'path' => rtrim(str_replace('\\', '/', dirname(ky_self())), '/') . '/', 'secure' => ky_https(), 'httponly' => true, 'samesite' => 'Lax'));
    return $id;
}
function ky_dir(): string
{
    $d = KY_DATA_DIR . (KY_DEMO ? '/demo/' . ky_sandbox() : '');
    if (!is_dir($d)) {
        mkdir($d, 0700, true);
        if (KY_DEMO) ky_demo_sweep();
    }
    if (!is_file(KY_DATA_DIR . '/.htaccess')) @file_put_contents(KY_DATA_DIR . '/.htaccess', "Require all denied\n");
    return $d;
}
function ky_rmtree(string $d): void
{
    foreach (glob($d . '/{,.}[!.,!..]*', GLOB_BRACE) ?: array() as $f) is_dir($f) ? ky_rmtree($f) : @unlink($f);
    @rmdir($d);
}
function ky_demo_sweep(): void { foreach (glob(KY_DATA_DIR . '/demo/*', GLOB_ONLYDIR) ?: array() as $d) if (filemtime($d) < time() - 86400 * 2) ky_rmtree($d); }
function ky_ensure_table(PDO $db, string $table, array $spec, string $extra): void
{
    $db->exec('CREATE TABLE IF NOT EXISTS ' . $table . ' (id INTEGER PRIMARY KEY AUTOINCREMENT, created_at TEXT, updated_at TEXT' . ($extra !== '' ? ', ' . $extra : '') . ')');
    $have = array_column($db->query('PRAGMA table_info(' . $table . ')')->fetchAll(), 'name');
    foreach ($spec as $f) if (!in_array($f['k'], $have, true)) $db->exec('ALTER TABLE ' . $table . ' ADD COLUMN ' . $f['k'] . ' ' . (in_array($f['t'] ?? 'text', array('check', 'int'), true) ? 'INTEGER NOT NULL DEFAULT 0' : "TEXT NOT NULL DEFAULT ''"));
}
function ky_db(): PDO
{
    static $db = null;
    if ($db) return $db;
    $path = ky_dir() . '/kyokusou.sqlite'; $new = !is_file($path);
    $db = new PDO('sqlite:' . $path, null, null, array(PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC));
    $db->exec('PRAGMA busy_timeout=5000; PRAGMA journal_mode=' . (KY_DEMO ? 'DELETE' : 'WAL') . '; PRAGMA foreign_keys=ON;');
    $db->exec('CREATE TABLE IF NOT EXISTS settings (k TEXT PRIMARY KEY, v TEXT)');
    // 使う人。stamp は、合言葉・役割・停止を変えるたびに作り直す印（開いたままの画面を止めるため）
    $db->exec("CREATE TABLE IF NOT EXISTS users (id INTEGER PRIMARY KEY AUTOINCREMENT, login TEXT NOT NULL UNIQUE, name TEXT NOT NULL, role TEXT NOT NULL, site_id INTEGER NOT NULL DEFAULT 0, hash TEXT NOT NULL, active INTEGER NOT NULL DEFAULT 1, stamp TEXT NOT NULL, last_at TEXT NOT NULL DEFAULT '', created_at TEXT, updated_at TEXT)");
    ky_ensure_table($db, 'clients', ky_spec('client'), '');
    ky_ensure_table($db, 'sites', ky_spec('site'), 'client_id INTEGER NOT NULL REFERENCES clients(id)');
    ky_ensure_table($db, 'tubs', ky_spec('tub'), "site_id INTEGER NOT NULL REFERENCES sites(id), plans TEXT NOT NULL DEFAULT '{}', sort INTEGER NOT NULL DEFAULT 0");
    // 測定。cl=残留塩素 temp=温度。why は測らなかった理由、off=1 は休業日。lo/hi は、保存したときの範囲（あとで基準を変えても、前の記録の見かたは変わらない）
    $db->exec("CREATE TABLE IF NOT EXISTS meas (id INTEGER PRIMARY KEY AUTOINCREMENT, tub_id INTEGER NOT NULL REFERENCES tubs(id), done_on TEXT NOT NULL, done_at TEXT NOT NULL DEFAULT '', user_id INTEGER, person TEXT NOT NULL DEFAULT '', cl TEXT NOT NULL DEFAULT '', temp TEXT NOT NULL DEFAULT '', ph TEXT NOT NULL DEFAULT '', peak INTEGER NOT NULL DEFAULT 0, lo TEXT NOT NULL DEFAULT '', hi TEXT NOT NULL DEFAULT '', act TEXT NOT NULL DEFAULT '', note TEXT NOT NULL DEFAULT '', why TEXT NOT NULL DEFAULT '', off INTEGER NOT NULL DEFAULT 0, src TEXT NOT NULL DEFAULT '', once TEXT UNIQUE, created_at TEXT, updated_at TEXT)");
    $db->exec("CREATE TABLE IF NOT EXISTS jobs (id INTEGER PRIMARY KEY AUTOINCREMENT, tub_id INTEGER NOT NULL REFERENCES tubs(id), task TEXT NOT NULL, done_on TEXT NOT NULL, user_id INTEGER, person TEXT NOT NULL DEFAULT '', how TEXT NOT NULL DEFAULT '', note TEXT NOT NULL DEFAULT '', once TEXT UNIQUE, created_at TEXT, updated_at TEXT)");
    ky_ensure_table($db, 'tests', ky_spec('test'), "tub_id INTEGER NOT NULL REFERENCES tubs(id), status TEXT NOT NULL DEFAULT '', draft_by TEXT NOT NULL DEFAULT '', once TEXT UNIQUE");
    ky_ensure_table($db, 'acts', ky_spec('act'), "site_id INTEGER NOT NULL REFERENCES sites(id), tub_id INTEGER, meas_id INTEGER, test_id INTEGER, steps TEXT NOT NULL DEFAULT '{}', once TEXT UNIQUE");
    $db->exec("CREATE TABLE IF NOT EXISTS reports (id INTEGER PRIMARY KEY AUTOINCREMENT, site_id INTEGER NOT NULL REFERENCES sites(id), ym TEXT NOT NULL, comment TEXT NOT NULL DEFAULT '', draft TEXT NOT NULL DEFAULT '', draft_by TEXT NOT NULL DEFAULT '', sent_on TEXT NOT NULL DEFAULT '', created_at TEXT, updated_at TEXT, UNIQUE(site_id, ym))");
    // 止めていた期間（設備の状態を「使っている」に戻したときに残す）と、使用を始めたあとに確かめた記録
    $db->exec("CREATE TABLE IF NOT EXISTS stops (id INTEGER PRIMARY KEY AUTOINCREMENT, tub_id INTEGER NOT NULL REFERENCES tubs(id), from_on TEXT NOT NULL, to_on TEXT NOT NULL, person TEXT NOT NULL DEFAULT '', created_at TEXT, updated_at TEXT)");
    $db->exec("CREATE TABLE IF NOT EXISTS backs (id INTEGER PRIMARY KEY AUTOINCREMENT, tub_id INTEGER NOT NULL REFERENCES tubs(id), from_on TEXT NOT NULL, to_on TEXT NOT NULL, person TEXT NOT NULL DEFAULT '', created_at TEXT, updated_at TEXT)");
    // 直した・消した記録。いつ・誰が・前の中身・理由
    $db->exec("CREATE TABLE IF NOT EXISTS logs (id INTEGER PRIMARY KEY AUTOINCREMENT, site_id INTEGER NOT NULL, tab TEXT NOT NULL, row_id INTEGER NOT NULL, what TEXT NOT NULL, before TEXT NOT NULL DEFAULT '', reason TEXT NOT NULL DEFAULT '', person TEXT NOT NULL DEFAULT '', created_at TEXT, updated_at TEXT)");
    $db->exec("CREATE TABLE IF NOT EXISTS files (id INTEGER PRIMARY KEY AUTOINCREMENT, owner TEXT NOT NULL, owner_id INTEGER NOT NULL, name TEXT NOT NULL, path TEXT NOT NULL, mime TEXT NOT NULL DEFAULT '', size INTEGER NOT NULL DEFAULT 0, caption TEXT NOT NULL DEFAULT '', pub INTEGER NOT NULL DEFAULT 0, created_at TEXT, updated_at TEXT)");
    $db->exec('CREATE UNIQUE INDEX IF NOT EXISTS t_name ON tubs(site_id, name); CREATE INDEX IF NOT EXISTS s_c ON sites(client_id); CREATE INDEX IF NOT EXISTS m_t ON meas(tub_id, done_on); CREATE INDEX IF NOT EXISTS j_t ON jobs(tub_id, task, done_on); CREATE INDEX IF NOT EXISTS e_t ON tests(tub_id, sampled_on); CREATE INDEX IF NOT EXISTS a_s ON acts(site_id, state); CREATE INDEX IF NOT EXISTS f_o ON files(owner, owner_id); CREATE INDEX IF NOT EXISTS l_r ON logs(tab, row_id); CREATE INDEX IF NOT EXISTS p_t ON stops(tub_id); CREATE INDEX IF NOT EXISTS b_t ON backs(tub_id); CREATE INDEX IF NOT EXISTS a_t ON acts(tub_id)');
    if ($new && KY_DEMO) ky_demo_seed($db);
    if (KY_DEMO) @touch(ky_dir());
    return $db;
}
function ky_one(string $sql, array $a = array()): ?array { $s = ky_db()->prepare($sql); $s->execute($a); return $s->fetch() ?: null; }
function ky_all(string $sql, array $a = array()): array { $s = ky_db()->prepare($sql); $s->execute($a); return $s->fetchAll(); }
function ky_exec(string $sql, array $a = array()): void { ky_db()->prepare($sql)->execute($a); }
function ky_count(string $sql, array $a = array()): int { return (int)array_values(ky_one($sql, $a) ?? array(0))[0]; }
function ky_set(string $k, ?string $v = null): string
{
    if ($v !== null) { ky_exec('INSERT INTO settings (k, v) VALUES (?, ?) ON CONFLICT(k) DO UPDATE SET v = excluded.v', array($k, $v)); return $v; }
    return (string)(ky_one('SELECT v FROM settings WHERE k = ?', array($k))['v'] ?? '');
}
function ky_insert(string $table, array $v): int
{
    $v += array('created_at' => ky_now(), 'updated_at' => ky_now());
    ky_exec('INSERT INTO ' . $table . ' (' . implode(', ', array_keys($v)) . ') VALUES (' . implode(', ', array_fill(0, count($v), '?')) . ')', array_values($v));
    return (int)ky_db()->lastInsertId();
}
function ky_update(string $table, int $id, array $v): void
{
    $v['updated_at'] = ky_now();
    ky_exec('UPDATE ' . $table . ' SET ' . implode(', ', array_map(fn($k) => $k . ' = ?', array_keys($v))) . ' WHERE id = ?', array_merge(array_values($v), array($id)));
}
function ky_get(string $table, int $id): ?array { return $id ? ky_one('SELECT * FROM ' . $table . ' WHERE id = ?', array($id)) : null; }
/* ================= ログイン（1人ずつ） ================= */
function ky_new_stamp(): string { return bin2hex(random_bytes(12)); }
/** 入った印。置いたフォルダ・人・役割・合言葉のハッシュ・stamp から作り、開くたびに確かめる（同じホストに複数置いても混ざらない・停止や変更ですぐ止まる）。 */
function ky_fp(array $u): string { return hash('sha256', implode("\0", array(KY_HOME, realpath(KY_DATA_DIR) ?: KY_DATA_DIR, $u['id'], $u['role'], $u['site_id'], $u['hash'], $u['stamp']))); }
function ky_session_start(): void
{
    session_name('kyokusou_' . substr(hash('sha256', KY_HOME . "\0" . KY_DATA_DIR), 0, 12));
    ini_set('session.use_strict_mode', '1'); ini_set('session.use_only_cookies', '1');
    session_set_cookie_params(array('lifetime' => 0, 'path' => ky_path(), 'secure' => ky_https(), 'httponly' => true, 'samesite' => 'Lax'));
    session_start();
}
/** いま入っている人。毎回データベースを読み、停止・合言葉の変更・役割の変更があれば、入っていないものとする。 */
function ky_me(): ?array
{
    static $me = false; if ($me !== false) return $me;
    if (KY_DEMO) { $r = (string)($_SESSION['ky_demo_role'] ?? 'office'); if (!isset(ky_roles()[$r])) $r = 'office'; return $me = array('id' => array('office' => 1, 'field' => 2, 'site' => 3)[$r], 'name' => array('office' => '見本 一子', 'field' => '見本 二郎', 'site' => '見本 三葉')[$r], 'login' => 'demo', 'role' => $r, 'site_id' => $r === 'site' ? 1 : 0); }
    $s = $_SESSION['ky_in'] ?? null; if (!is_array($s)) return $me = null; $u = ky_get('users', (int)($s['id'] ?? 0));
    return $me = $u && (int)$u['active'] === 1 && hash_equals(ky_fp($u), (string)($s['fp'] ?? '')) ? $u : null;
}
function ky_in(): bool { return ky_me() !== null; }
function ky_office(): bool { return (ky_me()['role'] ?? '') === 'office'; }
function ky_enter(array $u): void { session_regenerate_id(true); $_SESSION = array('ky_in' => array('id' => (int)$u['id'], 'fp' => ky_fp($u))); }
function ky_roles(): array { return array('office' => '事務', 'field' => '巡回の担当', 'site' => '施設の人'); }
/** 施設の人が見られる施設の番号（事務と巡回の担当は 0 ＝ 全部）。どの読み出しも、必ずこれで絞る。 */
function ky_only(): int { $m = PHP_SAPI === 'cli' && !getenv('KY_WEB_TEST') && !isset($_SESSION['ky_in']) ? null : ky_me(); return $m && $m['role'] === 'site' ? max(-1, (int)$m['site_id'] ?: -1) : 0; }
function ky_can_site(int $site): bool { $o = ky_only(); return $o === 0 || $o === $site; }
/** 合言葉の決まり。戻り値はエラーの言葉。 */
function ky_pass_check(string $p, string $login): string
{
    if (mb_strlen($p) < KY_PASS_MIN) return '合言葉は ' . KY_PASS_MIN . ' 文字以上にしてください。'; if (strlen($p) > 72) return '合言葉が長すぎます（72バイトまで）。';
    return $login !== '' && mb_stripos($p, $login) !== false ? '合言葉に、入るときの名前を入れないでください。' : (count(array_unique(mb_str_split($p))) < 4 ? '同じ文字の繰り返しの合言葉は使えません。' : '');
}
/** ほかに、入れる事務の人がいるか（最後の1人を停止・変更させない）。 */
function ky_other_office(int $id): bool { return ky_count("SELECT COUNT(*) FROM users WHERE role = 'office' AND active = 1 AND id <> ?", array($id)) > 0; }
function ky_csrf(): string { if (empty($_SESSION['ky_csrf'])) $_SESSION['ky_csrf'] = bin2hex(random_bytes(16)); return '<input type="hidden" name="csrf" value="' . h($_SESSION['ky_csrf']) . '">'; }
function ky_csrf_ok(): bool { return isset($_SESSION['ky_csrf'], $_POST['csrf']) && is_string($_POST['csrf']) && hash_equals((string)$_SESSION['ky_csrf'], $_POST['csrf']); }
function ky_post(): bool { return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'; }
function ky_go(string $url): void { header('Location: ' . $url); }
/**
 * 合言葉を試す回数（10分で、同じ接続元から10回・同じ名前へ20回まちがえるまで）。確かめる前に1回と数え、合っていたら外す。
 * ファイルに鍵を掛けて読み書きするので、同時に何本送られても数え落とさない。false なら止めている。
 */
function ky_gate(string $file, string $login = '', bool $undo = false): bool
{
    $h = @fopen(ky_dir() . '/' . $file, 'c+'); if (!$h) return false;
    flock($h, LOCK_EX); $now = time(); $keys = array('ip:' . (string)($_SERVER['REMOTE_ADDR'] ?? '') => 10); if ($login !== '') $keys['login:' . hash('sha256', mb_strtolower($login))] = 20;
    $a = json_decode((string)stream_get_contents($h), true) ?: array();
    foreach ($a as $k => $ts) { $a[$k] = array_values(array_filter((array)$ts, fn($t) => $t > $now - 600)); if (!$a[$k]) unset($a[$k]); }
    $ok = true; foreach ($keys as $k => $max) if (count($a[$k] ?? array()) >= $max) $ok = false;
    if ($undo) { foreach ($keys as $k => $_) if (!empty($a[$k])) { array_pop($a[$k]); if (!$a[$k]) unset($a[$k]); } } elseif ($ok) foreach ($keys as $k => $_) $a[$k][] = $now;
    ftruncate($h, 0); rewind($h); fwrite($h, (string)json_encode($a)); fflush($h); flock($h, LOCK_UN); fclose($h);
    return $ok;
}
/* ================= 画面の共通部品 ================= */
function ky_head(string $title): void
{
    header('Content-Type: text/html; charset=utf-8'); header('Cache-Control: no-store'); header('X-Content-Type-Options: nosniff'); header('Referrer-Policy: same-origin'); header('X-Frame-Options: SAMEORIGIN');
    $robots = !KY_DEMO;   // 社内に置く前提なので、デモ以外は検索に出さない
    if ($robots) header('X-Robots-Tag: noindex');
    $c = h(KY_BRAND_COLOR);
    echo '<!doctype html><html lang="ja"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">'
       . ($robots ? '<meta name="robots" content="noindex">' : '') . '<meta name="color-scheme" content="light only"><meta name="theme-color" content="' . $c . '"><title>' . h($title) . '</title><style>'
       . ':root{--b:' . $c . ';--bd:#0f5566;--ink:#1b2329;--mut:#55626c;--line:#d3e3e8;--paper:#f4fafb;--soft:#e2f1f5}'
       . '*{box-sizing:border-box}html,body{overflow-x:hidden;max-width:100%}'
       . 'body{margin:0;background:var(--paper);color:var(--ink);font-family:-apple-system,BlinkMacSystemFont,"Segoe UI","Hiragino Sans","Noto Sans JP",Meiryo,sans-serif;line-height:1.7;-webkit-text-size-adjust:100%}'
       . 'img{max-width:100%}.wrap{max-width:1140px;margin:0 auto;padding:14px}a{color:var(--bd)}'
       . 'header.top{background:#fff;border-bottom:3px solid var(--b)}header.top .wrap{display:flex;align-items:center;gap:10px;padding:9px 14px;flex-wrap:wrap}'
       . 'a.brand{display:flex;align-items:center;gap:8px;color:var(--ink);text-decoration:none;font-weight:900;font-size:16.5px;min-width:0}a.brand img{width:32px;height:36px;object-fit:contain;flex:0 0 auto}a.brand small{display:block;font-size:11px;font-weight:400;color:var(--mut);line-height:1.2}'
       . 'nav.tabs{display:flex;gap:6px;flex-wrap:wrap;margin-left:auto;align-items:center}nav.tabs a{font-size:13px;padding:5px 11px;border:1px solid var(--line);border-radius:99px;text-decoration:none;color:var(--mut);background:#fff;white-space:nowrap}nav.tabs a.on{border-color:var(--b);color:var(--bd);font-weight:800}'
       . '.card{background:#fff;border:1px solid var(--line);border-radius:16px;padding:16px;margin:12px 0;min-width:0}'
       . 'h1{font-size:21px;margin:2px 0 8px;line-height:1.4;word-break:break-word}h2{font-size:16.5px;margin:0 0 8px}h3{font-size:15px;margin:12px 0 6px}p{margin:0 0 8px}.mut{color:var(--mut);font-size:13.5px}'
       . '.btn{display:inline-flex;align-items:center;justify-content:center;gap:6px;background:var(--b);color:#fff;border:0;border-radius:12px;padding:11px 18px;font-size:15px;font-weight:800;cursor:pointer;text-decoration:none;font-family:inherit;-webkit-appearance:none}'
       . '.btn.ghost{background:#fff;color:var(--bd);border:2px solid var(--b)}.btn.gray{background:#fff;color:var(--mut);border:2px solid #ccd7de}.btn.sm{font-size:13px;padding:6px 12px;border-radius:9px;white-space:nowrap}'
       . '.lv{display:inline-block;border-radius:7px;padding:1px 9px;font-size:12.5px;font-weight:900;white-space:nowrap}.lv.over,.lv.leak,.lv.trouble,.lv.notfixed,.lv.ng{background:#fdeaea;color:#a11d1d;border:1px solid #eab6b6}.lv.near,.lv.draft,.lv.unknown,.lv.hold{background:#fff4d6;color:#7a5200;border:1px solid #ecd08a}.lv.ok,.lv.fixed{background:#e7f5ea;color:#1c5e2c;border:1px solid #addcb7}.lv.gray,.lv.na{background:#eef0f2;color:#4b5563;border:1px solid #d1d5db}'
       . 'input[type=text],input[type=password],input[type=search],input[type=file],select,textarea{width:100%;font-size:16px;font-family:inherit;border:2px solid var(--line);border-radius:11px;padding:9px 12px;background:#fff;color:var(--ink)}textarea{min-height:80px;line-height:1.7}'
       . 'label.f{display:block;font-size:13px;font-weight:800;margin:10px 0 4px}label.c{display:inline-flex;gap:6px;align-items:flex-start;margin:10px 12px 2px 0;font-size:14.5px;font-weight:700}label.c input{margin-top:6px}.req{color:#b42318}'
       . '.fg{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:0 12px}.fg>*{min-width:0}.w1{grid-column:span 6}.w2{grid-column:span 3}.w3{grid-column:span 2}.fg h3.g{grid-column:span 6;border-top:1px dashed var(--line);padding-top:10px;margin:14px 0 0;color:var(--bd)}'
       . '.grid2{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:12px}.grid2>*{min-width:0}.grid4{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px}.grid4>*{min-width:0}'
       . '.scroll-x{overflow-x:auto;-webkit-overflow-scrolling:touch;max-width:100%}table{border-collapse:collapse;width:100%;font-size:13.5px}th,td{border-bottom:1px solid var(--line);padding:7px 9px;text-align:left;vertical-align:top;word-break:break-word}th{background:#e4f1f4;white-space:nowrap;font-size:12.5px}td.n,th.n{text-align:right;font-variant-numeric:tabular-nums;white-space:nowrap}td.d{white-space:nowrap}'
       . 'dl.meta{display:grid;grid-template-columns:max-content minmax(0,1fr);gap:3px 14px;margin:0;font-size:13.5px}dl.meta dt{color:var(--mut)}dl.meta dd{margin:0;word-break:break-word}'
       . '.stat{background:#fff;border:1px solid var(--line);border-radius:14px;padding:12px 14px;min-width:0;display:block}.stat b{display:block;font-size:24px;line-height:1.2}.stat span{font-size:12.5px;color:var(--mut)}a.stat{text-decoration:none;color:var(--ink)}.stat b.ng{color:#a11d1d}'
       . '.note{background:#fff8e6;border:1px solid #e9c46a;color:#5e4500;border-radius:10px;padding:8px 12px;font-size:13px;margin:10px 0}.info{background:#e8f4f7;border:1px solid #b5d6df;color:#0f5566;border-radius:10px;padding:8px 12px;font-size:13px;margin:10px 0}'
       . '.demo{background:#fff8e6;border:1px solid #e3b440;color:#6b4d00;border-radius:10px;padding:8px 12px;font-size:13px;margin:10px 0}.err{background:#fdeaea;border:1px solid #eab6b6;color:#8a2f2f;border-radius:10px;padding:8px 12px;font-size:14px;margin:10px 0}.ok-msg{background:#e7f5ea;border:1px solid #addcb7;color:#1c5e2c;border-radius:10px;padding:8px 12px;font-size:14px;margin:10px 0}'
       . '.bar{display:flex;gap:8px;align-items:center;flex-wrap:wrap}.bar select{width:auto;max-width:100%}.bar input[type=search]{max-width:320px}li{overflow-wrap:anywhere}'
       . '.photos{display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:10px}.photos figure{margin:0;background:#f2f8f9;border:1px solid var(--line);border-radius:10px;padding:6px}.photos img{width:100%;height:130px;object-fit:cover;border-radius:6px;display:block}.photos figcaption{font-size:12.5px;color:var(--mut);margin-top:4px;word-break:break-all}.photos .pdf{display:flex;align-items:center;justify-content:center;height:130px;background:#fff;border:1px dashed var(--line);border-radius:6px;font-weight:900;color:var(--bd);text-decoration:none}'
       . 'details.box{background:#f6fbfc;border:1px solid var(--line);border-radius:12px;padding:10px 14px;margin:8px 0}'
       . '.nw{white-space:nowrap}.lnk{border:0;background:none;color:var(--mut);text-decoration:underline;font:inherit;cursor:pointer;padding:0}h3.g{color:var(--bd)}.map{position:relative;min-width:640px;border:1px solid var(--line);border-radius:10px;background:#fff}.map img,.map .blank{display:block;width:100%}.map .blank{aspect-ratio:3/2;background:linear-gradient(var(--line) 1px,transparent 1px) 0 0/100% 10%,linear-gradient(90deg,var(--line) 1px,transparent 1px) 0 0/6.666% 100%}.pin{position:absolute;transform:translate(-50%,-50%);min-width:26px;text-align:center;white-space:nowrap;font-size:12.5px;font-weight:900;line-height:1.3;padding:3px 7px;border-radius:99px;border:2px solid #7b8790;background:#fff;color:var(--ink);text-decoration:none}.pin.s-ok{border-color:#2f8a4a;background:#e7f5ea;color:#1c5e2c}.pin.s-near{border-color:#c79a2a;background:#fff4d6;color:#7a5200}.pin.s-ng,.pin.s-over{border-color:#c03b3b;background:#fdeaea;color:#a11d1d}.pin.s-unknown{background:#eef0f2;color:#4b5563}.pin.new{border-color:var(--bd);background:var(--bd);color:#fff;pointer-events:none}'
       . '[hidden]{display:none!important}footer{text-align:center;font-size:12px;color:var(--mut);padding:14px 0 calc(26px + env(safe-area-inset-bottom))}footer a{color:var(--mut)}'
       . '@media(max-width:760px){.grid2{grid-template-columns:minmax(0,1fr)}.grid4{grid-template-columns:repeat(2,minmax(0,1fr))}.w2,.w3{grid-column:span 6}nav.tabs{margin-left:0;width:100%}.scroll-x>table{min-width:680px}.scroll-x>table.stack{min-width:0}.stack,.stack tbody,.stack tr,.stack td{display:block}.stack tr:first-child{display:none}.stack tr{border-bottom:1px solid var(--line);padding:8px 0}.stack td{border:0;padding:3px 0}}'
       . '@media print{header.top,.noprint,footer,.demo,.owner-bar{display:none!important}body{background:#fff;font-size:10.5pt}.card{border:0;padding:0;margin:0 0 10px}.wrap{max-width:none;padding:0}th{background:#eee!important;-webkit-print-color-adjust:exact;print-color-adjust:exact}.scroll-x{overflow:visible}}'
       . '</style></head><body>';
}
function ky_top(string $on = ''): void
{
    $me = $on !== 'login' ? ky_me() : null; $r = $me['role'] ?? '';
    $tabs = $r === 'office' ? array('' => 'ホーム', 'sites' => '施設と浴槽', 'clients' => 'お客様', 'due' => '期限', 'tests' => '水質検査', 'acts' => '対応', 'report' => '報告書') : ($r === 'site' ? array('' => 'きょうの記録', 'sites' => '浴槽と設備', 'tests' => '水質検査', 'acts' => '対応') : array('' => 'ホーム', 'sites' => '施設と浴槽', 'due' => '期限', 'tests' => '水質検査', 'acts' => '対応'));
    echo '<header class="top"><div class="wrap"><a class="brand" href="' . h(ky_u()) . '"><img src="kyokusou-mascot.png" width="32" height="36" alt="Kurage"><span>' . KY_NAME . '<small>' . h(KY_ORG_NAME) . ($me ? '・' . h($me['name'] . '（' . ky_roles()[$me['role']] . '）') : '') . '</small></span></a>';
    if ($me) { echo '<nav class="tabs">'; foreach ($tabs as $p => $t) echo '<a class="' . ($p === $on ? 'on' : '') . '" href="' . h(ky_u($p)) . '">' . h($t) . '</a>'; echo '</nav>'; }
    echo '</div></header><div class="wrap">';
    if (KY_DEMO) { echo '<div class="demo bar" style="justify-content:space-between"><span>これはデモです。入っているのは架空の会社と施設の見本で、あなた専用です（ほかの人には見えません）。2日たつと消えます。</span><form method="post" class="bar" action="' . h(ky_u('role')) . '">' . ky_csrf(); foreach (ky_roles() as $k => $l) echo $k === $r ? '<b class="lv ok">' . h($l) . 'の画面</b>' : '<button class="btn gray sm" name="role" value="' . $k . '">' . h($l) . 'の画面にする</button>'; echo '</form></div>'; }
}
/** 画面と印刷の下に必ず出す断り。 */
function ky_disclaimer(): string { return 'この台帳は、測った値・検査の結果・した作業の記録です。お湯に菌がいないことや、入浴の安全を証明するものではありません。基準は自治体の条例で違うので、施設のある保健所に確かめてください。「未確認」「測っていない」は、問題が無いという意味ではありません。'; }
function ky_foot(): void
{
    $me = http_response_code() === 200 || ky_in() ? ky_me() : null;
    echo '<p class="mut noprint" style="margin-top:16px">' . h(ky_disclaimer()) . ($me ? '確かめる先は <a href="' . h(ky_u('rules')) . '">決まりと出どころ</a> に載せています。' : '') . '</p></div><footer>' . KY_NAME;
    if ($me) echo '　<a href="' . h(ky_u('rules')) . '">決まりと出どころ</a>';
    if (ky_office()) echo '　<a href="' . h(ky_u('users')) . '">使う人</a>　<a href="' . h(ky_u('settings')) . '">設定</a>';
    if (!KY_DEMO && $me) echo '　<a href="' . h(ky_u('password')) . '">自分の合言葉</a>　<form method="post" action="' . h(ky_u('logout')) . '" style="display:inline">' . ky_csrf() . '<button class="lnk">ログアウト</button></form>';
    if (KY_DEMO) echo '<p style="margin:6px 0">これはデモです。<a href="./#ref=kyokusou-demo-foot">製品の説明を見る</a></p>';
    echo '</footer></body></html>';
}
function ky_404(string $why = '見つかりません', int $code = 404): void { http_response_code($code); ky_head($why . '｜' . KY_NAME); ky_top('x'); echo '<div class="card"><h1>' . h($why) . '</h1><a class="btn" href="' . h(ky_u()) . '">はじめの画面へ</a></div>'; ky_foot(); }
function ky_msgs(string $msg, string $err): string { return ($msg !== '' ? '<div class="ok-msg">' . h($msg) . '</div>' : '') . ($err !== '' ? '<div class="err">' . nl2br(h($err)) . '</div>' : ''); }
function ky_tag(string $cls, string $text): string { return '<span class="lv ' . h($cls) . '">' . h($text) . '</span>'; }
function ky_flash(?string $s = null): string { if ($s !== null) { $_SESSION['ky_flash'] = $s; return ''; } $m = (string)($_SESSION['ky_flash'] ?? ''); unset($_SESSION['ky_flash']); return $m; }
/** 期限の文字（画面と印刷の両方で使う）。分からないものは「未確認」。 */
function ky_due_text(array $d): string
{
    if ($d['st'] === 'unknown') return '未確認'; if (in_array($d['st'], array('na', 'stop'), true)) return $d['why'];
    $n = ky_days(ky_today(), $d['date']); return $d['date'] . '（' . ($n < 0 ? -$n . '日過ぎた' : 'あと' . $n . '日') . '）';
}
function ky_due_cell(array $d): string
{
    if (in_array($d['st'], array('na', 'stop'), true)) return ky_tag('gray', $d['why']); $why = '<br><span class="mut">' . h($d['why']) . '</span>'; if ($d['st'] === 'unknown') return ky_tag('unknown', '未確認') . $why;
    $n = ky_days(ky_today(), $d['date']); return '<b class="nw">' . h($d['date']) . '</b> ' . ky_tag($d['st'], $n < 0 ? -$n . '日過ぎた' : 'あと' . $n . '日') . $why;
}
function ky_u_na(string $x): string { return $x !== '' ? h($x) : ky_tag('unknown', '未確認'); }
function ky_get_i(string $k): int { return is_scalar($_GET[$k] ?? 0) ? (int)($_GET[$k] ?? 0) : 0; }
function ky_get_s(string $k): string { return is_string($_GET[$k] ?? '') ? ($_GET[$k] ?? '') : ''; }
function ky_post_s(string $k, int $n = 300): string { return is_string($_POST[$k] ?? '') ? mb_substr(trim(mb_scrub($_POST[$k] ?? '', 'UTF-8')), 0, $n) : ''; }
function ky_once(): string { return is_string($_POST['once'] ?? null) && preg_match('/^[a-f0-9]{24}$/', $_POST['once']) ? $_POST['once'] : bin2hex(random_bytes(12)); }
function ky_once_js(): string { return '<script>(function(){var f=document.querySelector("form[data-once]");if(!f)return;f.addEventListener("submit",function(e){if(f.dataset.sent){e.preventDefault();return}f.dataset.sent=1});addEventListener("pageshow",function(){delete f.dataset.sent})})()</script>'; }
function ky_begin(string $title, string $tab, string $btn = '', string $err = ''): void { ky_head($title . '｜' . KY_NAME); ky_top($tab); echo ky_msgs(ky_flash(), $err) . ky_h1($title, $btn); }
function ky_card(string $h, string $body): string { return '<div class="card"><h2>' . h($h) . '</h2>' . $body . '</div>'; }

function ky_fields(array $spec, array $v): string
{
    $o = '<div class="fg">';
    foreach ($spec as $f) {
        $k = $f['k']; $t = $f['t'] ?? 'text'; $val = (string)($v[$k] ?? ''); $w = 'w' . ($f['w'] ?? 2);
        if (!empty($f['g'])) $o .= '<h3 class="g" data-g="' . h($k) . '">' . h($f['g']) . '</h3>';
        $lab = h($f['l']) . (!empty($f['req']) ? ' <span class="req">*</span>' : ''); $help = !empty($f['help']) ? '<p class="mut" style="margin:2px 0 0">' . h($f['help']) . '</p>' : '';
        if ($t === 'check') { $o .= '<div class="' . $w . '" data-f="' . h($k) . '"><label class="c"><input type="checkbox" id="f_' . h($k) . '" name="' . h($k) . '" value="1"' . ((int)$val ? ' checked' : '') . '> <span>' . $lab . '</span></label>' . $help . '</div>'; continue; }
        $o .= '<div class="' . $w . '" data-f="' . h($k) . '"><label class="f" for="f_' . h($k) . '">' . $lab . '</label>';
        if ($t === 'select' || $t === 'ref') { $o .= '<select id="f_' . h($k) . '" name="' . h($k) . '">'; foreach ($f['o'] ?? array('' => '（なし）') as $ok => $ot) $o .= '<option value="' . h($ok) . '"' . ((string)$ok === $val ? ' selected' : '') . '>' . h($ot) . '</option>'; $o .= '</select>'; }
        elseif ($t === 'textarea') $o .= '<textarea id="f_' . h($k) . '" name="' . h($k) . '">' . h($val) . '</textarea>';
        else $o .= '<input type="text" id="f_' . h($k) . '" name="' . h($k) . '" value="' . h($val) . '" placeholder="' . h($f['ph'] ?? ($t === 'date' ? '2026-04-01' : '')) . '"' . ($t === 'num' ? ' inputmode="decimal"' : '') . ($t === 'date' ? ' autocomplete="off"' : '') . '>';
        $o .= $help . '</div>';
    }
    return $o . '</div>';
}
/** 送られた値を欄の決まりで読む。戻り値は [値, エラー]。読めない値は、黙って空にしない。 */
function ky_read(array $spec, array $src): array
{
    $v = array(); $err = '';
    foreach ($spec as $f) {
        $k = $f['k']; $t = $f['t'] ?? 'text'; $in = $src[$k] ?? ''; $in = is_scalar($in) ? (string)$in : '';
        if ($t === 'check') { $v[$k] = $in !== '' && $in !== '0' ? 1 : 0; continue; }
        $raw = trim(mb_scrub($in, 'UTF-8')); $e = '';
        if (!empty($f['req']) && $raw === '') $e = $f['l'] . ($t === 'select' ? 'を選んでください。' : 'を入れてください。');
        if ($t === 'date' && $raw !== '') { $d = ky_date($raw); if ($d === '') $e = $f['l'] . '「' . mb_substr($raw, 0, 30) . '」は、暦に無いか読めない日付です。2026-04-01 のように入れてください。'; $raw = $d ?: $raw; }
        if ($t === 'num' && $raw !== '') { $x = ky_num($raw, (float)$f['max'], (int)($f['dec'] ?? 1)); if ($x === null) $e = $f['l'] . '「' . mb_substr($raw, 0, 30) . '」は、' . $f['max'] . ' までの数（小数は' . ($f['dec'] ?? 1) . 'けたまで）で入れてください。'; $raw = $x ?? $raw; }
        if ($t === 'select' && !array_key_exists($raw, $f['o'])) { $e = $f['l'] . 'の値が選ぶ欄にありません。'; $raw = ''; }
        if ($e !== '' && $err === '') $err = $e;
        $v[$k] = mb_substr((string)$raw, 0, $t === 'textarea' ? 4000 : 300);
    }
    return array($v, $err);
}
function ky_h1(string $t, string $btn = ''): string { return '<div class="bar" style="justify-content:space-between"><h1>' . h($t) . '</h1><div class="bar noprint">' . $btn . '</div></div>'; }
function ky_a(string $label, string $p, array $q = array(), string $cls = 'btn ghost sm'): string { return '<a class="' . $cls . '" href="' . h(ky_u($p, $q)) . '">' . h($label) . '</a>'; }
/** $stack=true は、スマホで1行ずつ縦に並べる（押す所が画面の外に出ないように）。 */
function ky_table(array $head, array $rows, string $empty, bool $stack = false): string
{
    if (!$rows) return '<p class="mut">' . h($empty) . '</p>';
    $o = '<div class="scroll-x"><table' . ($stack ? ' class="stack"' : '') . '><tr>'; foreach ($head as $x) $o .= '<th>' . h($x) . '</th>'; $o .= '</tr>';
    foreach ($rows as $r) { $o .= '<tr>'; foreach ($r as $c) $o .= '<td>' . $c . '</td>'; $o .= '</tr>'; }
    return $o . '</table></div>';
}
/** 登録と直しの共通の形。 */
function ky_edit_form(string $title, array $spec, array $v, string $err, string $del, string $tab, string $lead = ''): void
{
    ky_head($title . '｜' . KY_NAME); ky_top($tab);
    echo '<div class="card"><h1>' . h($title) . '</h1>' . ($lead !== '' ? '<p class="mut">' . h($lead) . '</p>' : '') . ky_msgs('', $err) . '<form method="post">' . ky_csrf() . ky_fields($spec, $v) . '<p style="margin-top:14px"><button class="btn" name="save" value="1">保存する</button></p></form>'
       . ($del !== '' ? '<form method="post" onsubmit="return confirm(\'消します。元に戻せません。よろしいですか？\')">' . ky_csrf() . '<button class="btn gray sm" name="del" value="1">' . h($del) . '</button></form>' : '') . '</div>';
    ky_foot();
}
/* ----- 写真・書類 ----- */
function ky_files(string $owner, int $id, bool $pub = false): array { return ky_all('SELECT * FROM files WHERE owner = ? AND owner_id = ?' . ($pub ? ' AND pub = 1' : '') . ' ORDER BY id', array($owner, $id)); }
/** 写真を読み直して書き出す。スマホの写真に入っている撮影の場所（GPS）などの情報は、ここで落ちる。長い辺は 1600px まで。戻り値はエラーの言葉。 */
function ky_photo_write(string $src, string $mime, string $dst): string
{
    $s = @getimagesize($src); if (!$s || $s[0] < 1 || $s[1] < 1) return '写真を読めませんでした。';
    if ($s[0] * $s[1] > 50000000) return '写真の画素数が大きすぎます（5,000万画素まで）。';
    @ini_set('memory_limit', '512M'); $im = $mime === 'image/png' ? @imagecreatefrompng($src) : @imagecreatefromjpeg($src); if (!$im) return '写真を読めませんでした。';
    $o = 1; if ($mime === 'image/jpeg' && function_exists('exif_read_data')) $o = (int)((@exif_read_data($src) ?: array())['Orientation'] ?? 1);
    $k = min(1, 1600 / max($s[0], $s[1])); $w = max(1, (int)round($s[0] * $k)); $h = max(1, (int)round($s[1] * $k));
    $n = imagecreatetruecolor($w, $h); imagefill($n, 0, 0, imagecolorallocate($n, 255, 255, 255)); imagecopyresampled($n, $im, 0, 0, 0, 0, $w, $h, $s[0], $s[1]); imagedestroy($im);
    $deg = array(3 => 180, 6 => -90, 8 => 90)[$o] ?? 0; if ($deg) { $r = imagerotate($n, $deg, 0); if ($r) $n = $r; }
    return imagejpeg($n, $dst, 82) ? '' : '写真を置けませんでした。';
}
/** アップロードされたファイルを置く。写真は JPEG に書き直す。PDF は図面と、診断の報告書などの書類だけ。戻り値はエラーの言葉（'' なら置けた・送られていない）。 */
function ky_save_file(string $owner, int $id, array $f, string $caption = '', int $pub = 0): string
{
    if (($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return '';
    if ($f['error'] !== UPLOAD_ERR_OK) return 'ファイルを受け取れませんでした（大きすぎる可能性があります）。';
    $max = (KY_DEMO ? 3 : (int)KY_FILE_MAX_MB) * 1024 * 1024; if ($f['size'] > $max) return 'ファイルは ' . ($max / 1048576) . 'MB までです。';
    $w = $pub ? ky_overclaim($caption) : ''; if ($w !== '') return '写真の説明に、約束と受け取られる言葉（' . $w . '）があります。写真は置いていません。';
    $pdf = in_array($owner, array('site', 'test', 'act'), true); $head = (string)file_get_contents($f['tmp_name'], false, null, 0, 8); $dir = ky_dir() . '/files'; if (!is_dir($dir)) mkdir($dir, 0700, true);
    $mime = str_starts_with($head, "\xFF\xD8\xFF") ? 'image/jpeg' : ($head === "\x89PNG\r\n\x1A\n" ? 'image/png' : ($pdf && str_starts_with($head, '%PDF-') ? 'application/pdf' : ''));
    if ($mime === '') return $pdf ? 'ファイルは PDF・JPEG・PNG を選んでください。' : '写真は JPEG か PNG を選んでください。';
    $name = bin2hex(random_bytes(12)) . ($mime === 'application/pdf' ? '.pdf' : '.jpg');
    if ($mime === 'application/pdf') { if (!copy($f['tmp_name'], $dir . '/' . $name)) return 'ファイルを置けませんでした。'; }
    else { $e = ky_photo_write($f['tmp_name'], $mime, $dir . '/' . $name); if ($e !== '') return $e; $mime = 'image/jpeg'; }
    ky_insert('files', array('owner' => $owner, 'owner_id' => $id, 'name' => mb_substr(basename((string)$f['name']), 0, 120), 'path' => $name, 'mime' => $mime, 'size' => (int)filesize($dir . '/' . $name), 'caption' => mb_substr(trim(mb_scrub($caption, 'UTF-8')), 0, 120), 'pub' => $pub));
    return '';
}
/** 複数のファイル（name="photo[]"）をまとめて置く。 */
function ky_save_files(string $owner, int $id, array $files, string $cap, int $pub): string
{
    if (!isset($files['name']) || !is_array($files['name'])) return ''; $errs = array();
    foreach (array_keys($files['name']) as $i) { $e = ky_save_file($owner, $id, array('name' => $files['name'][$i], 'tmp_name' => $files['tmp_name'][$i], 'error' => $files['error'][$i], 'size' => $files['size'][$i]), $cap, $pub); if ($e !== '') $errs[] = $e; }
    return implode(' ', array_unique($errs));
}
function ky_files_block(string $owner, int $id): string
{
    $fs = ky_files($owner, $id, ky_only() !== 0); if (!$fs) return '<p class="mut">まだありません。</p>'; $o = '<div class="photos">';
    foreach ($fs as $f) {
        $u = h(ky_u('file', array('id' => $f['id']))); $n = h($f['caption'] !== '' ? $f['caption'] : ($f['mime'] === 'application/pdf' ? $f['name'] : '写真 ' . $f['id']));
        $o .= '<figure><a ' . ($f['mime'] === 'application/pdf' ? 'class="pdf" ' : '') . 'href="' . $u . '" target="_blank" rel="noopener">' . ($f['mime'] === 'application/pdf' ? 'PDF' : '<img src="' . $u . '" alt="' . $n . '" loading="lazy">') . '</a><figcaption>' . $n . (in_array($owner, array('site', 'tub', 'test', 'act'), true) ? '<br>' . ky_tag((int)$f['pub'] ? 'ok' : 'gray', (int)$f['pub'] ? '施設の人に見せる・報告書に載せる' : '社内だけ') : '') . '</figcaption>';
        if (ky_office()) $o .= '<form method="post" class="bar" action="' . h(ky_u('file_edit', array('id' => $f['id']))) . '">' . ky_csrf() . (in_array($owner, array('site', 'tub', 'test', 'act'), true) ? '<button class="btn gray sm" name="pub" value="' . ((int)$f['pub'] ? 0 : 1) . '">' . ((int)$f['pub'] ? '社内だけにする' : '施設の人に見せる') . '</button>' : '') . '<button class="btn gray sm" name="del" value="1" onclick="return confirm(\'このファイルを消します。元に戻せません。\')">消す</button></form>';
        $o .= '</figure>';
    }
    return $o . '</div>';
}
function ky_delete_files(string $owner, int $id): void { foreach (ky_files($owner, $id) as $f) @unlink(ky_dir() . '/files/' . basename((string)$f['path'])); ky_exec('DELETE FROM files WHERE owner = ? AND owner_id = ?', array($owner, $id)); }
/** 送る前に、スマホの中で写真を小さくする（電波の弱い所でも送れるように）。できない端末では、そのまま送る。 */
function ky_shrink_js(): string
{
    return '<script>document.querySelectorAll("input[type=file][data-shrink]").forEach(function(el){el.addEventListener("change",async function(){if(el.dataset.busy||!window.createImageBitmap||!window.DataTransfer)return;var f=el.closest("form"),bs=f.querySelectorAll("button"),n=el.parentNode.querySelector(".shr");el.dataset.busy=1;bs.forEach(function(b){b.disabled=true});n.textContent="写真を準備しています…";try{var dt=new DataTransfer();for(var x of el.files){if(!/^image\/(jpeg|png)$/.test(x.type)){dt.items.add(x);continue}try{var b=await createImageBitmap(x,{imageOrientation:"from-image"}),k=Math.min(1,1600/Math.max(b.width,b.height)),c=document.createElement("canvas");c.width=Math.round(b.width*k);c.height=Math.round(b.height*k);var g=c.getContext("2d");g.fillStyle="#fff";g.fillRect(0,0,c.width,c.height);g.drawImage(b,0,0,c.width,c.height);var y=await new Promise(function(r){c.toBlob(r,"image/jpeg",0.82)});dt.items.add(y?new File([y],x.name.replace(/\.\w+$/,"")+".jpg",{type:"image/jpeg"}):x)}catch(e){dt.items.add(x)}}el.files=dt.files}catch(e){}n.textContent=el.files.length+" 枚";bs.forEach(function(b){b.disabled=false});delete el.dataset.busy})})</script>';
}
function ky_page_role(): void { if (ky_post()) $_SESSION['ky_demo_role'] = isset(ky_roles()[ky_post_s('role')]) ? ky_post_s('role') : 'office'; ky_go(ky_u()); }
function ky_page_logout(): void { if (ky_post()) { $_SESSION = array(); session_regenerate_id(true); } ky_go(ky_u()); }
/** ログイン。使う人がまだ1人もいないときだけ、設定の合言葉で最初の事務の人を登録する。 */
function ky_page_login(): void
{
    if (KY_DEMO) { ky_go(ky_u()); return; }
    $err = ''; $first = ky_count('SELECT COUNT(*) FROM users') === 0; $login = ky_post_s('login', 40); $name = ky_post_s('name', 60); $pass = is_string($_POST['pass'] ?? null) ? $_POST['pass'] : '';
    if (ky_post() && !isset($_POST['enter'])) { http_response_code(401); $err = '入り直しが必要です。送った内容は保存されていません（使う人の停止・合言葉の変更・時間切れのときに出ます）。'; }
    elseif (ky_post()) {
        if (!ky_gate('login_fail.json', $first ? '' : $login)) { http_response_code(429); $err = '間違いが続いたため、しばらく止めています。10分ほどたってから入ってください。'; }
        elseif ($first) {
            if (KY_SETUP_PASS === '') $err = '最初の登録の合言葉（KY_SETUP_PASS）が設定されていません。kyokusou_config.php に書いてください。';
            elseif (!hash_equals((string)KY_SETUP_PASS, is_string($_POST['setup'] ?? null) ? $_POST['setup'] : '')) { $err = '最初の登録の合言葉が違います。'; usleep(400000); }
            elseif (!preg_match('/^[A-Za-z0-9._@-]{2,40}$/', $login) || $name === '') $err = '入るときの名前（半角の英数字 2文字以上）と、表示する名前を入れてください。';
            elseif (($e = ky_pass_check($pass, $login)) !== '') $err = $e;
            else { ky_exec("INSERT INTO users (login, name, role, hash, stamp, created_at, updated_at) SELECT ?, ?, 'office', ?, ?, ?, ? WHERE NOT EXISTS (SELECT 1 FROM users)", array($login, $name, password_hash($pass, PASSWORD_DEFAULT), ky_new_stamp(), ky_now(), ky_now())); $u = ky_one('SELECT * FROM users WHERE login = ?', array($login)); if ($u && password_verify($pass, $u['hash'])) { ky_gate('login_fail.json', '', true); ky_enter($u); ky_flash('最初の人を登録しました。KY_SETUP_PASS は、もう使いません。設定ファイルから消してかまいません。'); ky_go(ky_u()); return; } $err = 'もう登録されています。入り直してください。'; }
        } else {
            $u = ky_one('SELECT * FROM users WHERE login = ? COLLATE NOCASE', array($login)); $ok = password_verify($pass, $u['hash'] ?? '$2y$10$abcdefghijklmnopqrstuuW5p4y0G5C1xqGq9N0S7b0m2QkL5xj6K') && $u;   // 名前が無いときも同じだけ計算する
            if ($ok && (int)$u['active'] === 1) { ky_gate('login_fail.json', $login, true); if (password_needs_rehash($u['hash'], PASSWORD_DEFAULT)) { $u['hash'] = password_hash($pass, PASSWORD_DEFAULT); ky_exec('UPDATE users SET hash = ? WHERE id = ?', array($u['hash'], (int)$u['id'])); } ky_exec('UPDATE users SET last_at = ? WHERE id = ?', array(ky_now(), (int)$u['id'])); ky_enter($u); ky_go(ky_u()); return; }
            $err = '名前か合言葉が違うか、いまは使えない人です。'; usleep(400000);
        }
    }
    ky_head(($first ? '最初の登録' : 'ログイン') . '｜' . KY_NAME); ky_top('login');
    echo '<div class="card" style="max-width:460px;margin:30px auto"><h1>' . ($first ? '最初の人を登録する' : 'ログイン') . '</h1>' . ky_msgs('', $err) . '<form method="post" action="' . h(ky_u('login')) . '">' . ($first ? '<p class="mut">まだ誰も登録されていません。設定ファイルの KY_SETUP_PASS を入れて、事務の人を1人登録します。</p><label class="f" for="setup">最初の登録の合言葉（KY_SETUP_PASS）</label><input type="password" id="setup" name="setup" autocomplete="off"><label class="f" for="name">表示する名前</label><input type="text" id="name" name="name" value="' . h($name) . '">' : '')
       . '<label class="f" for="login">入るときの名前</label><input type="text" id="login" name="login" value="' . h($login) . '" autocomplete="username" autocapitalize="none"><label class="f" for="pass">合言葉' . ($first ? '（' . KY_PASS_MIN . '文字以上）' : '') . '</label><input type="password" id="pass" name="pass" autocomplete="' . ($first ? 'new' : 'current') . '-password"><p style="margin-top:12px"><button class="btn" name="enter" value="1">' . ($first ? '登録して入る' : '入る') . '</button></p></form></div>'; ky_foot();
}

/* ----- 使う人 ----- */
function ky_page_users(): void
{
    ky_begin('使う人', 'x', KY_DEMO ? '' : ky_a('人を足す', 'user_edit', array(), 'btn sm'));
    echo '<div class="card">' . ky_table(array('名前', '入るときの名前', '役割', 'いま', '最後に入った時', ''), array_map(fn($u) => array('<b>' . h($u['name']) . '</b>', h($u['login']), h(ky_roles()[$u['role']] ?? '') . ($u['role'] === 'site' ? '<br><span class="mut">' . h((string)(ky_get('sites', (int)$u['site_id'])['name'] ?? '施設が決まっていない')) . '</span>' : ''), (int)$u['active'] ? ky_tag('ok', '使える') : ky_tag('gray', '停止'), h(substr($u['last_at'], 0, 16)) ?: '—', KY_DEMO ? '' : ky_a('直す・停止する', 'user_edit', array('id' => $u['id']))), ky_all('SELECT * FROM users ORDER BY active DESC, role DESC, id')), 'まだいません。', true)
       . '<p class="mut">停止した人、合言葉や役割を変えた人は、開いたままの画面でも次の操作から入り直しになります。記録には、入った人の名前が残ります。</p><p class="mut">事務は全部の画面。巡回の担当は全部の施設の測定・作業・検査・対応の記録。施設の人は、自分の施設の測定と作業の記録・検査と対応を見ることだけができ、ほかの施設は開けません。</p></div>'; ky_foot();
}
function ky_page_user_edit(int $id): void
{
    $u = $id ? ky_get('users', $id) : array('login' => '', 'name' => '', 'role' => 'field', 'site_id' => 0, 'active' => 1); if (!$u) { ky_404('人が見つかりません'); return; } $err = '';
    if (ky_post()) {
        $n = array('login' => ky_post_s('login', 40), 'name' => ky_post_s('name', 60), 'role' => isset(ky_roles()[ky_post_s('role')]) ? ky_post_s('role') : 'field', 'site_id' => ky_post_s('role') === 'site' ? (int)ky_post_s('site_id') : 0, 'active' => isset($_POST['active']) ? 1 : 0); $pass = is_string($_POST['pass'] ?? null) ? $_POST['pass'] : '';
        if (!preg_match('/^[A-Za-z0-9._@-]{2,40}$/', $n['login'])) $err = '入るときの名前は、半角の英数字と . _ @ - で、2〜40文字にしてください。'; elseif ($n['name'] === '') $err = '表示する名前を入れてください。'; elseif ($n['role'] === 'site' && !ky_get('sites', $n['site_id'])) $err = '施設の人には、見てよい施設を1つ選んでください。';
        elseif (ky_one('SELECT id FROM users WHERE login = ? COLLATE NOCASE AND id <> ?', array($n['login'], $id))) $err = '同じ「入るときの名前」の人がいます。';
        elseif (!$id && $pass === '') $err = '最初の合言葉を入れてください。'; elseif ($pass !== '' && ($e = ky_pass_check($pass, $n['login'])) !== '') $err = $e;
        elseif ($id && $u['role'] === 'office' && (int)$u['active'] && ($n['role'] !== 'office' || !$n['active']) && !ky_other_office($id)) $err = '入れる事務の人が、ほかにいません。先に別の事務の人を足してください。';
        if ($err === '') {
            if ($pass !== '') $n['hash'] = password_hash($pass, PASSWORD_DEFAULT); if (!$id || $pass !== '' || $n['role'] !== $u['role'] || $n['site_id'] !== (int)$u['site_id'] || $n['active'] !== (int)$u['active']) $n['stamp'] = ky_new_stamp();
            if ($id) ky_update('users', $id, $n); else $id = ky_insert('users', $n); if ($id === (int)ky_me()['id'] && isset($n['stamp']) && $n['active']) $_SESSION['ky_in']['fp'] = ky_fp(ky_get('users', $id));
            ky_flash('保存しました。' . (isset($n['stamp']) ? '前の画面が開いたままでも、入り直しになります。' : '')); ky_go(ky_u('users')); return;
        }
        $u = $n + $u;
    }
    ky_begin($id ? '使う人を直す' : '使う人を足す', 'x', '', $err);
    echo '<div class="card"><form method="post">' . ky_csrf() . '<div class="fg"><div class="w2"><label class="f" for="name">表示する名前（記録と報告に出ます）</label><input type="text" id="name" name="name" value="' . h($u['name']) . '"></div><div class="w2"><label class="f" for="login">入るときの名前（半角の英数字）</label><input type="text" id="login" name="login" value="' . h($u['login']) . '" autocomplete="off" autocapitalize="none"></div><div class="w2"><label class="f" for="role">役割</label><select id="role" name="role">';
    foreach (ky_roles() as $k => $l) echo '<option value="' . $k . '"' . ($u['role'] === $k ? ' selected' : '') . '>' . h($l) . '</option>';
    echo '</select></div><div class="w2"><label class="f" for="site_id">施設の人が見てよい施設</label><select id="site_id" name="site_id"><option value="0">（事務・巡回の担当は選ばない）</option>'; foreach (ky_all('SELECT s.id, s.name, c.name cname FROM sites s JOIN clients c ON c.id = s.client_id ORDER BY c.kana, s.name') as $x) echo '<option value="' . $x['id'] . '"' . ((int)$u['site_id'] === (int)$x['id'] ? ' selected' : '') . '>' . h($x['name'] . '（' . $x['cname'] . '）') . '</option>';
    echo '</select></div><div class="w2"><label class="f" for="pass">' . ($id ? '新しい合言葉（変えるときだけ）' : '最初の合言葉') . '</label><input type="password" id="pass" name="pass" autocomplete="new-password"><p class="mut" style="margin:2px 0 0">' . KY_PASS_MIN . '文字以上。本人は、あとから「自分の合言葉」で変えられます</p></div><div class="w1"><label class="c"><input type="checkbox" name="active" value="1"' . ((int)$u['active'] ? ' checked' : '') . '> <span>使える（印を外すと停止。開いたままの画面も止まります）</span></label></div></div><p style="margin-top:14px"><button class="btn">保存する</button></p></form><p class="mut">記録に名前が残るので、人は消せません。辞めた人は停止にします。</p></div>'; ky_foot();
}
function ky_page_password(): void
{
    $err = ''; $u = ky_me(); $g = fn(string $k) => is_string($_POST[$k] ?? null) ? $_POST[$k] : '';
    if (ky_post()) {
        if (!ky_gate('login_fail.json', $u['login'])) { http_response_code(429); $err = '間違いが続いたため、しばらく止めています。10分ほどたってからやり直してください。'; }
        elseif (!password_verify($g('old'), $u['hash'])) { $err = 'いまの合言葉が違います。'; usleep(400000); }
        else { ky_gate('login_fail.json', $u['login'], true); if ($g('new') !== $g('new2')) $err = '新しい合言葉の2つの欄が違います。'; else $err = ky_pass_check($g('new'), $u['login']); if ($err === '') { ky_update('users', (int)$u['id'], array('hash' => password_hash($g('new'), PASSWORD_DEFAULT), 'stamp' => ky_new_stamp())); ky_enter(ky_get('users', (int)$u['id'])); ky_flash('合言葉を変えました。ほかの端末で開いている画面は、入り直しになります。'); ky_go(ky_u()); return; } }
    }
    ky_begin('自分の合言葉を変える', 'x', '', $err); echo '<div class="card" style="max-width:460px"><form method="post">' . ky_csrf(); foreach (array('old' => 'いまの合言葉', 'new' => '新しい合言葉（' . KY_PASS_MIN . '文字以上）', 'new2' => '新しい合言葉（もう一度）') as $k => $l) echo '<label class="f" for="' . $k . '">' . $l . '</label><input type="password" id="' . $k . '" name="' . $k . '" autocomplete="' . ($k === 'old' ? 'current' : 'new') . '-password">'; echo '<p style="margin-top:12px"><button class="btn">変える</button></p></form></div>'; ky_foot();
}
function ky_csv_out(string $name) { header('Content-Type: text/csv; charset=utf-8'); header("Content-Disposition: attachment; filename*=UTF-8''" . rawurlencode($name . '_' . date('Ymd') . '.csv')); $o = fopen('php://output', 'w'); fwrite($o, "\xEF\xBB\xBF"); return $o; }
/** 表計算で式として動く頭の文字（前に空白や改行があっても、全角でも）には ' を付ける。数だけの値はそのまま。 */
function ky_csv_cell($x): string { $x = (string)$x; return preg_match('/^[\s\x{3000}\x00-\x1F]*[=+\-@＝＋－＠|%]/u', $x) && !preg_match('/^-?\d+(\.\d+)?$/D', $x) || preg_match('/^[\t\r\n]/', $x) ? "'" . $x : $x; }
function ky_put($o, array $row): void { fputcsv($o, array_map('ky_csv_cell', $row), ',', '"', ''); }
/* ----- ファイル ----- */
/** ファイルが付いている施設の番号。 */
function ky_owner_site(string $o, int $id): int
{
    if ($o === 'site') return $id; if ($o === 'act') return (int)(ky_get('acts', $id)['site_id'] ?? 0);
    $t = $o === 'tub' ? $id : (int)(ky_get('tests', $id)['tub_id'] ?? 0); return (int)(ky_get('tubs', $t)['site_id'] ?? 0);
}
function ky_page_file(int $id): void
{
    $f = ky_get('files', $id); $path = $f ? ky_dir() . '/files/' . basename((string)$f['path']) : '';
    if (!$f || !is_file($path) || !ky_can_site(ky_owner_site($f['owner'], (int)$f['owner_id'])) || (ky_only() !== 0 && !(int)$f['pub'])) { ky_404('ファイルが見つかりません'); return; }
    header('Content-Type: ' . (in_array($f['mime'], array('image/jpeg', 'application/pdf'), true) ? $f['mime'] : 'application/octet-stream')); header('X-Content-Type-Options: nosniff'); header('X-Robots-Tag: noindex'); header('Cache-Control: private, no-store'); header("Content-Disposition: inline; filename*=UTF-8''" . rawurlencode($f['mime'] === 'application/pdf' ? 'document_' . $id . '.pdf' : 'photo_' . $id . '.jpg')); readfile($path);
}
function ky_owner_url(string $o, int $id): string { return ky_u(array('site' => 'site', 'tub' => 'tub', 'test' => 'test', 'act' => 'act')[$o] ?? '', array('id' => $id)); }
function ky_page_file_edit(int $id): void
{
    $f = ky_get('files', $id); if (!$f || !ky_post()) { ky_404(); return; }
    if (isset($_POST['del'])) { @unlink(ky_dir() . '/files/' . basename((string)$f['path'])); ky_exec('DELETE FROM files WHERE id = ?', array($id)); } else ky_update('files', $id, array('pub' => ($_POST['pub'] ?? '') === '1' ? 1 : 0)); ky_go(ky_owner_url($f['owner'], (int)$f['owner_id']));
}
function ky_page_file_add(int $id): void
{
    $o = ky_get_s('o'); if (!ky_post() || !in_array($o, array('site', 'tub', 'act', 'test'), true) || !ky_get(array('site' => 'sites', 'tub' => 'tubs', 'act' => 'acts', 'test' => 'tests')[$o], $id)) { ky_404(); return; }
    $e = ky_save_files($o, $id, $_FILES['photo'] ?? array(), ky_post_s('cap', 120), isset($_POST['pub']) ? 1 : 0); ky_flash($e !== '' ? $e : 'ファイルを置きました。'); ky_go(ky_owner_url($o, $id));
}
function ky_upload_form(string $o, int $id, string $ph): string { return '<form method="post" enctype="multipart/form-data" action="' . h(ky_u('file_add', array('o' => $o, 'id' => $id))) . '">' . ky_csrf() . '<div><input type="file" name="photo[]" multiple accept="image/jpeg,image/png' . ($o !== 'tub' ? ',application/pdf' : '') . '" data-shrink aria-label="ファイル"><p class="mut shr" style="margin:4px 0"></p></div><div class="bar"><input type="text" name="cap" placeholder="' . h($ph) . '" aria-label="説明" style="max-width:320px"><label class="c" style="margin:0"><input type="checkbox" name="pub" value="1" checked> <span>施設の人に見せる・報告書に載せる</span></label><button class="btn sm">ファイルを足す</button></div></form>' . ky_shrink_js(); }

/* ================= AI（MCP）の窓口 ================= */
// 読むだけ＋下書きだけ。連絡先・住所・社内のメモ・写真・使う人の一覧は、ここから出さない。
function ky_api_mcp(): void
{
    header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store'); header('X-Robots-Tag: noindex');
    $out = function (int $c, array $a): void { http_response_code($c); echo json_encode($a, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE); }; $tok = (string)KY_API_TOKEN;
    if ($tok === '' || KY_DEMO) { $out(404, array('ok' => false, 'error' => 'AI の窓口は閉じています（KY_API_TOKEN が空）')); return; }
    if (!ky_post()) { $out(405, array('ok' => false, 'error' => 'POST で呼んでください')); return; }
    if (!ky_gate('mcp_fail.json')) { $out(429, array('ok' => false, 'error' => '合言葉の間違いが続いたため、しばらく止めています')); return; }
    if (!hash_equals($tok, (string)($_SERVER['HTTP_X_KYOKUSOU_TOKEN'] ?? ''))) { usleep(300000); $out(401, array('ok' => false, 'error' => '合言葉（トークン）が違います')); return; }
    ky_gate('mcp_fail.json', '', true); $in = json_decode((string)file_get_contents('php://input'), true); if (!is_array($in)) { $out(400, array('ok' => false, 'error' => '本文は JSON で送ってください')); return; }
    $res = ky_mcp_cmd(is_string($in['cmd'] ?? null) ? $in['cmd'] : '', is_array($in['args'] ?? null) ? $in['args'] : array());
    if (isset($res['_error'])) { $out($res['_code'], array('ok' => false, 'error' => $res['_error'])); return; } $out(200, array('ok' => true, 'result' => $res));
}
