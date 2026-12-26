#!/usr/bin/env python3
"""製品に入れた数と決まりを、公的な資料の原文で確かめる（通信が要る。pdftotext が要る）: python3 tests/verify_sources.py
e-Gov 法令API v2 で法令の版と条文を、厚生労働省と自治体の公表ページで要領・指針・手引きの文を見る。取った資料は outputs/gov/ に置き、あれば取り直さない（--fresh で取り直す）。"""
import json, pathlib, re, subprocess, sys, unicodedata, urllib.request
R = pathlib.Path(__file__).resolve().parent.parent; G = R / "outputs" / "gov"; G.mkdir(parents=True, exist_ok=True); FR = "--fresh" in sys.argv; n = [0, 0]


def ok(what, b):
    n[0] += 1; n[1] += bool(b)
    if not b: print("  NG  " + what)


def get(url):
    return urllib.request.urlopen(urllib.request.Request(url, headers={"User-Agent": "Mozilla/5.0 (source check)"}), timeout=90).read()


def flat(s):
    return re.sub(r"\s+", "", unicodedata.normalize("NFKC", s))


def doc(name, url):
    f = G / name
    if FR or not f.exists(): f.write_bytes(get(url))
    if name.endswith(".pdf"): t = subprocess.run(["pdftotext", "-layout", str(f), "-"], capture_output=True, text=True).stdout + subprocess.run(["pdftotext", str(f), "-"], capture_output=True, text=True).stdout
    else: t = re.sub(r"<[^>]+>", "", f.read_bytes().decode("utf-8", "replace"))
    return flat(t)


S = json.loads(subprocess.run(["php", "-r", "require $argv[1]; echo json_encode(['laws'=>ky_laws(),'src'=>ky_sources(),'loc'=>ky_local_rows(),'items'=>['tub'=>ky_items('tub'),'genyu'=>ky_items('genyu')],'bases'=>ky_bases()], JSON_UNESCAPED_UNICODE);", str(R / "public/kyokusou_seido.php")], capture_output=True, text=True, check=True).stdout)
u = {k: S["src"][i][1] for i, k in enumerate(("youryou", "manual", "kokuji264", "tebiki", "kaigo", "qa"))}
D = {k: doc(k + ".pdf", v) for k, v in u.items()}
W = {   # 資料 → 原文にあるはずの言葉（空白を取り、全角の英数を半角にして探す。| はどれか1つ）
    "youryou": ["令和8年1月20日", "0.4mg/L程度|0.4mg/l程度", "最大で1mg/L|最大1mg/L|1mg/Lを超えない", "頻繁に測定", "3年間", "3mg/L", "濁度は、5度以下|5度以下", "8mg/L以下", "25mg/L以下", "10cfu/100mL未満|10cfu/100ml未満", "色度", "2度以下", "5.8以上8.6以下", "3mg/L以下", "10mg/L以下", "1年に1回以上", "1年に2回以上", "1年に4回以上", "1週間に1回以上", "逆洗", "生物膜", "集毛器", "水位計", "60°C以上|60℃以上|摂氏60度|60度", "55°C以上|55℃以上|55度", "6か月に1回以上|6ヶ月に1回以上|6箇月に1回以上", "現状", "直ちに保健所", "消毒剤", "精度管理", "休止後の再開時", "十分に消毒した後に"],
    "qa": ["長期間営業しない場合は、営業を停止する前に化学洗浄と高濃度塩素消毒の順に実施", "1mg/L程度の水で満たし、定期的に循環", "営業開始前に再度化学洗浄と高濃度塩素消毒を組み合わせて、あるいは高濃度塩素消毒のみを行って生物膜を除去", "ジオネラ属菌検査を実施し、検出されないことを確認することが推奨"],
    "kokuji264": ["通常一リットルにつき〇・二から〇・四ミリグ", "最大で一リットルにつき一・〇ミリグラムを超えない", "一年に一回以上|1年に1回以上"], "tebiki": ["1時間", "保健所", "再検査|不検出", "高濃度"], "manual": ["7日|7~10日|7〜10日|1週間"], "kaigo": ["0.2", "0.4", "レジオネラ", "3年", "年に1回|年1回|1年に1回"],
}
for k, ws in W.items():
    for w in ws: ok(f"{k}：{w}", any(flat(x) in D[k] for x in w.split("|")))
I = S["items"]; ok("項目の数（浴槽水）", (I["tub"]["turb"]["max"], I["tub"]["toc"]["max"], I["tub"]["kmno"]["max"]) == (5, 8, 25)); ok("項目の数（原湯など）", (I["genyu"]["color"]["max"], I["genyu"]["turb"]["max"], I["genyu"]["toc"]["max"], I["genyu"]["kmno"]["max"], I["genyu"]["ph"]["min"], I["genyu"]["ph"]["max"]) == (5, 2, 3, 10, 5.8, 8.6)); ok("要領の範囲", S["bases"]["yoryo"][1:3] == ["0.4", "1"]); ok("告示の範囲", S["bases"]["kokuji"][1:3] == ["0.2", "1"])
L = {"名古屋市": ["0.4"], "静岡県": ["0.4"], "広島市": ["0.4", "1.0"], "鹿児島県": ["保健所"], "東京都": ["気泡", "保健所"]}
for name, _t, url in S["loc"]:
    f = "loc_" + {"名古屋市": "nagoya", "静岡県": "shizuoka", "広島市": "hiroshima", "鹿児島県": "kagoshima", "東京都": "tokyo"}[name] + (".html" if url.endswith(".html") else ".pdf"); d = doc(f, url)
    for w in L[name]: ok(f"{name}：{w}", w in d)
A = {"323AC0000000139": [("3", "条例")], "323AC0000000138": [("4", "条例")], "410AC0000000114": [("12", "直ちに"), ("6", "四類感染症")], "410CO0000000420": [("1_2", "レジオネラ症")]}
for x in S["laws"]:
    j = json.loads(get("https://laws.e-gov.go.jp/api/2/law_data/" + x["id"])); ok(f"{x['name']} の版 {x['ver']} → いま {j['revision_info']['law_revision_id']}", j["revision_info"]["law_revision_id"] == x["ver"]); ok(x["name"] + " の番号", j["law_info"]["law_num"] is not None)

    def walk(e, art, out):
        if isinstance(e, str): out.append((art, e)); return
        if e.get("tag") == "Article": art = e["attr"].get("Num", "")
        for c in e.get("children", []): walk(c, art, out)
    T = {}; o = []; walk(j["law_full_text"], "", o)
    for a, s in o: T[a] = T.get(a, "") + s
    for a, w in A[x["id"]]: ok(f"{x['name']} 第{a}条に「{w}」", w in T.get(a, ""))
print(f"{n[0]} 件中 {n[1]} 件 合っていました"); sys.exit(n[0] != n[1])
