<?php
/**
 * Kurage 浴槽水質台帳 — 印刷（独自の書式）。月の報告書・残留塩素の月の記録表・1つの設備の台帳・記入用紙。
 * 社内のメモとお客様の連絡先は出さない。測っていない日・未入力の項目は、そのまま「未」「未入力」と印刷し、問題が無いようには書かない。
 * MIT License / (c) 株式会社エクスブリッジ
 */
function ky_print_head(string $title, bool $land = false): void
{
    header('Content-Type: text/html; charset=utf-8'); header('Cache-Control: no-store'); header('X-Content-Type-Options: nosniff'); header('Referrer-Policy: same-origin'); header('X-Frame-Options: SAMEORIGIN');
    if (!KY_DEMO) header('X-Robots-Tag: noindex');
    $w = $land ? '277mm' : '190mm';
    echo '<!doctype html><html lang="ja"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">' . (!KY_DEMO ? '<meta name="robots" content="noindex">' : '') . '<title>' . h($title) . '</title><style>'
       . '@page{size:A4 ' . ($land ? 'landscape' : 'portrait') . ';margin:10mm}*{box-sizing:border-box}body{margin:0;font-family:"Hiragino Sans","Noto Sans JP","Noto Sans CJK JP","Yu Gothic",sans-serif;color:#000;font-size:9.5pt;line-height:1.5;background:#e8f0f2}'
       . '.sheet{background:#fff;max-width:' . $w . ';margin:12px auto;padding:9mm;box-shadow:0 1px 4px rgba(0,0,0,.15)}h1{font-size:15pt;text-align:center;margin:0 0 3mm;letter-spacing:.08em}h2{font-size:11pt;margin:4mm 0 2mm;border-left:4px solid #1f7a8c;padding-left:2mm;break-after:avoid}'
       . 'table{border-collapse:collapse;width:100%;margin:0 0 3mm}tr{break-inside:avoid}th,td{border:1px solid #000;padding:1.2mm 1.6mm;vertical-align:top;text-align:left;word-break:break-word}th{background:#e2f1f5;font-weight:700;font-size:8.5pt}thead{display:table-header-group}'
       . '.un{font-weight:700;text-decoration:underline}.foot{font-size:8pt;color:#333;margin-top:3mm;border-top:1px solid #999;padding-top:2mm}.bar{max-width:' . $w . ';margin:10px auto 0;display:flex;gap:8px;flex-wrap:wrap;padding:0 6px}.bar button,.bar a{font-size:14px;padding:7px 14px;border-radius:8px;border:1px solid #1f7a8c;background:#fff;color:#0f5566;text-decoration:none;cursor:pointer}'
       . '.to{font-size:12pt;border-bottom:1px solid #000;display:inline-block;padding:0 8mm 1mm 0;margin-bottom:2mm}.from{text-align:right;font-size:9.5pt}.box{border:1px solid #000;padding:2mm 3mm;margin:0 0 3mm;white-space:pre-wrap}.ph{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:3mm;margin:0 0 3mm}.ph figure{margin:0;break-inside:avoid}.ph img{width:100%;height:42mm;object-fit:contain;background:#f2f4f3;border:1px solid #999}.ph figcaption{font-size:8pt}'
       . '.nw{white-space:nowrap}.tiny td,.tiny th{padding:.6mm .8mm;font-size:7.5pt;text-align:center}.tiny td:first-child,.tiny th:first-child{white-space:nowrap}'
       . '@media print{body{background:#fff}.sheet{box-shadow:none;margin:0;padding:0;max-width:none}.bar{display:none}th{-webkit-print-color-adjust:exact;print-color-adjust:exact}}@media(max-width:760px){.sheet{padding:4mm;margin:6px}.scroll{overflow-x:auto}.scroll table{min-width:640px}.ph{grid-template-columns:repeat(2,minmax(0,1fr))}}'
       . '</style></head><body>';
}
function ky_print_bar(string $more = ''): void { echo '<div class="bar"><button onclick="print()">印刷する</button>' . $more . '<a href="' . h(ky_u()) . '">台帳に戻る</a></div><div class="sheet">'; }
function ky_print_foot(string $more = ''): void { echo '<p class="foot">' . ($more !== '' ? h($more) . '<br>' : '') . h(ky_disclaimer()) . '</p></div></body></html>'; }
function ky_un(string $s, string $w = '未確認'): string { return $s !== '' ? nl2br(h($s)) : '<span class="un">' . h($w) . '</span>'; }
function ky_ptable(array $head, array $rows, string $empty): string
{
    if (!$rows) return '<p>' . h($empty) . '</p>';
    $o = '<div class="scroll"><table><thead><tr>'; foreach ($head as $x) $o .= '<th>' . h($x) . '</th>'; $o .= '</tr></thead><tbody>';
    foreach ($rows as $r) { $o .= '<tr>'; foreach ($r as $c) $o .= '<td>' . $c . '</td>'; $o .= '</tr>'; } return $o . '</tbody></table></div>';
}
function ky_page_print(int $id): void
{
    $f = ky_get_s('f'); $s = ky_site(ky_only() ?: ky_get_i('site')); $ym = ky_ym(ky_get_s('ym')); if ($ym > substr(ky_today(), 0, 7)) $ym = '';
    if ($f === 'blank' && $s) { ky_print_blank($s); return; } if ($f === 'sheet' && $s && $ym !== '') { ky_print_sheet($s, $ym); return; }
    if ($f === 'tub' && !ky_only() && ($t = ky_tub($id))) { ky_print_tub($t); return; } if (!ky_office()) { ky_404('この印刷は、いまの役割では開けません', 403); return; }
    if ($f === 'report' && $s && $ym !== '') { ky_print_report($s, $ym); return; } ky_404('印刷するものが見つかりません');
}
function ky_print_from(): string { return '<p class="from">' . h(KY_ORG_NAME) . (KY_ORG_TEL !== '' ? '　' . h(KY_ORG_TEL) : '') . (KY_ORG_NOTE !== '' ? '<br>' . h(KY_ORG_NOTE) : '') . '<br>作成日 ' . h(ky_today()) . '</p>'; }
function ky_jp_ym(string $ym): string { return (int)substr($ym, 0, 4) . '年' . (int)substr($ym, 5) . '月'; }
function ky_print_photos(string $o, int $id, string $d = ''): string { $r = ''; foreach (ky_files($o, $id, true) as $f) if ($f['mime'] === 'image/jpeg') $r .= '<figure><img src="' . h(ky_u('file', array('id' => $f['id']))) . '" alt=""><figcaption>' . h(trim($d . ' ' . $f['caption'])) . '</figcaption></figure>'; return $r !== '' ? '<div class="ph">' . $r . '</div>' : ''; }
function ky_print_test(array $v, array $t): string
{
    $rows = array(); foreach (ky_test_eval($v, $t)['items'] as $x) $rows[] = array(h($x['t']), h($x['s']), $x['st'] === 'unknown' ? '<span class="un">' . ($v['state'] === 'wait' ? '結果待ち' : '未入力') . '</span>' : h($x['v']), $x['st'] === 'ok' ? '基準のなか' : ($x['st'] === 'ng' ? '<b>基準から外れた</b>' : '—'));
    return '<p><b>' . h($t['name']) . '</b>　採水 ' . h($v['sampled_on'] . ' ' . $v['spot']) . '　結果 ' . ky_un($v['reported_on']) . '　' . h(trim($v['lab'] . ' ' . $v['no'])) . '</p>' . ky_ptable(array('項目', '基準', '結果', '見かた'), $rows, '') . ($v['remark'] !== '' ? '<div class="box">' . h($v['remark']) . '</div>' : '');
}
function ky_print_acts(array $a): string { return ky_ptable(array('種類・分かった日', '何があったか', '保健所', '原因・したこと', 'いま'), array_map(function ($x) { $b = ky_act_back($x); return array('<b>' . h(ky_act_kinds()[$x['kind']][0]) . '</b><br><span class="nw">' . h($x['found_on']) . '</span><br>' . h((string)$x['tname']), nl2br(h($x['what'])), $x['health_on'] !== '' ? h($x['health_on']) . '<br>' . nl2br(h($x['health_say'])) : (in_array($x['kind'], array('patient', 'legi'), true) ? '<span class="un">連絡の記録なし</span>' : '—'), ($x['cause'] !== '' ? '原因：' . nl2br(h($x['cause'])) . '<br>' : '') . nl2br(h($x['result'])) . ($b !== '' ? '<br>戻ったこと：' . h($b) : '') . ($x['why'] !== '' ? '<br>確かめずに終えた理由：' . h($x['why']) : ''), $x['state'] === 'done' ? '終わった<br><span class="nw">' . h($x['done_on']) . '</span>' : '<b>対応中</b>'); }, $a), '対応はありません。'); }
/** 日の番号を短く並べる（1・3〜8・12）。 */
function ky_day_list(array $ds): string
{
    $n = array_map(fn($d) => (int)substr($d, 8), $ds); $o = array(); for ($i = 0; $i < count($n); $i = $k + 1) { $k = $i; while (isset($n[$k + 1]) && $n[$k + 1] === $n[$k] + 1) $k++; $o[] = $k - $i > 1 ? $n[$i] . '〜' . $n[$k] : implode('・', array_slice($n, $i, $k - $i + 1)); } return implode('・', $o);
}
function ky_print_report(array $s, string $ym): void
{
    $m = ky_month((int)$s['id'], $ym); $ow = ky_ord_warn($s); $un = '<span class="un">'; ky_print_head('浴槽水の記録の報告 ' . $s['name'] . ' ' . $ym); ky_print_bar(); echo '<h1>浴槽水の記録の報告書</h1><div class="to">' . h($s['cname']) . '　様</div>' . ky_print_from();
    echo '<table><tr><th style="width:42mm">施設</th><td>' . h($s['name']) . ($s['address'] !== '' ? '（' . h($s['address']) . '）' : '') . '</td></tr><tr><th>報告の月</th><td>' . h(ky_jp_ym($ym)) . ($m['end'] < $m['to'] ? '（' . h($m['end']) . ' まで。月の途中です）' : '') . '</td></tr><tr><th>見るもとにした基準</th><td>' . h(ky_bases()[$s['basis'] ?: 'yoryo'][3]) . '<br>条例：' . ($ow !== '' ? $un . h($ow) . '</span>' : h($s['ord'] . '（' . $s['ord_on'] . ' に確かめた）')) . '</td></tr><tr><th>1日に測る回数</th><td>' . ($s['times'] !== '' ? h($s['times']) . ' 回（施設で決めた数）' : $un . '未設定</span>') . '</td></tr></table>'; if (($m['report']['comment'] ?? '') !== '') echo '<div class="box">' . h($m['report']['comment']) . '</div>';
    echo '<h2>測定のまとめ</h2>' . ky_ptable(array('設備', '見る範囲', '測った日・回数', '最小〜最大', '範囲から外れた', '測っていない日'), array_map(function ($x) { $u = $x['w'] === 'temp' ? '℃' : 'mg/L'; return array('<b>' . h($x['t']['name']) . '</b>', h(ky_range_text(ky_range($x['t']))), $x['w'] === '' ? '—' : $x['days'] . '日・' . $x['n'] . '回' . ($x['off'] ? '<br>休み ' . $x['off'] . '日' : ''), $x['min'] === null ? '—' : $x['min'] . '〜' . $x['max'] . $u, $x['n'] ? ($x['low'] + $x['high'] ? '<b>下 ' . $x['low'] . '回・上 ' . $x['high'] . '回</b>' : '0回') : '—', !ky_needs_cl($x['t']) ? '—' : ($x['miss'] ? '<span class="un">' . count($x['miss']) . '日</span><br>' . h(ky_day_list($x['miss'])) : '0日') . ($x['short'] ? '<br>回数が足りない ' . count($x['short']) . '日' : '') . ($x['why'] ? '<br>理由つきで測らず ' . $x['why'] . '日' : '')); }, $m['tubs']), '設備はありません。') . '<p>浴槽は残留塩素、貯湯槽は温度で見ています。範囲から外れたかは、測ったときに決めていた範囲で見ています。</p>';
    $rows = array(); foreach ($m['tubs'] as $x) foreach ($x['jobs'] as $k => $j) if ($j['every'] !== 'off') $rows[] = array(h($x['t']['name']), h(ky_tasks()[$k]['t']) . '<br>' . h($j['every'] !== '' ? ky_every()[$j['every']][0] : '間隔は未設定'), $j['days'] ? count($j['days']) . '日<br>' . h(ky_day_list($j['days'])) : '<span class="un">この月の記録なし</span>', in_array($j['every'], array('d1', 'd2', 'd3'), true) ? '—' : ($j['due']['st'] === 'unknown' ? '<span class="un">未確認</span>' : h(ky_due_text($j['due'])))); echo '<h2>換水・清掃・消毒・点検</h2>' . ky_ptable(array('設備', '作業・間隔', 'した日', '次の期限（作成日の時点）'), $rows, '作業の決まりがありません。');
    echo '<h2>水質検査</h2>'; $n = 0; foreach ($m['tubs'] as $x) foreach ($x['tests'] as $v) { $n++; echo ky_print_test($v, $x['t']); } if (!$n) echo '<p>この月に採水した検査・結果の出た検査はありません。</p>'; echo ky_ptable(array('設備', '次の検査の期限', 'もと'), array_map(fn($x) => array(h($x['t']['name']), $x['due']['st'] === 'unknown' ? '<span class="un">未確認</span>' : h(ky_due_text($x['due'])), h($x['due']['why'])), array_values(array_filter($m['tubs'], fn($x) => $x['due']['st'] !== 'na'))), '検査の対象の設備はありません。');
    echo '<h2>基準から外れたときの対応</h2>' . ky_print_acts($m['acts']); foreach ($m['acts'] as $a) echo ky_print_photos('act', (int)$a['id'], $a['found_on']); ky_print_foot('「測っていない日」は、記録を始めた日から数えています。水質検査の結果は、採水した時のその場所の水のことです。');
}
/** 月の記録表。1日1行で、設備ごとに測った値を時刻の順に並べる。 */
function ky_print_sheet(array $s, string $ym): void
{
    $m = ky_month((int)$s['id'], $ym); $c = array_values(array_filter($m['tubs'], fn($x) => $x['w'] !== '')); ky_print_head('残留塩素の記録表 ' . $s['name'] . ' ' . $ym, true); ky_print_bar(); echo '<h1>残留塩素・温度の記録表　' . h(ky_jp_ym($ym)) . '</h1><p>' . h($s['name']) . '　作成日 ' . h(ky_today()) . '　' . h(KY_ORG_NAME) . '　（浴槽は残留塩素 mg/L、貯湯槽は温度 ℃）</p>';
    foreach (array_chunk($c, 7) as $g) { $rows = array(); for ($d = $m['from']; $d <= $m['to']; $d = ky_add_days($d, 1)) { $r = array((int)substr($d, 8) . '（' . array('日', '月', '火', '水', '木', '金', '土')[(int)date('w', strtotime($d))] . '）'); foreach ($g as $x) { $z = array(); foreach ($x['by'][$d] ?? array() as $v) { $st = ky_meas_st($v, $x['w']); $q = $x['w'] === 'temp' ? $v['temp'] : $v['cl']; $z[] = $st === 'off' ? '休み' : ($st === 'why' ? '測らず' : ($q === '' ? '' : (in_array($st, array('low', 'high'), true) ? '<b>' . h($v['done_at'] . ' ' . $q) . ($st === 'low' ? '↓' : '↑') . '</b>' : h($v['done_at'] . ' ' . $q)))); } $z = array_values(array_filter($z, 'strlen')); $r[] = $z ? implode('<br>', $z) : ($d > $m['end'] ? '' : (in_array($d, $x['miss'], true) ? '<span class="un">未</span>' : '')); } $rows[] = $r; } echo '<div class="tiny">' . ky_ptable(array_merge(array('日'), array_map(fn($x) => $x['t']['name'] . "\n" . ky_range_text(ky_range($x['t'])), $g)), $rows, '') . '</div>'; }
    if (!$c) echo '<p>残留塩素・温度で見る設備がありません。</p>'; echo '<p>↓＝範囲を下回った　↑＝範囲を上回った　未＝測った記録が無い　測らず＝理由を付けて測らなかった日</p>'; $l = array(); foreach ($c as $x) foreach ($x['by'] as $d => $vs) foreach ($vs as $v) if (trim($v['act'] . $v['why']) !== '') $l[] = array('<span class="nw">' . h($d . ' ' . $v['done_at']) . '</span>', h($x['t']['name']), h(implode('　', array_filter(array($v['why'] !== '' ? '測らなかった理由：' . $v['why'] : '', $v['act']), 'strlen'))), h($v['person'])); usort($l, fn($a, $b) => $a[0] <=> $b[0]); if ($l) echo '<h2>範囲から外れたとき・測らなかったとき</h2>' . ky_ptable(array('日時', '設備', 'したこと・理由', '測った人'), $l, ''); ky_print_foot('この表は ' . ($s['keep'] ?: '3') . ' 年残します（要領は、測定の日から3年間の保管）。');
}
function ky_print_tub(array $t): void
{
    $id = (int)$t['id']; $r = ky_range($t); ky_print_head('設備の台帳 ' . $t['sname'] . ' ' . $t['name']); ky_print_bar(); echo '<h1>設備の台帳　' . h($t['name']) . '</h1><p>' . h($t['sname']) . '　作成日 ' . h(ky_today()) . '　' . h(KY_ORG_NAME) . '</p><table><tr><th>種類</th><td>' . h(ky_kinds()[$t['kind']]) . '</td><th>状態</th><td>' . h(ky_states()[$t['state']] . ' ' . $t['state_on']) . '</td></tr>' . ($t['kind'] === 'tub' ? '<tr><th>ろ過器と換水</th><td>' . ky_un(ky_ways()[$t['way']] ?? '') . '</td><th>消毒</th><td>' . ky_un(ky_disinfects()[$t['disinfect']] ?? '') . '</td></tr>' : '') . '<tr><th>使う水</th><td>' . ky_un(ky_waters()[$t['water']] ?? '') . '</td><th>湯の量</th><td>' . ky_un($t['volume'] !== '' ? $t['volume'] . ' m³' : '') . '</td></tr><tr><th>見る範囲</th><td>' . h(ky_range_text($r)) . '</td><th>次の検査</th><td>' . h(ky_due_text(ky_test_due($t))) . '</td></tr></table>';
    $p = ky_plans($t); if ($p) echo '<h2>作業の期限</h2>' . ky_ptable(array('作業', '間隔', '前にした日', '次の期限'), array_map(function ($k, $e) use ($t) { $d = ky_task_due($t, $k, $e); return array(h(ky_tasks()[$k]['t']), h($e === 'off' ? 'しない' : ($e === '' ? '未設定' : ky_every()[$e][0])), ky_un($d['last'], '記録なし'), h(ky_due_text($d))); }, array_keys($p), $p), '');
    echo '<h2>水質検査の履歴</h2>'; $v = ky_all("SELECT * FROM tests WHERE tub_id = ? AND status = '' ORDER BY sampled_on DESC, id DESC", array($id)); echo ky_ptable(array('採水', '結果', 'レジオネラ属菌', '検査機関'), array_map(fn($x) => array('<span class="nw">' . h($x['sampled_on']) . '</span>', h(ky_test_eval($x, $t)['text']), ky_un(ky_legis()[$x['legi']] ?? '', '未入力') . ($x['legi_n'] !== '' ? ' ' . h($x['legi_n']) . 'cfu/100mL' : ''), h($x['lab'])), $v), '検査の記録はありません。') . '<h2>対応の履歴</h2>' . ky_print_acts(ky_acts(0, false, $id)) . ky_print_photos('tub', $id); ky_print_foot();
}
/** 浴室に置く記入用紙。スマホが使えない場所では、これに書いて、あとで入れる。 */
function ky_print_blank(array $s): void
{
    ky_print_head('記入用紙 ' . $s['name'], true); ky_print_bar(); $n = max(3, min(8, (int)$s['times'] ?: 3)); echo '<h1>残留塩素・清掃の記入用紙</h1><p>' . h($s['name']) . '　記入した日（　　　　年　　月　　日）　記入した人（　　　　　　　　）</p>' . ($s['guide'] !== '' ? '<div class="box">' . h($s['guide']) . '</div>' : ''); $h = array('設備', '見る範囲'); for ($i = 1; $i <= $n; $i++) $h[] = $i . '回目（時刻・値）'; $h[] = '温度'; $h[] = 'した作業（したものに○）'; $h[] = '外れたときにしたこと';
    echo ky_ptable($h, array_map(function ($t) use ($n) { $p = array(); foreach (ky_plans($t) as $k => $e) if ($e !== 'off') $p[] = '□ ' . ky_tasks()[$k]['t']; return array_merge(array('<b>' . h($t['name']) . '</b>' . ($t['guide'] !== '' ? '<br>' . h($t['guide']) : ''), h(ky_range_text(ky_range($t)))), array_fill(0, $n, '<br><br>'), array('', implode('<br>', array_map('h', $p)), '')); }, ky_tubs((int)$s['id'], true)), '使っている設備はありません。') . '<p>測っていない欄は、空けたままにします（あとから数を入れない）。範囲から外れたら、値を戻し、もう一度測って書きます。</p><p><b>入浴した人にレジオネラ症の患者や疑いのある人が出たとき：湯を抜かない・清掃しない・消毒剤を入れない。直ちに保健所へ。</b>　保健所：' . ky_un(trim($s['health'] . '　' . $s['health_tel'], '　'), '（　　　　　　　　　　　　　　）') . '</p>'; ky_print_foot();
}
