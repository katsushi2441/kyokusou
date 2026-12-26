<?php
/**
 * Kurage 浴槽水質台帳 — 入力欄の決まり、基準の見かた、期限、対応、月の集計。画面を持たない部分。
 * MIT License / (c) 株式会社エクスブリッジ
 */

/* ================= 入力欄の決まり ================= */
/** k=列 l=見出し t=text|date|select|textarea|check|num o=選ぶ欄 ph=例 w=幅（1=全幅・2=半分・3=3分の1） req=必須 help=説明 g=見出し max=数の上限 dec=小数のけた */
function ky_spec(string $t): array
{
    $no = array('' => '（未確認）'); $open = array('k' => 'open_ok', 'l' => '「安全」「菌はいない」などの約束になる言葉を読み直した', 't' => 'check', 'w' => 1, 'help' => '施設の人に出る欄にそれらしい言葉があると、ここに印を付けるまで保存しません');
    if ($t === 'client') return array(
        array('k' => 'name', 'l' => 'お客様の名前', 'req' => 1, 'ph' => '例：株式会社見本温泉', 'w' => 2), array('k' => 'kana', 'l' => 'ふりがな', 'w' => 2),
        array('k' => 'kind', 'l' => '種類', 't' => 'select', 'o' => $no + ky_client_kinds(), 'w' => 3), array('k' => 'person', 'l' => '窓口の人・役', 'ph' => '例：支配人・施設長', 'w' => 3), array('k' => 'tel', 'l' => '電話番号', 'w' => 3), array('k' => 'email', 'l' => 'メール', 'w' => 2), array('k' => 'address', 'l' => '住所', 'w' => 2),
        array('g' => '契約', 'k' => 'contract', 'l' => '契約の中身（メモ。報告には出ません）', 'ph' => '例：月1回の巡回と報告・検査の手配。配管の洗浄は別の見積もり', 'w' => 1), array('k' => 'contract_from', 'l' => '契約の始まり', 't' => 'date', 'w' => 3), array('k' => 'contract_to', 'l' => '契約の終わり', 't' => 'date', 'w' => 3),
        array('k' => 'note', 'l' => '社内のメモ（施設の人・報告・CSV・AI には出ません）', 't' => 'textarea', 'w' => 1),
    );
    if ($t === 'site') return array(
        array('k' => 'name', 'l' => '施設の名前', 'req' => 1, 'ph' => '例：見本温泉旅館', 'w' => 2), array('k' => 'kind', 'l' => '施設の種類', 't' => 'select', 'o' => $no + ky_site_kinds(), 'w' => 2), array('k' => 'address', 'l' => '住所', 'w' => 2), array('k' => 'permit', 'l' => '営業の許可の番号', 'w' => 3), array('k' => 'state', 'l' => 'いま', 't' => 'select', 'o' => array('use' => '契約中', 'end' => '終わった'), 'w' => 3),
        array('g' => '残留塩素の基準（この施設で使う値）', 'k' => 'basis', 'l' => 'もとにするもの', 't' => 'select', 'o' => array_map(fn($b) => $b[0], ky_bases()), 'w' => 1, 'help' => '条例の値が要領とちがうときは「条例・保健所の指導…」を選び、下の欄に値を入れます'),
        array('k' => 'cl_lo', 'l' => '遊離残留塩素の下限（mg/L）', 't' => 'num', 'max' => 10, 'dec' => 2, 'w' => 3), array('k' => 'cl_hi', 'l' => '遊離残留塩素の上限（mg/L）', 't' => 'num', 'max' => 10, 'dec' => 2, 'w' => 3, 'help' => '条例に上限が無ければ空のまま'), array('k' => 'times', 'l' => '1日に測る回数', 't' => 'select', 'o' => array('' => '（まだ決めていない）') + array_combine(range(1, 12), array_map(fn($n) => $n . ' 回', range(1, 12))), 'w' => 3, 'help' => '要領に数はありません。施設で決めます'),
        array('k' => 'mono_lo', 'l' => 'モノクロラミンの下限（mg/L）', 't' => 'num', 'max' => 20, 'dec' => 2, 'w' => 3, 'help' => '要領は「3mg/L 程度を保つ」。幅は施設で決めます'), array('k' => 'mono_hi', 'l' => 'モノクロラミンの上限（mg/L）', 't' => 'num', 'max' => 20, 'dec' => 2, 'w' => 3), array('k' => 'keep', 'l' => '記録を残す年数', 't' => 'select', 'o' => array('3' => '3年（要領）', '4' => '4年', '5' => '5年', '7' => '7年', '10' => '10年'), 'w' => 3),
        array('g' => '確かめた条例と保健所', 'k' => 'health', 'l' => '担当の保健所', 'ph' => '例：見本市保健所 環境衛生の担当', 'w' => 3), array('k' => 'health_tel', 'l' => '保健所の電話', 'w' => 3), array('k' => 'ord_on', 'l' => '条例の基準を確かめた日', 't' => 'date', 'w' => 3), array('k' => 'ord', 'l' => '条例・要綱の名前', 'ph' => '例：見本市公衆浴場法施行条例', 'w' => 2), array('k' => 'ord_note', 'l' => '検査で菌が出たときの届け出・使用中止の決まり', 'ph' => '例：検出したら直ちに保健所へ届け出る（条例 第◯条）', 'w' => 2),
        array('g' => '連絡', 'k' => 'guide', 'l' => '施設の人への案内（施設の人の画面に出ます）', 't' => 'textarea', 'ph' => '例：測る場所は、注ぎ口から遠い所。開館前・14時・19時に測る', 'w' => 1), array('k' => 'note', 'l' => '社内のメモ（施設の人・報告・CSV・AI には出ません）', 't' => 'textarea', 'w' => 1),
    );
    if ($t === 'tub') return array(
        array('k' => 'name', 'l' => '名前', 'req' => 1, 'ph' => '例：男湯 内湯', 'w' => 2), array('k' => 'kind', 'l' => '種類', 't' => 'select', 'o' => ky_kinds(), 'req' => 1, 'w' => 2), array('k' => 'place', 'l' => '場所の目印', 'w' => 3), array('k' => 'volume', 'l' => '湯の量（m³）', 't' => 'num', 'max' => 100000, 'dec' => 2, 'w' => 3), array('k' => 'water', 'l' => '使う水', 't' => 'select', 'o' => $no + ky_waters(), 'w' => 3),
        array('g' => '浴槽の湯の使いかた（検査の回数と換水の目安が決まります）', 'k' => 'way', 'l' => 'ろ過器と換水', 't' => 'select', 'o' => $no + ky_ways(), 'w' => 2), array('k' => 'disinfect', 'l' => '消毒の方法', 't' => 'select', 'o' => $no + ky_disinfects(), 'w' => 2),
        array('k' => 'has_level', 'l' => '水位計の配管がある', 't' => 'check', 'w' => 3), array('k' => 'has_bubble', 'l' => '気泡発生装置・ジェットなどがある', 't' => 'check', 'w' => 3), array('k' => 'has_over', 'l' => 'あふれた湯を回収して使っている', 't' => 'check', 'w' => 3),
        array('g' => 'この設備だけの基準（空なら施設と同じ）', 'k' => 'cl_lo', 'l' => '残留塩素の下限（mg/L）', 't' => 'num', 'max' => 20, 'dec' => 2, 'w' => 3), array('k' => 'cl_hi', 'l' => '残留塩素の上限（mg/L）', 't' => 'num', 'max' => 20, 'dec' => 2, 'w' => 3),
        array('g' => '水質検査', 'k' => 'test_every', 'l' => '検査の間隔', 't' => 'select', 'o' => array('' => '指針の目安どおり', '1' => '1か月に1回', '2' => '2か月に1回', '3' => '3か月に1回', '4' => '4か月に1回', '6' => '6か月に1回', '12' => '1年に1回', 'off' => 'この設備は検査しない'), 'w' => 3), array('k' => 'test_start', 'l' => '最初の検査の期限', 't' => 'date', 'w' => 3, 'help' => '検査の記録がまだ無いときに使います'), array('k' => 'exempt', 'l' => '温泉水・井戸水のため、濁度・有機物などの基準を適用しない（保健所に確かめた）', 't' => 'check', 'w' => 3),
        array('g' => 'いま', 'k' => 'state', 'l' => '状態', 't' => 'select', 'o' => ky_states(), 'w' => 3), array('k' => 'state_on', 'l' => '止めた・廃止した日', 't' => 'date', 'w' => 3), array('k' => 'guide', 'l' => '施設の人への案内', 'ph' => '例：北側の角で採る', 'w' => 3), array('k' => 'note', 'l' => '社内のメモ（施設の人・報告・CSV・AI には出ません）', 't' => 'textarea', 'w' => 1),
    );
    if ($t === 'test') return array(
        array('k' => 'state', 'l' => 'いま', 't' => 'select', 'o' => array('wait' => '採水した（結果待ち）', 'done' => '結果が出た'), 'w' => 3), array('k' => 'sampled_on', 'l' => '採水した日', 't' => 'date', 'req' => 1, 'w' => 3), array('k' => 'reported_on', 'l' => '結果が出た日', 't' => 'date', 'w' => 3), array('k' => 'lab', 'l' => '検査機関', 'w' => 3), array('k' => 'no', 'l' => '成績書の番号', 'w' => 3), array('k' => 'spot', 'l' => '採水した場所・時刻', 'ph' => '例：注ぎ口から遠い角・19時', 'w' => 3),
        array('g' => '結果（成績書のとおりに写します。検査していない項目は空のまま）', 'k' => 'legi', 'l' => 'レジオネラ属菌', 't' => 'select', 'o' => array('' => '（未入力）') + ky_legis(), 'w' => 3), array('k' => 'legi_n', 'l' => '検出の数（cfu/100mL）', 't' => 'num', 'max' => 999999, 'w' => 3), array('k' => 'coli', 'l' => '大腸菌', 't' => 'select', 'o' => array('' => '（未入力）') + ky_colis(), 'w' => 3),
        array('k' => 'turb', 'l' => '濁度（度）', 't' => 'num', 'max' => 10000, 'dec' => 2, 'w' => 3), array('k' => 'toc', 'l' => '有機物 TOC（mg/L）', 't' => 'num', 'max' => 10000, 'dec' => 2, 'w' => 3), array('k' => 'kmno', 'l' => '過マンガン酸カリウム消費量（mg/L）', 't' => 'num', 'max' => 10000, 'dec' => 2, 'w' => 3), array('k' => 'color', 'l' => '色度（度・原湯など）', 't' => 'num', 'max' => 10000, 'dec' => 2, 'w' => 3), array('k' => 'ph', 'l' => 'pH 値（原湯など）', 't' => 'num', 'max' => 14, 'dec' => 2, 'w' => 3),
        array('k' => 'remark', 'l' => 'ようす・説明（報告に載ります）', 't' => 'textarea', 'w' => 1), array('k' => 'memo', 'l' => '社内のメモ（施設の人・報告・CSV・AI には出ません）', 'w' => 1), $open,
    );
    return array(   // act
        array('k' => 'kind', 'l' => '種類', 't' => 'select', 'o' => array_map(fn($x) => $x[0], ky_act_kinds()), 'req' => 1, 'w' => 3), array('k' => 'found_on', 'l' => '分かった日', 't' => 'date', 'req' => 1, 'w' => 3), array('k' => 'state', 'l' => 'いま', 't' => 'select', 'o' => array('open' => '対応中', 'done' => '終わった'), 'w' => 3),
        array('k' => 'what', 'l' => '何があったか（報告に載ります）', 't' => 'textarea', 'req' => 1, 'w' => 1, 'help' => '患者の名前・年齢などの個人の情報は書かないでください'),
        array('g' => '保健所とのやりとり', 'k' => 'health_on', 'l' => '保健所に連絡した日', 't' => 'date', 'w' => 3), array('k' => 'health_who', 'l' => '話した担当（課の名前など）', 'w' => 3), array('k' => 'release_on', 'l' => '次の作業・再開の指示を受けた日', 't' => 'date', 'w' => 3), array('k' => 'health_say', 'l' => '保健所の指示', 't' => 'textarea', 'w' => 1),
        array('g' => '使用と再検査', 'k' => 'stop_on', 'l' => '浴槽の使用を止めた日', 't' => 'date', 'w' => 3), array('k' => 'reopen_on', 'l' => '使用を始めた日', 't' => 'date', 'w' => 3),
        array('g' => '原因としたこと', 'k' => 'cause', 'l' => '原因（分からなければ「分からない」と書く）', 't' => 'textarea', 'w' => 1), array('k' => 'result', 'l' => 'したこと・これからの管理（報告に載ります）', 't' => 'textarea', 'w' => 1), array('k' => 'done_on', 'l' => '終わった日', 't' => 'date', 'w' => 3), array('k' => 'why', 'l' => '戻ったことを確かめずに終えるときの理由', 'w' => 2),
        array('k' => 'memo', 'l' => '社内のメモ（施設の人・報告・CSV・AI には出ません）', 'w' => 1), $open,
    );
}
/** 施設の人に出る欄に、約束になってしまう言葉があるか。読み直した印（open_ok）があれば通す。 */
function ky_guard(array $texts, bool $ok): string
{
    if ($ok) return '';
    foreach ($texts as $l => $t) { $w = ky_overclaim((string)$t); if ($w !== '') return '「' . $l . '」に、約束と受け取られる言葉（' . $w . '）があります。測った日の値と検査の結果から、いまのお湯が安全とは言い切れません。「検査では、レジオネラ属菌は不検出（10cfu/100mL 未満）でした」のように事実で書くか、読み直した印を付けて、もう一度保存してください。'; }
    return '';
}
/** 「近い」とみる日数（会社で決める値。法令の値ではない）。[初めの値, 下限, 上限, 見出し]。 */
function ky_soon_spec(): array { return array('test' => array(45, 1, 120, '水質検査の期限が「近い」とみる日数'), 'task' => array(7, 1, 60, '月・年の作業の期限が「近い」とみる日数'), 'wait' => array(14, 3, 60, '検査の結果を「待ちすぎ」とみる日数'), 'ord' => array(365, 90, 1095, '条例を確かめ直す目安の日数'), 'contract' => array(60, 1, 180, '契約の終わりが「近い」とみる日数')); }
function ky_soon(string $what): int { [$d, $lo, $hi] = ky_soon_spec()[$what]; $v = (int)ky_set('soon_' . $what); return $v >= $lo && $v <= $hi ? $v : $d; }

/* ================= 施設・設備 ================= */
const KY_SITE_SQL = 'SELECT s.*, c.name cname, c.kind ckind FROM sites s JOIN clients c ON c.id = s.client_id';
const KY_TUB_SQL = 'SELECT t.*, s.name sname, s.basis, s.cl_lo scl_lo, s.cl_hi scl_hi, s.mono_lo, s.mono_hi, s.times, s.keep, s.state sstate, s.client_id, c.name cname FROM tubs t JOIN sites s ON s.id = t.site_id JOIN clients c ON c.id = s.client_id';
/** 施設の一覧。施設の人には、自分の施設だけ。 */
function ky_sites(string $w = "s.state = 'use'"): array { $o = ky_only(); return ky_all(KY_SITE_SQL . " WHERE ($w)" . ($o ? ' AND s.id = ' . $o : '') . ' ORDER BY c.kana, c.name, s.name'); }
function ky_site(int $id): ?array { return $id && ky_can_site($id) ? ky_one(KY_SITE_SQL . ' WHERE s.id = ?', array($id)) : null; }
/** $live は、契約中の施設の、廃止していない設備。止めている設備も入る（止めているかは ky_stop で見る）。 */
function ky_tubs(int $site = 0, bool $live = false): array { $o = ky_only(); return ky_all(KY_TUB_SQL . ' WHERE 1=1' . ($site ? ' AND t.site_id = ' . $site : '') . ($o ? ' AND t.site_id = ' . $o : '') . ($live ? " AND t.state <> 'end' AND s.state = 'use'" : '') . ' ORDER BY c.kana, s.name, t.site_id, t.sort, t.id'); }
function ky_tub(int $id): ?array { $t = $id ? ky_one(KY_TUB_SQL . ' WHERE t.id = ?', array($id)) : null; return $t && ky_can_site((int)$t['site_id']) ? $t : null; }
function ky_json(string $s): array { $a = json_decode($s, true); return is_array($a) ? $a : array(); }

/* ================= 使用を止めている設備 ================= */
/** 止めた期間。[始まり, 終わり('' は続いている), もと(tub=設備の状態 act=対応の記録), 対応の id]。設備の状態と、対応に入れた「使用を止めた日・始めた日」の両方を見る。 */
function ky_stops(array $t): array
{
    $id = (int)$t['id']; $o = array(); foreach (ky_all("SELECT id, stop_on, reopen_on, state, done_on FROM acts WHERE tub_id = ? AND stop_on <> ''", array($id)) as $a) $o[] = array($a['stop_on'], $a['reopen_on'] !== '' ? $a['reopen_on'] : ($a['state'] === 'done' ? $a['done_on'] : ''), 'act', (int)$a['id']);
    foreach (ky_all('SELECT from_on, to_on FROM stops WHERE tub_id = ?', array($id)) as $s) $o[] = array($s['from_on'], $s['to_on'], 'tub', 0); if ($t['state'] === 'stop') $o[] = array($t['state_on'], '', 'tub', 0); sort($o); return $o;
}
/** その日に止めているか。止めた日は止めている側、始めた日は使っている側。止めているなら、いちばん前の期間を返す。期限・測定・集計・報告書・CSV・AI の窓口は、すべてこの関数で見る。 */
function ky_stop(array $t, string $d = '', ?array $ps = null): ?array { $d = $d ?: ky_today(); if ($t['state'] === 'end') return null; foreach ($ps ?? ky_stops($t) as $p) if ($p[0] <= $d && ($p[1] === '' || $d < $p[1])) return $p; return null; }
function ky_stop_text(array $p): string { return '止めている（' . ($p[0] !== '' ? $p[0] . ' から' : '止めた日が未確認') . '）'; }
/** いまの状態。[色, 言葉]。 */
function ky_state_now(array $t): array { return ($p = ky_stop($t)) ? array('gray', ky_stop_text($p)) : array($t['state'] === 'use' ? 'ok' : 'gray', ky_states()[$t['state']] . ($t['state_on'] !== '' ? ' ' . $t['state_on'] : '')); }
/** 使用を始めたあと、止めていた間のことをまだ確かめていない期間。確かめたら null。 */
function ky_back(array $t): ?array
{
    if ($t['state'] !== 'use' || ky_stop($t)) return null; $z = null; foreach (ky_stops($t) as $p) if ($p[1] !== '' && $p[1] <= ky_today() && ($z === null || $p[1] >= $z[1])) $z = $p;
    return $z === null || ky_one('SELECT id FROM backs WHERE tub_id = ? AND from_on = ? AND to_on = ?', array((int)$t['id'], $z[0], $z[1])) ? null : $z;
}
/** いま期限を過ぎているもの（止めている設備では、使っているとみて数える）。[見出し, 期限, 止めている間に来た期限か]。 */
function ky_stop_over(array $t, array $p): array
{
    $o = array(); $add = function (string $l, array $d) use (&$o, $p) { if ($d['st'] === 'over') $o[] = array($l, $d['date'], $d['date'] >= $p[0]); }; $add('水質検査', ky_test_due($t, true)); foreach (ky_plans($t) as $k => $e) $add(ky_tasks()[$k]['t'], ky_task_due($t, $k, $e, true)); return $o;
}
/** 再開の前に確かめること。[すること, もと, 記録('' はまだ無い)]。止めた日から始めた日までの記録を探す。換水だけの記録は、しかたに消毒と書いてあるときだけ、消毒の記録とみる。 */
function ky_reopen(array $t, array $p): array
{
    if (ky_hold((int)$t['site_id'])) return array(array('「患者・疑いの発生」の対応中：保健所の指示を受けるまで、換水・清掃・消毒をしない', '公衆浴場の要領 IV 4・旅館業の要領 III 21(4)', ''));   // 消毒を先に出さない
    $o = array(); $id = (int)$t['id']; $end = $p[1] !== '' ? $p[1] : ky_today(); $job = function (array $ks) use ($id, $p, $end): string { if (!$ks) return ''; $r = ky_one('SELECT task, done_on FROM jobs WHERE tub_id = ? AND done_on >= ? AND done_on <= ? AND task IN (' . implode(',', array_fill(0, count($ks), '?')) . ") AND (task <> 'kansui' OR how LIKE '%消毒%' OR how LIKE '%塩素%') ORDER BY done_on DESC, id DESC LIMIT 1", array_merge(array($id, $p[0], $end), $ks)); return $r ? $r['done_on'] . '　' . ky_tasks()[$r['task']]['t'] : ''; };
    foreach (ky_all("SELECT * FROM acts WHERE tub_id = ? AND kind IN ('legi', 'patient') AND (state = 'open' OR (stop_on <> '' AND stop_on >= ?)) ORDER BY id", array($id, $p[0])) as $a) $o[] = array('「' . ky_act_kinds()[$a['kind']][0] . '」の対応：保健所の指示を先にする', '要領・手引き。自治体の決まり', $a['release_on'] !== '' ? $a['release_on'] . '　指示を受けた' : '');
    foreach (ky_reopen_rows() as $k => $x) { if (!$x['on']($t)) continue; if ($k === 'legi') { $r = ky_one("SELECT * FROM tests WHERE tub_id = ? AND status = '' AND state = 'done' AND legi <> '' AND sampled_on >= ? AND sampled_on <= ? ORDER BY sampled_on DESC, id DESC LIMIT 1", array($id, $p[0], $end)); $e = $r && $r['legi'] === 'nd' ? $r['sampled_on'] . '　採水・不検出' : ''; } else $e = $job($k === 'bio' ? array('haikan') : array_keys(array_filter(ky_tasks(), fn($z) => $z['dis'] && $z['on']($t)))); $o[] = array($x['t'], $x['b'], $e); } return $o;
}

/* ================= 測定（残留塩素・温度） ================= */
/** この設備で見る範囲。[下限, 上限, もと, 何を測るか(cl|temp|'')]。 */
function ky_range(array $t, bool $peak = false): array
{
    if ($t['kind'] === 'tank') return $peak ? array('55', '', '貯湯槽の温度・最大使用時 55℃以上（公衆浴場の要領 III 第1 7(1)）', 'temp') : array('60', '', '貯湯槽の温度 60℃以上（公衆浴場の要領 III 第1 7(1)）', 'temp');
    if ($t['kind'] !== 'tub' || in_array($t['disinfect'], array('other', 'none'), true)) return array('', '', '', '');
    if ($t['cl_lo'] !== '' || $t['cl_hi'] !== '') return array($t['cl_lo'], $t['cl_hi'], 'この設備で決めた値', 'cl');
    if ($t['disinfect'] === 'mono') return array($t['mono_lo'], $t['mono_hi'], $t['mono_lo'] === '' ? '要領は 3mg/L 程度。幅が未設定' : 'モノクロラミン（施設で決めた値。要領は 3mg/L 程度）', 'cl');
    $b = ky_bases()[$t['basis'] ?: 'yoryo'] ?? ky_bases()['yoryo']; return ($t['basis'] === 'own') ? array($t['scl_lo'], $t['scl_hi'], $b[3], 'cl') : array($b[1], $b[2], $b[3], 'cl');
}
function ky_range_text(array $r): string { $u = $r[3] === 'temp' ? '℃' : 'mg/L'; if ($r[3] === '') return '残留塩素で見ない設備'; if ($r[0] === '' && $r[1] === '') return '範囲が未設定'; return ($r[0] !== '' && $r[1] !== '' ? $r[0] . '〜' . $r[1] . $u : ($r[0] !== '' ? $r[0] . $u . ' 以上' : $r[1] . $u . ' 以下')); }
/** 1回の測定の見かた。low|high|ok|norange|why（測らなかった）|off（休業日）|none（値だけ）。保存したときの範囲で見る。 */
function ky_meas_st(array $m, string $what): string
{
    if ((int)$m['off']) return 'off'; $v = $what === 'temp' ? $m['temp'] : $m['cl']; if ($v === '') return $m['why'] !== '' ? 'why' : 'none'; if ($what === '') return 'none';
    if ($m['lo'] === '' && $m['hi'] === '') return 'norange'; if ($m['lo'] !== '' && (float)$v < (float)$m['lo']) return 'low'; return $m['hi'] !== '' && (float)$v > (float)$m['hi'] ? 'high' : 'ok';
}
function ky_meas_label(string $st): array { return array('low' => array('ng', '下回った'), 'high' => array('near', '上回った'), 'ok' => array('ok', '範囲のなか'), 'norange' => array('unknown', '範囲が未設定'), 'why' => array('unknown', '測らなかった'), 'off' => array('gray', '休み'), 'none' => array('gray', '値のみ'))[$st]; }
/** 残留塩素を毎日測る設備か。消毒の方法が未確認の浴槽も、測る側に入れる。 */
function ky_needs_cl(array $t): bool { return $t['kind'] === 'tub' && !in_array($t['disinfect'], array('other', 'none'), true); }
/** その日の測定のようす。st=ok|short|none|off|why|stop|na。 */
function ky_day(array $t, string $d): array
{
    $ms = ky_all('SELECT * FROM meas WHERE tub_id = ? AND done_on = ? ORDER BY done_at, id', array((int)$t['id'], $d)); $w = ky_range($t)[3]; $n = 0; $bad = 0; $off = false; $why = false;
    foreach ($ms as $m) { $s = ky_meas_st($m, $w); if ($s === 'off') $off = true; elseif ($s === 'why') $why = true; elseif ($m[$w === 'temp' ? 'temp' : 'cl'] !== '') $n++; if ($s === 'low' || $s === 'high') $bad++; }
    $need = (int)$t['times']; $st = !ky_needs_cl($t) ? 'na' : (ky_stop($t, $d) ? ($n ? 'ok' : 'stop') : ($n && ($n >= $need) ? 'ok' : ($n ? 'short' : ($off ? 'off' : ($why ? 'why' : 'none')))));
    return array('st' => $st, 'n' => $n, 'need' => $need, 'bad' => $bad, 'rows' => $ms, 'text' => array('ok' => $n . ' 回測った', 'short' => $n . ' / ' . $need . ' 回', 'none' => 'まだ測っていない', 'off' => '休み', 'why' => '測らなかった（理由あり）', 'stop' => '止めている', 'na' => '残留塩素の測定なし')[$st]);
}
/** 測定を入れる・直すときの確かめ。範囲から外れていたら、したことを書いてもらう。 */
function ky_check_meas(array $v, array $t): string
{
    $n = '「' . $t['name'] . '」：'; if ($v['done_on'] > ky_today()) return $n . '測った日が、今日より後になっています。'; if ($t['state'] === 'end' && $t['state_on'] !== '' && $v['done_on'] > $t['state_on']) return $n . '廃止した日より後の記録です。';
    if ((int)$v['off']) return ''; $w = ky_range($t)[3];
    if ($v['cl'] === '' && $v['temp'] === '' && $v['ph'] === '') return $v['why'] !== '' ? '' : $n . '値か、測らなかった理由を入れてください。'; if ($v['done_at'] === '') return $n . '測った時刻を入れてください。';
    if ($w === 'cl' && $v['cl'] === '' && $v['why'] === '') return $n . '残留塩素の値か、測らなかった理由を入れてください。';
    $s = ky_meas_st($v, $w); if (in_array($s, array('low', 'high'), true) && trim($v['act']) === '') return $n . ($w === 'temp' ? '温度 ' . $v['temp'] . '℃' : '残留塩素 ' . $v['cl'] . 'mg/L') . ' は、範囲（' . ky_range_text(array($v['lo'], $v['hi'], '', $w)) . '）から外れています。「したこと」を書いてください（まだなら「担当に連絡した」など、いましたことを書きます）。';
    return ky_guard(array('したこと' => $v['act'], 'ひとこと' => $v['note']), false);
}
/** 範囲から外れた測定から、対応の行を作る。同じ設備・同じ種類の対応中の行があれば、新しく作らない。 */
function ky_sync_meas(int $mid): void
{
    $m = ky_get('meas', $mid); $t = ky_one(KY_TUB_SQL . ' WHERE t.id = ?', array((int)$m['tub_id'])); $w = ky_range($t)[3]; $s = ky_meas_st($m, $w); $k = $s === 'low' ? ($w === 'temp' ? 'temp' : 'low') : ($s === 'high' ? 'high' : '');
    $mine = ky_one("SELECT * FROM acts WHERE meas_id = ? AND kind IN ('low', 'high', 'temp')", array($mid)); $what = $m['done_on'] . ' ' . $m['done_at'] . '　' . ($w === 'temp' ? '温度 ' . $m['temp'] . '℃' : '残留塩素 ' . $m['cl'] . 'mg/L') . '（範囲 ' . ky_range_text(array($m['lo'], $m['hi'], '', $w)) . '）。したこと：' . $m['act'];
    if ($mine && $mine['kind'] !== $k) { if (ky_act_touched($mine)) return; ky_exec('DELETE FROM acts WHERE id = ?', array((int)$mine['id'])); $mine = null; } if ($k === '') return;
    if ($mine) { if (!ky_act_touched($mine)) ky_update('acts', (int)$mine['id'], array('what' => $what, 'found_on' => $m['done_on'])); return; }
    if (ky_one("SELECT id FROM acts WHERE tub_id = ? AND kind = ? AND state = 'open'", array((int)$t['id'], $k))) return;
    ky_insert('acts', array('site_id' => (int)$t['site_id'], 'tub_id' => (int)$t['id'], 'meas_id' => $mid, 'kind' => $k, 'state' => 'open', 'found_on' => $m['done_on'], 'what' => $what));
}

/* ================= 作業の期限 ================= */
/** この設備の作業。[作業 => 間隔の値('' は施設で未設定, 'off' はしない)]。plans に入れた値を先に使う。 */
function ky_plans(array $t): array { $p = ky_json((string)$t['plans']); $o = array(); foreach (ky_tasks() as $k => $x) if ($x['on']($t)) $o[$k] = isset($p[$k]) && ($p[$k] === 'off' || isset(ky_every()[$p[$k]])) ? $p[$k] : ky_task_default($t, $k); return $o; }
function ky_is_off(int $tid, string $d): bool { return ky_one('SELECT id FROM meas WHERE tub_id = ? AND off = 1 AND done_on = ?', array($tid, $d)) !== null; }
/** 作業の期限。st=over|near|ok|unknown|stop|na。休業日の分は、日の間隔の期限を先へ送る。$as_use は、止めていないとみて数える。 */
function ky_task_due(array $t, string $task, string $e, bool $as_use = false): array
{
    $last = (string)(ky_one('SELECT MAX(done_on) d FROM jobs WHERE tub_id = ? AND task = ?', array((int)$t['id'], $task))['d'] ?? ''); if ($e === 'off') return array('st' => 'na', 'date' => '', 'last' => $last, 'why' => 'この設備ではしない');
    if ($t['state'] === 'end' || ($t['sstate'] ?? 'use') !== 'use') return array('st' => 'na', 'date' => '', 'last' => $last, 'why' => $t['state'] === 'end' ? ky_states()['end'] : '契約が終わった施設'); if (!$as_use && ($p = ky_stop($t))) return array('st' => 'stop', 'date' => '', 'last' => $last, 'why' => ky_stop_text($p));
    if ($e === '') return array('st' => 'unknown', 'date' => '', 'last' => $last, 'why' => '間隔が未設定（要領に数が無い）'); $x = ky_every()[$e]; if ($last === '') return array('st' => 'unknown', 'date' => '', 'last' => '', 'why' => $x[0] . '・記録がまだ無い');
    $d = $x[1] === 'd' ? ky_add_days($last, $x[2]) : ky_add_months($last, $x[2]); $now = ky_today(); if ($x[1] === 'd') for ($i = 0; $i < 400 && $d < $now && ky_is_off((int)$t['id'], $d); $i++) $d = ky_add_days($d, 1);
    $n = ky_days($now, $d); return array('st' => $n < 0 ? 'over' : ($n === 0 || ($x[1] === 'm' && $n <= ky_soon('task')) || ($x[1] === 'd' && $x[2] > 3 && $n <= 1) ? 'near' : 'ok'), 'date' => $d, 'last' => $last, 'why' => $x[0] . '・前は ' . $last);
}
/** きょうの画面に出す作業（毎日〜3日ごとと、期限が来たもの）。 */
function ky_today_tasks(array $t, string $day): array
{
    $o = array(); foreach (ky_plans($t) as $k => $e) { if ($e === 'off' || $e === '') continue; $did = ky_one('SELECT * FROM jobs WHERE tub_id = ? AND task = ? AND done_on = ? ORDER BY id DESC LIMIT 1', array((int)$t['id'], $k, $day)); $d = ky_task_due($t, $k, $e); if ($did || $d['date'] === '' || $d['date'] <= $day || in_array($e, array('d1', 'd2', 'd3'), true)) $o[$k] = array('did' => $did, 'due' => $d, 'every' => $e); }
    return $o;
}

/* ================= 水質検査 ================= */
function ky_test_every(array $t): array { if ($t['test_every'] === 'off') return array(-1, 'この設備は検査しない'); return $t['test_every'] !== '' ? array((int)$t['test_every'], ((int)$t['test_every'] === 12 ? '1年' : $t['test_every'] . 'か月') . 'に1回（施設で決めた間隔）') : ky_test_default($t); }
/** 次の検査の期限。採水した日から数える。レジオネラ属菌の入っていない検査（濁度だけなど）では進めない。 */
function ky_test_due(array $t, bool $as_use = false): array
{
    [$m, $l] = ky_test_every($t); $r = ky_one("SELECT * FROM tests WHERE tub_id = ? AND status = '' AND (state = 'wait' OR legi <> '') ORDER BY sampled_on DESC, id DESC LIMIT 1", array((int)$t['id'])); $last = (string)($r['sampled_on'] ?? '');
    if ($t['state'] === 'end' || ($t['sstate'] ?? 'use') !== 'use') return array('st' => 'na', 'date' => '', 'last' => $last, 'why' => $t['state'] === 'end' ? ky_states()['end'] : '契約が終わった施設'); if ($m < 0) return array('st' => 'na', 'date' => '', 'last' => $last, 'why' => $l); if (!$as_use && ($p = ky_stop($t))) return array('st' => 'stop', 'date' => '', 'last' => $last, 'why' => ky_stop_text($p)); if ($m === 0) return array('st' => 'unknown', 'date' => '', 'last' => $last, 'why' => $l);
    $d = $last !== '' ? ky_add_months($last, $m) : (string)$t['test_start']; if ($d === '') return array('st' => 'unknown', 'date' => '', 'last' => '', 'why' => $l . '・検査の記録がまだ無い');
    $n = ky_days(ky_today(), $d); return array('st' => $n < 0 ? 'over' : ($n <= ky_soon('test') ? 'near' : 'ok'), 'date' => $d, 'last' => $last, 'why' => $l . '・' . ($last !== '' ? '前の採水 ' . $last . ($r['state'] === 'wait' ? '（結果待ち）' : '') : '最初の検査'));
}
/** 検査の結果を項目ごとに見る。st=ok|ng|unknown（空）|na（適用しない）。 */
function ky_test_eval(array $v, array $t): array
{
    $o = array('items' => array(), 'ng' => array(), 'blank' => array(), 'legi' => false, 'n' => 0); $k2 = $t['kind'] === 'tub' ? 'tub' : 'genyu'; $has = array('toc' => $v['toc'] !== '', 'kmno' => $v['kmno'] !== '');
    foreach (ky_items($k2) as $k => $x) {
        $z = (string)$v[$k]; $st = 'unknown'; $s = '';
        if ($z !== '') { $o['n']++; if ($x['type'] === 'legi') { $st = $z === 'nd' ? 'ok' : 'ng'; $s = ky_legis()[$z] . ($z === 'det' ? '（' . ($v['legi_n'] !== '' ? $v['legi_n'] . 'cfu/100mL' : '数は未入力') . '）' : ''); if ($z === 'det') $o['legi'] = true; } elseif ($x['type'] === 'coli') { $st = $z === 'nd' || ($z === 'le1' && $k2 === 'tub') ? 'ok' : 'ng'; $s = ky_colis()[$z]; } else { $f = (float)$z; $st = (isset($x['max']) && $f > $x['max']) || (isset($x['min']) && $f < $x['min']) ? 'ng' : 'ok'; $s = $z; } }
        elseif (($k === 'toc' && $has['kmno']) || ($k === 'kmno' && $has['toc'])) { $st = 'na'; $s = 'もう片方で見る'; }
        if ($x['ex'] && (int)$t['exempt'] && $st !== 'unknown' && !($st === 'na')) { $st = 'na'; $s .= '（基準は適用しない）'; } elseif ($x['ex'] && (int)$t['exempt'] && $st === 'unknown') { $st = 'na'; $s = '適用しない'; }
        if ($st === 'ng') $o['ng'][$k] = $x['t'] . '：' . $s; elseif ($st === 'unknown') $o['blank'][] = $x['t']; $o['items'][$k] = array('t' => $x['t'], 's' => $x['s'], 'v' => $s, 'st' => $st);
    }
    $o['text'] = $v['state'] === 'wait' ? '結果待ち' : ($o['ng'] ? '基準から外れた：' . implode('、', $o['ng']) : '見た項目は基準のなか' . ($o['blank'] ? '（未入力 ' . count($o['blank']) . '）' : '')); $o['st'] = $v['state'] === 'wait' ? 'near' : ($o['ng'] ? 'ng' : ($o['blank'] ? 'unknown' : 'ok')); return $o;
}
function ky_check_test(array $v, array $t): string
{
    if (!in_array($t['kind'], array('tub', 'genyu', 'agari'), true)) return '水質検査は、浴槽・原湯・上がり用湯の設備に入れてください。'; if ($v['sampled_on'] > ky_today()) return '採水した日が、今日より後になっています。';
    $r = array_filter(array('legi', 'coli', 'turb', 'toc', 'kmno', 'color', 'ph'), fn($k) => $v[$k] !== '');
    if ($v['state'] === 'wait') return $r ? '結果が入っています。「いま」を「結果が出た」にしてください。' : ky_guard(array('ようす・説明' => $v['remark']), (bool)(int)$v['open_ok']); if (!$r) return '結果の項目が1つも入っていません。';
    if ($v['reported_on'] === '') return '結果が出た日を入れてください。'; if ($v['reported_on'] < $v['sampled_on'] || $v['reported_on'] > ky_today()) return '結果が出た日は、採水した日から今日までの日付で入れてください。';
    if ($v['legi_n'] !== '' && $v['legi'] !== 'det') return '検出の数が入っています。「レジオネラ属菌」を「検出」にしてください。'; if ($v['legi'] === 'det' && $v['legi_n'] !== '' && (float)$v['legi_n'] < 10) return 'レジオネラ属菌は、10cfu/100mL 未満のときは「不検出」です。成績書の数を確かめてください。';
    if ($t['kind'] === 'tub' && ($v['color'] !== '' || $v['ph'] !== '')) return '浴槽水の指針に、色度と pH の基準はありません。原湯・上がり用湯の設備に入れるか、「ようす・説明」に書いてください。';
    return ky_guard(array('ようす・説明' => $v['remark']), (bool)(int)$v['open_ok']);
}
/** 検査の結果から、対応の行を作る。戻り値は画面に出す言葉。 */
function ky_sync_test(int $id): string
{
    $v = ky_get('tests', $id); if (!$v || $v['status'] !== '') return ''; $t = ky_one(KY_TUB_SQL . ' WHERE t.id = ?', array((int)$v['tub_id'])); $r = ky_test_eval($v, $t); $k = $v['state'] === 'wait' || !$r['ng'] ? '' : ($r['legi'] ? 'legi' : 'test'); $mine = ky_one("SELECT * FROM acts WHERE test_id = ? AND kind IN ('legi', 'test')", array($id));
    if ($mine && $mine['kind'] !== $k) { if (ky_act_touched($mine)) return '前の結果で作った対応は、記録が入っているので残しています。'; ky_exec('DELETE FROM acts WHERE id = ?', array((int)$mine['id'])); $mine = null; } if ($k === '') return '';
    $what = $v['sampled_on'] . ' 採水の検査で、' . implode('、', $r['ng']); if ($mine) { if (!ky_act_touched($mine)) ky_update('acts', (int)$mine['id'], array('what' => $what)); return ''; }
    if ($o = ky_one("SELECT id FROM acts WHERE tub_id = ? AND kind = ? AND state = 'open'", array((int)$t['id'], $k))) return '同じ種類の対応がまだ終わっていないので、新しく作っていません。前の対応に、この結果を書き足してください。';
    ky_insert('acts', array('site_id' => (int)$t['site_id'], 'tub_id' => (int)$t['id'], 'test_id' => $id, 'kind' => $k, 'state' => 'open', 'found_on' => $v['reported_on'] ?: $v['sampled_on'], 'what' => $what)); return $k === 'legi' ? '「対応」に「レジオネラ属菌の検出」を足しました。保健所に連絡し、指示を受けてください。' : '「対応」に「水質検査が基準から外れた」を足しました。';
}

/* ================= 対応 ================= */
function ky_act_touched(array $a): bool { if ($a['state'] !== 'open' || ky_json((string)$a['steps'])) return true; foreach (array('health_on', 'health_who', 'release_on', 'health_say', 'stop_on', 'reopen_on', 'cause', 'result', 'memo', 'why') as $k) if ((string)$a[$k] !== '') return true; return false; }
function ky_acts(int $site = 0, bool $open = true, int $tub = 0): array
{
    $o = ky_only(); return ky_all('SELECT a.*, s.name sname, c.name cname, t.name tname FROM acts a JOIN sites s ON s.id = a.site_id JOIN clients c ON c.id = s.client_id LEFT JOIN tubs t ON t.id = a.tub_id WHERE 1=1' . ($site ? ' AND a.site_id = ' . $site : '') . ($o ? ' AND a.site_id = ' . $o : '') . ($tub ? ' AND a.tub_id = ' . $tub : '') . ($open ? " AND a.state = 'open'" : '') . " ORDER BY CASE a.state WHEN 'open' THEN 0 ELSE 1 END, CASE a.kind WHEN 'patient' THEN 0 WHEN 'legi' THEN 1 WHEN 'test' THEN 2 ELSE 3 END, a.found_on DESC, a.id DESC");
}
/** 患者・疑いの対応中で、保健所の次の指示をまだ受けていない施設か（この間は、消毒・清掃・換水をしない）。 */
function ky_hold(int $site): ?array { return ky_one("SELECT * FROM acts WHERE site_id = ? AND kind = 'patient' AND state = 'open' AND release_on = '' ORDER BY id DESC LIMIT 1", array($site)); }
/** 対応のあとで、範囲のなかに戻った測定・不検出の再検査があるか。 */
function ky_act_back(array $a): string
{
    $tid = (int)$a['tub_id']; if (!$tid) return '';
    if (in_array($a['kind'], array('low', 'high', 'temp'), true)) { $m = (int)$a['meas_id'] ? ky_get('meas', (int)$a['meas_id']) : null; $w = $a['kind'] === 'temp' ? 'temp' : 'cl'; foreach (ky_all('SELECT * FROM meas WHERE tub_id = ? AND (done_on > ? OR (done_on = ? AND done_at > ?)) ORDER BY done_on, done_at', array($tid, $a['found_on'], $a['found_on'], $m['done_at'] ?? '')) as $x) if (ky_meas_st($x, $w) === 'ok') return $x['done_on'] . ' ' . $x['done_at'] . ' に ' . $x[$w] . ($w === 'temp' ? '℃' : 'mg/L'); return ''; }
    if (!in_array($a['kind'], array('legi', 'test'), true)) return ''; $t = ky_one(KY_TUB_SQL . ' WHERE t.id = ?', array($tid)); $src = (int)$a['test_id'] ? ky_get('tests', (int)$a['test_id']) : null; $from = $src['sampled_on'] ?? $a['found_on'];
    foreach (ky_all("SELECT * FROM tests WHERE tub_id = ? AND status = '' AND state = 'done' AND sampled_on > ? ORDER BY sampled_on DESC, id DESC", array($tid, $from)) as $x) { $r = ky_test_eval($x, $t); if ($a['kind'] === 'legi') { if ($x['legi'] === '') continue; return $x['legi'] === 'nd' ? $x['sampled_on'] . ' 採水の再検査で不検出（10cfu/100mL 未満）' : ''; } $need = $src ? array_keys(ky_test_eval($src, $t)['ng']) : array(); $ok = true; foreach ($need as $k) if (($r['items'][$k]['st'] ?? '') !== 'ok') $ok = false; if ($ok && !$r['ng']) return $x['sampled_on'] . ' 採水の再検査で基準のなか'; }
    return '';
}
function ky_check_act(array $v, array $a): string
{
    foreach (array('found_on' => '分かった日', 'health_on' => '保健所に連絡した日', 'release_on' => '指示を受けた日', 'stop_on' => '使用を止めた日', 'reopen_on' => '使用を始めた日', 'done_on' => '終わった日') as $k => $l) if ($v[$k] !== '' && $v[$k] > ky_today()) return $l . 'が、今日より後になっています。';
    foreach (array('health_on' => '保健所に連絡した日', 'release_on' => '指示を受けた日', 'done_on' => '終わった日') as $k => $l) if ($v[$k] !== '' && $v[$k] < $v['found_on']) return $l . 'が、分かった日より前になっています。';
    if ($v['release_on'] !== '' && ($v['health_on'] === '' || trim($v['health_say']) === '')) return '指示を受けた日を入れるときは、保健所に連絡した日と、指示の中身も入れてください。'; if ($v['reopen_on'] !== '' && $v['stop_on'] !== '' && $v['reopen_on'] < $v['stop_on']) return '使用を始めた日が、止めた日より前になっています。';
    if ($v['kind'] === 'patient' && $v['reopen_on'] !== '' && $v['release_on'] === '') return '患者・疑いの発生では、保健所の指示を受けた日を入れてから、使用を始めた日を入れてください。';
    if ($v['state'] === 'done') {
        if ($v['done_on'] === '' || trim($v['result']) === '' || trim($v['cause']) === '') return '「終わった」にするには、終わった日・原因・したことの3つを入れてください。';
        if (in_array($v['kind'], array('patient', 'legi'), true) && ($v['health_on'] === '' || trim($v['health_say']) === '')) return ky_act_kinds()[$v['kind']][0] . 'の対応を終えるには、保健所に連絡した日と、保健所の指示の両方が要ります。';
        if ($v['stop_on'] !== '' && $v['reopen_on'] === '' && ($u = (int)($a['tub_id'] ?? 0) ? ky_get('tubs', (int)$a['tub_id']) : null) && $u['state'] === 'use') return '使用を止めた日が入っていて、使用を始めた日がまだありません。始めた日を入れるか、まだ止めているなら、先に設備の状態を「止めている」にしてください。';
        if ($v['kind'] === 'patient' && $v['release_on'] === '') return '患者・疑いの発生の対応を終えるには、次の作業・再開の指示を受けた日が要ります。';
        if (!in_array($v['kind'], array('patient', 'other'), true) && ky_act_back($v + $a) === '' && trim($v['why']) === '') return array('legi' => '消毒のあとの再検査で、不検出を確かめた記録がまだありません。', 'test' => '基準のなかに戻った再検査の記録がまだありません。')[$v['kind']] ?? '範囲のなかに戻った測定の記録がまだありません。'; 
    } elseif ($v['done_on'] !== '') return '終わった日が入っています。「いま」を「終わった」にしてください。';
    return ky_guard(array('何があったか' => $v['what'], 'したこと' => $v['result'], '原因' => $v['cause']), (bool)(int)$v['open_ok']);
}

/* ================= 直した記録 ================= */
function ky_log(int $site, string $tab, int $id, string $what, array $before, string $why = ''): void { ky_insert('logs', array('site_id' => $site, 'tab' => $tab, 'row_id' => $id, 'what' => $what, 'before' => (string)json_encode($before, JSON_UNESCAPED_UNICODE), 'reason' => $why, 'person' => ky_me()['name'] ?? '')); }

/* ================= 月の集計（報告書・記録表） ================= */
function ky_month(int $site, string $ym): array
{
    $a = $ym . '-01'; $b = ky_month_end($a); $end = min($b, ky_today()); $o = array('from' => $a, 'to' => $b, 'end' => $end, 'tubs' => array(), 'report' => ky_one('SELECT * FROM reports WHERE site_id = ? AND ym = ?', array($site, $ym)), 'acts' => array(), 'low' => 0, 'high' => 0, 'miss' => 0, 'short' => 0, 'n' => 0);
    foreach (ky_tubs($site) as $t) {
        if ($t['state'] === 'end' && ($t['state_on'] === '' || $t['state_on'] < $a)) continue; $w = ky_range($t)[3]; $x = array('t' => $t, 'w' => $w, 'n' => 0, 'days' => 0, 'miss' => array(), 'short' => array(), 'stop' => array(), 'off' => 0, 'why' => 0, 'low' => 0, 'high' => 0, 'min' => null, 'max' => null, 'by' => array());
        foreach (ky_all('SELECT * FROM meas WHERE tub_id = ? AND done_on BETWEEN ? AND ? ORDER BY done_on, done_at, id', array((int)$t['id'], $a, $b)) as $m) $x['by'][$m['done_on']][] = $m;
        $first = (string)(ky_one('SELECT MIN(done_on) d FROM meas WHERE tub_id = ?', array((int)$t['id']))['d'] ?? '');
        $ps = ky_stops($t); for ($d = $a; $d <= $end; $d = ky_add_days($d, 1)) {
            $c = 0; $off = false; $why = false; foreach ($x['by'][$d] ?? array() as $m) { $s = ky_meas_st($m, $w); if ($s === 'off') { $off = true; continue; } if ($s === 'why') { $why = true; continue; } $z = $w === 'temp' ? $m['temp'] : $m['cl']; if ($z === '') continue; $c++; if ($s === 'low') $x['low']++; if ($s === 'high') $x['high']++; $x['min'] = $x['min'] === null ? (float)$z : min($x['min'], (float)$z); $x['max'] = $x['max'] === null ? (float)$z : max($x['max'], (float)$z); }
            $x['n'] += $c; if ($c) $x['days']++; if ($off) $x['off']++; elseif (ky_stop($t, $d, $ps)) $x['stop'][] = $d; elseif (!$c && $why) $x['why']++; elseif (ky_needs_cl($t) && $first !== '' && $d >= $first && !($t['state'] === 'end' && $t['state_on'] !== '' && $d >= $t['state_on'])) { if (!$c) $x['miss'][] = $d; elseif ($c < (int)$t['times']) $x['short'][] = $d; }
        }
        $x['jobs'] = array(); foreach (ky_plans($t) as $k => $e) $x['jobs'][$k] = array('every' => $e, 'days' => array_column(ky_all('SELECT DISTINCT done_on FROM jobs WHERE tub_id = ? AND task = ? AND done_on BETWEEN ? AND ? ORDER BY done_on', array((int)$t['id'], $k, $a, $b)), 'done_on'), 'due' => ky_task_due($t, $k, $e));
        $x['tests'] = ky_all("SELECT * FROM tests WHERE tub_id = ? AND status = '' AND (sampled_on BETWEEN ? AND ? OR reported_on BETWEEN ? AND ?) ORDER BY sampled_on, id", array((int)$t['id'], $a, $b, $a, $b)); $x['due'] = ky_test_due($t); foreach (array('low', 'high', 'n') as $k) $o[$k] += $x[$k]; $o['miss'] += count($x['miss']); $o['short'] += count($x['short']); $o['tubs'][] = $x;
    }
    foreach (ky_acts($site, false) as $c) if ($c['found_on'] <= $b && ($c['state'] === 'open' || $c['done_on'] >= $a)) $o['acts'][] = $c; return $o;
}
function ky_report_save(int $site, string $ym, array $v): void { $r = ky_one('SELECT id FROM reports WHERE site_id = ? AND ym = ?', array($site, $ym)); $r ? ky_update('reports', (int)$r['id'], $v) : ky_insert('reports', array('site_id' => $site, 'ym' => $ym) + $v); }
/** 施設ごとの、いまのようす。 */
function ky_site_stat(int $site): array
{
    $o = array('tubs' => 0, 'stop' => 0, 'back' => 0, 'cl' => 0, 'left' => 0, 'over' => 0, 'near' => 0, 'unknown' => 0, 'task' => 0, 'acts' => 0); $d = ky_today();
    foreach (ky_tubs($site, true) as $t) { if (ky_stop($t)) { $o['stop']++; continue; } $o['tubs']++; if (ky_back($t)) $o['back']++; if (ky_needs_cl($t)) { $o['cl']++; if (in_array(ky_day($t, $d)['st'], array('none', 'short'), true)) $o['left']++; } $s = ky_test_due($t)['st']; if (isset($o[$s])) $o[$s]++; foreach (ky_plans($t) as $k => $e) if (ky_task_due($t, $k, $e)['st'] === 'over') $o['task']++; }
    $o['acts'] = ky_count("SELECT COUNT(*) FROM acts WHERE site_id = ? AND state = 'open'", array($site)); return $o;
}
/** 条例を確かめたか。''（確かめた）か、知らせる言葉。 */
function ky_ord_warn(array $s): string { if ($s['ord_on'] === '') return 'この施設の条例の基準は、まだ確かめていません（' . (($s['basis'] ?: 'yoryo') === 'own' ? '施設で入れた値' : ky_bases()[$s['basis'] ?: 'yoryo'][0]) . 'で見ています）'; return ky_days($s['ord_on'], ky_today()) > ky_soon('ord') ? '条例を確かめたのは ' . $s['ord_on'] . ' です。変わっていないか、確かめ直してください' : ''; }
