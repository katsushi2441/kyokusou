<?php
// デモのトップ：Kurage 浴槽水質台帳 の説明。台帳の画面は kyokusou.php
$base = is_file(__DIR__ . '/kyokusou_seido.php') ? __DIR__ : dirname((string)$_SERVER['SCRIPT_FILENAME']);
require $base . '/kyokusou_seido.php';
function ky_disclaimer_lp(): string { return 'この台帳は、測った値・検査の結果・した作業の記録です。お湯に菌がいないことや、入浴の安全を証明するものではありません。基準は自治体の条例で違うので、施設のある保健所に確かめてください。'; }
$url = 'https://proto.exbridge.jp/kyokusou/';
$title = '浴槽の水質の管理システム｜残留塩素の記録・レジオネラ属菌の検査の期限・換水と清掃の記録・月の報告書（' . KY_NAME . '）';
$desc = '水処理会社のための、温浴施設の水質記録の管理システムのデモです。旅館・銭湯・介護施設の浴槽ごとに、残留塩素の測定、レジオネラ属菌などの水質検査の期限と結果、換水・清掃・配管の消毒、基準から外れたときの対応を記録し、月の報告書まで。施設の人もスマホから入れられます。';
$share = '【Kurage 浴槽水質台帳】水処理会社が、旅館・銭湯・介護施設の浴槽の残留塩素・水質検査・清掃を記録して報告するシステムのデモ。施設の人はスマホで記録、月の報告書はそのまま印刷。';
$faq = array(
    array('残留塩素の基準は、どの値を使っていますか？', '国の要領（遊離残留塩素 0.4mg/L 程度・最大 1mg/L）、厚生労働省の告示（0.2〜0.4mg/L 程度）、条例などで決めた値の3つから、施設ごとに選べます。条例は自治体で違うため、保健所に確かめた日と条例の名前を残し、確かめるまでは「未確認」と画面にも報告書にも出します。'),
    array('水質検査の期限は、どう計算していますか？', '最後に採水した日から数えます。間隔の初めの値は国の指針の目安で、ろ過器を使わない浴槽と毎日すべて替える浴槽は1年に1回以上、連日使用の浴槽は1年に2回以上、塩素消毒でないときは1年に4回以上です。設備ごとに変えられます。'),
    array('お湯が安全かどうかを判定しますか？', '判定しません。測った値が、決めた範囲のなかか外かを示し、その時の値として残します。報告書などに「安全です」「菌はいません」のような言葉を書こうとすると、読み直しを求めます。'),
    array('検査でレジオネラ属菌が出たときは、どうなりますか？', '結果を入れると「対応」が自動でできます。責任者への報告、保健所への連絡と指示、洗浄と消毒、再検査という順番で記録し、再検査の不検出の記録が無いまま終えようとすると理由を求めます。患者や疑いのある人が出たときは順番が違い、湯を抜かず、消毒剤を入れず、直ちに保健所へ通報する流れを先に出します。'),
    array('施設の人にも使ってもらえますか？', '施設ごとに人を登録できます。施設の人に見えるのは自分の施設だけで、スマホから残留塩素・温度・した作業を入れられます。お客様の契約や社内のメモは見えません。スマホが使えない場所には記入用紙を印刷できます。'),
    array('測り忘れた日は、報告書でどうなりますか？', '「測っていない日」として日付がそのまま出ます。休業日と、理由を付けて測らなかった日は分けて数えます。'),
    array('AI から使えますか？', 'Claude などから読む MCP の窓口があります。測定・期限・検査・対応を読み、検査の成績書の写しと、報告書のまとめの下書きを作れます。下書きは、人が画面で確かめるまで記録にも報告書にもなりません。'),
);
$ld = array('@context' => 'https://schema.org', '@graph' => array(
    array('@type' => 'WebPage', 'name' => $title, 'url' => $url, 'description' => $desc, 'inLanguage' => 'ja'),
    array('@type' => 'SoftwareApplication', 'name' => KY_NAME, 'applicationCategory' => 'BusinessApplication', 'operatingSystem' => 'Web（PHP）', 'url' => $url, 'image' => $url . 'kyokusou-ogp.png', 'description' => $desc, 'publisher' => array('@type' => 'Organization', 'name' => '株式会社エクスブリッジ', 'url' => 'https://exbridge.jp/')),
    array('@type' => 'FAQPage', 'mainEntity' => array_map(fn($q) => array('@type' => 'Question', 'name' => $q[0], 'acceptedAnswer' => array('@type' => 'Answer', 'text' => $q[1])), $faq)),
    array('@type' => 'BreadcrumbList', 'itemListElement' => array(array('@type' => 'ListItem', 'position' => 1, 'name' => 'デモ一覧', 'item' => 'https://proto.exbridge.jp/'), array('@type' => 'ListItem', 'position' => 2, 'name' => KY_NAME, 'item' => $url))),
));
function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
?><!doctype html>
<html lang="ja"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($title) ?></title>
<meta name="description" content="<?= e($desc) ?>">
<link rel="canonical" href="<?= e($url) ?>">
<meta name="robots" content="index,follow,max-image-preview:large">
<meta name="color-scheme" content="light only">
<meta property="og:type" content="website"><meta property="og:site_name" content="株式会社エクスブリッジ">
<meta property="og:title" content="<?= e($title) ?>"><meta property="og:description" content="<?= e($desc) ?>">
<meta property="og:url" content="<?= e($url) ?>"><meta property="og:image" content="<?= e($url) ?>kyokusou-ogp.png"><meta property="og:image:width" content="1200"><meta property="og:image:height" content="630"><meta property="og:locale" content="ja_JP">
<meta name="twitter:card" content="summary_large_image"><meta name="twitter:image" content="<?= e($url) ?>kyokusou-ogp.png">
<script type="application/ld+json"><?= json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>
<style>
:root{--b:#1f7a8c;--bd:#0f5566;--ink:#1b2329;--mut:#55626c;--line:#d3e3e8;--paper:#f4fafb}
*{box-sizing:border-box}html,body{overflow-x:hidden;max-width:100%}
body{margin:0;background:var(--paper);color:var(--ink);font-family:-apple-system,BlinkMacSystemFont,"Segoe UI","Hiragino Sans","Noto Sans JP",sans-serif;line-height:1.8}
img{max-width:100%;height:auto}a{color:var(--bd)}
.wrap{width:min(1060px,calc(100% - 32px));margin:0 auto}
header{background:#fff;border-bottom:1px solid var(--line)}
header .wrap{display:flex;align-items:center;gap:10px;padding:12px 0}
header a.brand{display:flex;align-items:center;gap:9px;color:var(--ink);text-decoration:none;font-weight:900}
.brand-mark{width:32px;height:32px;object-fit:contain}
.hero{display:grid;grid-template-columns:minmax(0,1.4fr) minmax(0,.8fr);gap:28px;align-items:center;padding:36px 0 18px}
.hero>*{min-width:0}
.eyebrow{display:inline-block;background:#e2f1f5;color:var(--bd);border-radius:99px;padding:4px 12px;font-size:12.5px;font-weight:900}
h1{font-size:clamp(25px,5.4vw,40px);line-height:1.35;margin:12px 0}
.lead{color:var(--mut);font-size:16.5px;margin:0 0 14px}
.mascot{width:240px;height:auto;object-fit:contain;justify-self:center}
.btns{display:flex;gap:10px;flex-wrap:wrap}
.btn{display:inline-flex;align-items:center;gap:6px;background:var(--b);color:#fff;font-weight:900;text-decoration:none;padding:13px 24px;border-radius:999px;border:0;font-size:16px;font-family:inherit;cursor:pointer}
.btn.ghost{background:#fff;color:var(--bd);border:1.5px solid var(--b)}
.pshare{display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin:0 0 18px}
.pshare .btn{padding:7px 15px;font-size:13.5px;background:#fff;color:var(--ink);border:1.5px solid #b5d6df}
.pshare .btn.xb{background:#1b2329;color:#fff;border-color:#1b2329}.pshare .ok{font-size:13px;color:var(--bd);font-weight:800}
.hint{font-size:13px;color:var(--mut);margin-top:8px}
section{padding:22px 0}
h2{font-size:23px;margin:0 0 12px}
h3{font-size:17px;margin:0 0 6px}
.grid3{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px}
.grid2{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
.card{background:#fff;border:1px solid var(--line);border-radius:16px;padding:18px 20px;box-shadow:0 1px 2px rgba(20,40,25,.04);min-width:0}
.card p{margin:0;font-size:15px;color:#2c373f}
.tag{display:inline-block;font-size:12px;font-weight:900;color:var(--bd);background:#e2f1f5;border-radius:99px;padding:2px 10px;margin-bottom:8px}
.rule{border-left:6px solid var(--b)}
.scroll-x{overflow-x:auto;-webkit-overflow-scrolling:touch}
table{border-collapse:collapse;width:100%;font-size:14.5px;background:#fff}th,td{border:1px solid var(--line);padding:8px 10px;text-align:left;vertical-align:top}th{background:#e4f1f4}
.steps{counter-reset:s;display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px}
.steps .card::before{counter-increment:s;content:counter(s);display:inline-flex;width:30px;height:30px;border-radius:50%;background:var(--b);color:#fff;font-weight:900;align-items:center;justify-content:center;margin-bottom:8px}
details{background:#fff;border:1px solid var(--line);border-radius:12px;padding:12px 16px;margin:0 0 10px}
summary{font-weight:800;cursor:pointer}details p{margin:8px 0 0;color:#2c373f}
footer{padding:26px 0 36px;text-align:center;font-size:13px;color:var(--mut)}footer a{color:var(--mut)}
@media(max-width:820px){.hero,.grid3,.grid2,.steps{grid-template-columns:minmax(0,1fr)}.mascot{width:150px}}</style><?php if (($_SERVER['HTTP_HOST'] ?? '') === 'proto.exbridge.jp'): ?><script>(function(){var s=document.createElement("script");s.src="https://kurage.exbridge.jp/simpletrack.php?url="+encodeURIComponent(location.href)+"&ref="+encodeURIComponent(document.referrer);s.async=true;document.head.appendChild(s)})();</script><?php endif; ?></head><body>
<header><div class="wrap"><a class="brand" href="./"><img class="brand-mark" src="https://exbridge.jp/images/logo-mark-128.png" width="32" height="32" alt="株式会社エクスブリッジ"><?= e(KY_NAME) ?></a></div></header>
<main class="wrap">
<div class="hero">
  <div>
    <span class="eyebrow">温浴施設の水質を見る水処理会社の方へ</span>
    <h1>浴槽の水質記録を、毎日の残留塩素から月の報告書まで。</h1>
    <p class="lead">旅館・銭湯・介護施設の浴槽を登録すると、測っていない浴槽、水質検査の期限、遅れている配管の消毒が一覧に並びます。施設の人はスマホで残留塩素を入れ、範囲から外れた値は、したことと一緒に残ります。月末には、そのまま報告書を印刷できます。</p>
    <div class="pshare">
      <a class="btn xb" target="_blank" rel="noopener" href="https://x.com/intent/post?<?= e(http_build_query(array('text' => $share, 'url' => $url . '#ref=x-share-kyokusou'))) ?>">𝕏 Xで共有</a>
      <button class="btn cp" type="button" data-copy="<?= e($share . "\n" . $url . '#ref=copy-kyokusou') ?>">紹介文とURLをコピー</button>
      <span class="ok" hidden>コピーしました</span>
    </div>
    <div class="btns"><a class="btn" href="kyokusou.php">デモを開く</a> <a class="btn xb" href="https://kappstore.exbridge.jp/app.php?id=2efb438cbcf0407d#ref=kyokusou-demo">導入版を見る</a></div>
    <p class="hint">架空の水処理会社と、旅館・銭湯・介護施設の見本が入っています。あなた専用で、2日で消えます。事務・巡回の担当・施設の人の3つの画面に切り替えられます。</p>
  </div>
  <img class="mascot" src="kyokusou-mascot.png" width="240" height="240" alt="Kurage のマスコット">
</div>
<section><h2>できること</h2><div class="grid3">
  <div class="card"><span class="tag">台帳</span><h3>浴槽ごとの台帳</h3><p>ろ過器と換水のしかた、消毒の方法、使う水から、検査の回数と作業の目安が決まります。施設の条例に合わせて、値も間隔も変えられます。</p></div>
  <div class="card"><span class="tag">測定</span><h3>残留塩素をスマホで記録</h3><p>施設の浴槽が1画面に並び、測った値を続けて入れます。範囲から外れると「したこと」の記入を求め、30日の動きは図で見られます。</p></div>
  <div class="card"><span class="tag">検査</span><h3>水質検査の期限と結果</h3><p>レジオネラ属菌・大腸菌・濁度・有機物を成績書のとおりに残し、項目ごとに国の指針の基準と並べます。結果待ちの長い検査も知らせます。</p></div>
  <div class="card"><span class="tag">作業</span><h3>換水・清掃・消毒の記録</h3><p>完全換水、集毛器、ろ過器の逆洗、循環配管の消毒、シャワーの通水などを、設備に当てはまるものだけ出し、次の期限を計算します。</p></div>
  <div class="card"><span class="tag">対応</span><h3>外れたとき・菌が出たとき</h3><p>検査で検出したときと、患者や疑いのある人が出たときでは、することの順番が違います。公的な資料の順番に沿って、保健所の指示と再検査まで残します。</p></div>
  <div class="card"><span class="tag">報告</span><h3>月の報告書と記録表</h3><p>測定のまとめ、測っていない日、作業、検査、対応を1つに印刷します。残留塩素の記録表は、1日1行で控えに使えます。</p></div>
</div></section>
<section><h2>決まりと出どころ</h2><div class="scroll-x"><table><tr><th>決まり</th><th>中身</th><th>出どころ</th></tr><?php foreach (ky_rule_rows() as $r): ?><tr><td><b><?= e($r[0]) ?></b></td><td><?= e($r[1]) ?></td><td><?= e($r[2]) ?></td></tr><?php endforeach; ?></table></div>
<p class="hint">確かめた日 <?= e(KY_CHECKED_ON) ?>。<?= e(ky_disclaimer_lp()) ?></p></section>
<section><h2>よくある質問</h2><?php foreach ($faq as $q): ?><details><summary><?= e($q[0]) ?></summary><p><?= e($q[1]) ?></p></details><?php endforeach; ?></section>
</main>
<footer>株式会社エクスブリッジ　<a href="https://exbridge.jp/">exbridge.jp</a></footer>
<script>document.querySelectorAll('.cp').forEach(function(b){b.addEventListener('click',function(){navigator.clipboard.writeText(b.dataset.copy).then(function(){var o=b.parentNode.querySelector('.ok');o.hidden=false;setTimeout(function(){o.hidden=true},2000)})})})</script>
</body></html>
