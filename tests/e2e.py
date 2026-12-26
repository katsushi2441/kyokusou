#!/usr/bin/env python3
"""画面を通しで確かめる（playwright・Pillow・/usr/bin/python3）。どちらか片方だけでもよい。
  tests/serve_local.sh 18413          （普通の置き場。同じホストに a/・b/・c/ の3つ。最初の登録の合言葉 setup-a、AI の窓口 testtoken-a）
  tests/serve_local.sh 18414 demo     （デモの置き場。見本が入る。リポジトリだけ）
  /usr/bin/python3 tests/e2e.py --plain http://127.0.0.1:18413 --demo http://127.0.0.1:18414
撮影は outputs/shots/、印刷は outputs/print/。もう一度流すときは serve_local.sh からやり直す（入れたデータと、間違いの数えが残るため）。"""
import argparse, concurrent.futures as cf, datetime, io, json, os, pathlib, re, subprocess, sys, threading, urllib.error, urllib.parse, urllib.request
from PIL import Image
from playwright.sync_api import sync_playwright

ROOT = pathlib.Path(__file__).resolve().parent.parent
ap = argparse.ArgumentParser(); ap.add_argument("--plain"); ap.add_argument("--demo"); A = ap.parse_args()
SHOTS = ROOT / "outputs" / "shots"; PRINT = ROOT / "outputs" / "print"; TMP = ROOT / "outputs" / "e2e_tmp"
for d in (SHOTS, PRINT, TMP):
    d.mkdir(parents=True, exist_ok=True)
errors, n = [], [0]
UA = "Mozilla/5.0 (X11; Linux x86_64) Chrome/130 e2e-browser"
TODAY = datetime.date.today(); D = lambda k: (TODAY + datetime.timedelta(days=k)).isoformat(); YM = TODAY.strftime("%Y-%m")


def check(what, got, want=True):
    n[0] += 1; ok = got == want
    if not ok:
        print(f"  NG  {what}: {got!r}（答え {want!r}）"); errors.append(what)


def no_overflow(page):
    return page.evaluate("""() => { const w = window.innerWidth; if (document.scrollingElement.scrollWidth > w + 1) return 'page';
        const e = [...document.querySelectorAll('body *')].find(e => !e.closest('.scroll-x,.scroll,option') && e.getBoundingClientRect().right > w + 2); return e ? e.outerHTML.slice(0, 120) : true; }""")


def whole(page):
    b = page.content(); return "</html>" in b and not re.search(r"(Warning|Notice|Deprecated|Fatal error)</b>|Uncaught", b)


def raw(url, data=None, headers=None):
    class NoRedir(urllib.request.HTTPRedirectHandler):
        def redirect_request(self, *a, **k):
            return None
    try:
        r = urllib.request.build_opener(NoRedir).open(urllib.request.Request(url, data=urllib.parse.urlencode(data).encode() if data is not None else None, headers=headers or {}), timeout=60)
    except urllib.error.HTTPError as e:
        r = e
    return r.status, r.headers, r.read().decode("utf-8", "replace")


def at_once(png, jobs):
    """同時に送る。php -S の複数の係は、受け取ったまま次の接続まで待つことがあるので、画像を開いて起こし続ける。"""
    go = threading.Event(); poke = threading.Thread(target=lambda: [urllib.request.urlopen(png, timeout=30).read() for _ in iter(lambda: go.wait(0.2), True)], daemon=True); poke.start()
    with cf.ThreadPoolExecutor(12) as ex: res = list(ex.map(lambda f: f(), jobs))
    go.set(); poke.join(); return res


def mcp(url, token, cmd, args=None):
    s, _, b = raw_json(url + "?api=mcp", {"cmd": cmd, "args": args or {}}, {"X-KYOKUSOU-Token": token} if token else {}); j = json.loads(b or "{}"); return s, j.get("result", j)


def raw_json(url, obj, h):
    try:
        r = urllib.request.urlopen(urllib.request.Request(url, data=json.dumps(obj).encode(), headers={"Content-Type": "application/json", **h}), timeout=60)
    except urllib.error.HTTPError as e:
        r = e
    return r.status, r.headers, r.read().decode()


class P:
    """1人分のブラウザ。"""
    def __init__(self, br, url, w=1200):
        self.u = url; self.c = br.new_context(viewport={"width": w, "height": 900}, user_agent=UA); self.g = self.c.new_page(); self.err = []; self.g.on("pageerror", lambda e: self.err.append(str(e))); self.g.on("dialog", lambda d: d.accept())

    def go(self, q=""):
        r = self.g.goto(self.u + q); return r.status

    def text(self):
        return self.g.inner_text("body")

    def fill(self, v):
        for k, x in v.items():
            e = self.g.locator(f'[name="{k}"]').first; t = e.evaluate("e => e.tagName + ':' + e.type")
            if t.startswith("SELECT"): e.select_option(x)
            elif t.endswith("checkbox"): e.set_checked(bool(x))
            else: e.fill(x)

    def save(self, v, btn="button[name=save]"):
        self.fill(v); self.g.click(btn); self.g.wait_for_load_state(); return self.text()

    def cookies(self):
        return "; ".join(f"{c['name']}={c['value']}" for c in self.c.cookies(self.u))

    def csrf(self):
        return self.g.locator("input[name=csrf]").first.get_attribute("value")


def login(p, name, pw):
    p.go("?p=login"); p.g.fill("#login", name); p.g.fill("#pass", pw); p.g.click("button[name=enter]"); p.g.wait_for_load_state(); return p.text()


def plain(br, base):
    U = {x: f"{base}/{x}/kyokusou.php" for x in "abc"}; o = P(br, U["a"]); O = "correct-horse-1"
    check("入る前は登録の画面", o.go("?p=clients"), 200); check("中身は出ない", "最初の人を登録する" in o.text())
    o.fill({"setup": "chigau", "name": "試験 一子", "login": "ichiko", "pass": O}); o.g.click("button[name=enter]"); check("最初の合言葉が違う", "最初の登録の合言葉が違います" in o.text())
    o.fill({"setup": "setup-a", "pass": "短い"}); o.g.click("button[name=enter]"); check("短い合言葉を断る", "10 文字以上" in o.text())
    o.fill({"setup": "setup-a", "pass": O}); o.g.click("button[name=enter]"); check("登録して入る", "最初の人を登録しました" in o.text())
    o.go("?p=client_edit"); t = o.save({"name": ""}); check("名前が空なら断る", "お客様の名前を入れて" in t)
    t = o.save({"name": "試験温泉", "kana": "しけん", "kind": "ryokan", "tel": "090-SECRET", "note": "社内だけのメモ", "contract_to": "2026-02-30"}); check("暦に無い日を断る・入れた中身は残る", ("暦に無い" in t, o.g.input_value("#f_name")), (True, "試験温泉")); t = o.save({"contract_to": "令和9年3月31日"}); check("お客様", "2027-03-31" in t)
    o.go("?p=site_edit&client=1"); t = o.save({"name": "試験旅館", "kind": "ryokan", "times": "2", "guide": "<b>北側</b>で測る", "note": "社内だけのメモS", "health": "試験保健所", "health_tel": "000-119"}); check("条例が未確認と出る", "条例の基準は、まだ「未確認」" in t); check("文字がタグにならない", "<b>北側</b>で測る" in t); o.go("?p=site_edit&client=1"); o.save({"name": "ほかの施設"})
    o.go("?p=tub_edit&site=1"); t = o.save({"name": "男湯", "kind": "tub", "way": "keep", "disinfect": "free", "has_level": 1, "note": "社内だけのメモT"}); check("設備・検査は未確認", ("男湯" in t, "未確認" in t, "水位計配管の消毒" in t), (True, True, True)); o.go("?p=tub_edit&site=1"); o.save({"name": "貯湯槽", "kind": "tank"}); o.go("?p=tub_edit&site=2"); o.save({"name": "ひみつの湯", "kind": "tub", "way": "none", "disinfect": "free"})
    o.go("?p=tub_edit&id=1"); t = o.save({"plan[gyaku]": "d3"}); check("間隔を変えられる", "3日に1回" in t)
    # 使う人
    for a in (("jiro", "試験 二郎", "field", ""), ("mitsuha", "試験 三葉", "site", "1")):
        o.go("?p=user_edit"); v = {"name": a[1], "login": a[0], "role": a[2], "pass": "field-pass-123"}; v.update({"site_id": a[3]} if a[3] else {}); o.fill(v); o.g.click("form[method=post] button.btn"); o.g.wait_for_load_state(); check(f"人を足す {a[0]}", a[1] in o.text())
    o.go("?p=user_edit"); o.fill({"name": "x", "login": "yotsuha", "role": "site", "pass": "field-pass-123"}); o.g.click("form[method=post] button.btn"); check("施設の人に施設が要る", "見てよい施設を1つ" in o.text())
    f = P(br, U["a"]); s = P(br, U["a"], 390); check("巡回の担当が入る", "二郎" in login(f, "jiro", "field-pass-123")); check("施設の人が入る・きょうの記録が開く", "きょうの記録" in login(s, "mitsuha", "field-pass-123"))
    # 施設の人：自分の施設だけ
    check("ほかの施設が出ない", "ひみつの湯" in s.text() or "ほかの施設" in s.text(), False); s.go("?p=sites"); check("施設の画面は自分の施設", ("試験旅館" in s.text(), "社内だけ" in s.text(), "SECRET" in s.text()), (True, False, False))
    for q in ("?p=site&id=2", "?p=tub&id=3", "?p=print&f=tub&id=1", "?p=clients", "?p=client&id=1", "?p=report&site=1", "?p=csv&t=meas", "?p=users", "?p=settings", "?p=logs", "?p=import", "?p=due", "?p=test_edit&tub=1", "?p=act_edit&site=1", "?p=tub_edit&id=1", "?p=site_edit&id=1", "?p=print&f=report&site=1&ym=" + YM):
        check(f"施設の人は開けない {q}", s.go(q) in (403, 404))
    s.go("?p=day&site=2"); check("番号を変えても、自分の施設が開く", ("試験旅館" in s.text(), "ひみつの湯" in s.text()), (True, False)); s.go("?p=print&f=sheet&site=2&ym=" + YM); check("記録表も自分の施設", ("試験旅館" in s.text(), "ほかの施設" in s.text()), (True, False)); s.go(); tk = s.csrf()
    st, _, b = raw(U["a"] + "?p=day&site=2", {"csrf": tk, "at": "00:01", "m[3][cl]": "0.6"}, {"Cookie": s.cookies(), "User-Agent": UA}); check("ほかの施設の設備へは送れない", "1つ以上" in b); check("巡回の担当は、お客様を開けない", f.go("?p=clients"), 403)
    # 記録
    s.go(); s.fill({"at": "00:01", "m[1][cl]": "0.2", "m[1][temp]": "41"}); s.g.click("form[data-once] button.btn"); s.g.wait_for_load_state(); t = s.text(); check("外れた値は「したこと」が要る・値は残る", ("「したこと」を書いて" in t, "保存していません" in t, s.g.input_value("#m1cl")), (True, True, "0.2")); check("書く所が開いている", s.g.locator("#m1act").is_visible())
    s.fill({"m[1][act]": "注入量を上げた", "m[2][temp]": "61", "j[1][netto]": 1}); s.g.click("form[data-once] button.btn"); s.g.wait_for_load_state(); t = s.text(); check("保存・外れた数を言う", ("測定 2・作業 1" in t, "1 つあります" in t, "下回った" in t), (True, True, True)); s.go("?p=acts"); check("対応に入る", "残留塩素が低い" in s.text())
    s.go(); s.fill({"at": "00:02", "m[1][cl]": "0.6"}); tk = s.csrf(); once = s.g.locator("input[name=once]").get_attribute("value"); h = {"Cookie": s.cookies(), "User-Agent": UA}; post = {"csrf": tk, "once": once, "at": "00:02", "m[1][cl]": "0.6"}
    rs = at_once(base + "/a/kyokusou-mascot.png", [lambda: raw(U["a"] + "?p=day&site=1", post, h)[0]] * 5)
    check("同時に5回送っても", rs, [302] * 5); o.go("?p=tub&id=1"); check("入るのは1回", o.text().count("0.6mg/L"), 1); check("合言葉の印が無い送信を断る", raw(U["a"] + "?p=day&site=1", {"at": "00:03", "m[1][cl]": "0.6"}, h)[0], 400)
    check("7日より前は事務だけ", ("事務の人が入れます" in (s.go("?p=day&d=" + D(-20)), s.text())[1])); o.go("?p=day&site=1&d=" + D(-20)); o.fill({"at": "9:00", "m[1][cl]": "0.7"}); o.g.click("form[data-once] button.btn"); o.g.wait_for_load_state(); check("事務は前の日も入れられる", "保存しました" in o.text())
    o.go("?p=day&site=1&d=" + D(-3)); o.g.click("button[name=off]"); o.g.wait_for_load_state(); check("休業日", "休み" in o.text())
    # 直し
    s.go("?p=meas_edit&id=1"); check("自分の記録は直せる・消すボタンは無い", (s.g.locator("#cl").count(), s.g.locator("button[name=del]").count()), (1, 0)); s.g.click("button[name=save]"); check("理由が要る", "理由を入れて" in s.text()); st, _, b = raw(U["a"] + "?p=meas_edit&id=1", {"csrf": s.csrf(), "del": "1", "reason": "x"}, h); check("施設の人は消せない", "事務の人だけ" in b); s.fill({"cl": "0.5", "reason": "打ちまちがい"}); s.g.click("button[name=save]"); s.g.wait_for_load_state(); check("直せる", "前の中身も残っています" in s.text()); o.go("?p=logs"); check("直した記録に前の値と理由", ("cl=0.2" in o.text(), "打ちまちがい" in o.text()), (True, True)); check("担当は、ほかの人の記録を直せない", f.go("?p=meas_edit&id=1"), 403)
    # 検査と対応
    f.go("?p=test_edit&tub=1"); check("浴槽に pH の欄は出ない", f.g.locator("#f_ph").count(), 0); t = f.save({"state": "done", "sampled_on": D(-20), "reported_on": D(-10), "lab": "試験検査所", "legi": "det", "legi_n": "40", "coli": "nd", "memo": "社内だけの検査メモ"}); check("検出で対応を足す", "保健所に連絡し" in t)
    s.go("?p=test&id=1"); check("施設の人は結果を見られる・メモは出ない", ("40cfu/100mL" in s.text(), "社内だけ" in s.text()), (True, False)); f.go("?p=acts"); check("連絡の記録が無いと言う", "保健所に連絡した記録なし" in f.text()); aid = ky_id(f, "a:has-text('レジオネラ属菌の検出')"); f.go(f"?p=act_edit&id={aid}"); t = f.save({"state": "done", "done_on": D(0), "cause": "配管", "result": "消毒"}); check("保健所の記録が無いと終われない", "保健所に連絡した日と、保健所の指示" in t)
    t = f.save({"state": "open", "done_on": "", "health_on": D(-9), "health_say": "止めて消毒", "step[tel]": 1}); check("途中まで保存", ("対応中" in t, D(0) in t), (True, True)); f.go(f"?p=act_edit&id={aid}"); t = f.save({"state": "done", "done_on": D(0)}); check("再検査が無いと終われない", "再検査で、不検出を確かめた記録" in t); f.go("?p=test_edit&tub=1"); f.save({"sampled_on": D(-5), "reported_on": D(-1), "legi": "nd", "coli": "nd", "turb": "0.5", "toc": "1"}); f.go(f"?p=act_edit&id={aid}"); t = f.save({"state": "done", "done_on": D(0)}); check("不検出のあとで終われる", "終わった" in t); f.go("?p=test_edit&id=1"); t = f.save({"legi_n": "50"}); check("結果を直すには理由", "直した理由" in t); check("消せるのは事務だけ", f.g.locator("button[name=del]").count(), 0)
    f.go("?p=act_edit&site=1&kind=patient"); t = f.save({"kind": "patient", "what": "入浴した人が受診した"}); check("患者の発生は、直ちに通報と出る", "直ちに通報して" in t); s.go(); check("施設の人の画面に赤い帯", "消毒剤を入れない" in s.text()); s.fill({"at": "00:05", "j[1][netto]": 0} if s.g.locator('[name="j[1][netto]"]').count() else {"at": "00:05"}); s.g.locator("details:has-text('期限がまだ先の作業') summary, details:has-text('期限がまだ先の作業')").first.click() if s.g.locator("details:has-text('期限がまだ先の作業')").count() else None; s.g.locator('[name="j[1][kansui]"]').check(force=True); s.g.click("form[data-once] button.btn"); s.g.wait_for_load_state(); check("換水を止める", "してはいけない作業" in s.text()); check("ラベルで選べる", s.g.locator("input[name=order_ok]").count(), 1)
    # 写真
    im = io.BytesIO(); ex = Image.Exif(); ex[0x010F] = "SecretCam"; g = ex.get_ifd(0x8825); g[1] = "N"; g[2] = (35.0, 1.0, 1.0); Image.new("RGB", (2400, 1200), "teal").save(im, "JPEG", exif=ex); (TMP / "p.jpg").write_bytes(im.getvalue()); (TMP / "x.php.jpg").write_bytes(b"<?php echo 1;"); (TMP / "s.pdf").write_bytes(b"%PDF-1.4 x")
    f.go("?p=tub&id=1"); f.g.set_input_files('input[name="photo[]"]', str(TMP / "p.jpg")); f.g.wait_for_function("!document.querySelector('form[enctype] button').disabled"); f.fill({"cap": "採水する所"}); f.g.click("form[enctype] button.btn"); f.g.wait_for_load_state(); check("写真が付く", "ファイルを置きました" in f.text()); src = f.g.locator(".photos img").first.get_attribute("src"); r = f.c.request.get(urllib.parse.urljoin(U["a"], src)); b = r.body(); i = Image.open(io.BytesIO(b)); check("小さくして、位置と機種の情報を落とす", (max(i.size), b"SecretCam" in b, len(i.getexif())), (1600, False, 0)); f.g.set_input_files('input[name="photo[]"]', str(TMP / "x.php.jpg")); f.g.wait_for_timeout(500); f.g.click("form[enctype] button.btn"); f.g.wait_for_load_state(); check("写真でないものを断る", "JPEG か PNG" in f.text()); check("施設の人も見られる", s.c.request.get(urllib.parse.urljoin(U["a"], src)).status, 200)
    f.go("?p=site&id=2"); f.g.set_input_files('input[name="photo[]"]', str(TMP / "s.pdf")); f.g.wait_for_timeout(300); f.g.click("form[enctype] button.btn"); f.g.wait_for_load_state(); check("施設には PDF を置ける", "document" in (f.g.locator(".photos a.pdf").first.get_attribute("href") or "") or f.g.locator(".photos a.pdf").count() == 1); check("ほかの施設のファイルは開けない", s.c.request.get(urllib.parse.urljoin(U["a"], f.g.locator(".photos a.pdf").first.get_attribute("href"))).status, 404); check("入っていない人はファイルを開けない", "ログイン" in raw(urllib.parse.urljoin(U["a"], src))[2])
    # 報告書・CSV・取り込み
    o.go("?p=report&site=1&ym=" + YM); o.fill({"comment": "お湯は安全です"}); o.g.locator("form:has(#sent_on) button.btn").click(); check("約束の言葉を止める", "約束と受け取られる言葉" in o.text()); o.fill({"comment": "範囲を下回った日がありました", "sent_on": D(0)}); o.g.locator("form:has(#sent_on) button.btn").click(); o.g.wait_for_load_state(); check("まとめを保存", "保存しました" in o.text()); o.go("?p=print&f=report&site=1&ym=" + YM); t = o.text(); check("報告書", ("範囲を下回った日がありました" in t, "まだ確かめていません" in t, "社内だけ" in t, "SECRET" in t, "患者・疑いの発生" in t), (True, True, False, False, True)); o.g.pdf(path=str(PRINT / "report.pdf"))
    r = o.c.request.get(U["a"] + "?p=csv&t=meas"); check("CSV", (r.status, r.text().startswith("\ufeff"), "注入量を上げた" in r.text()), (200, True, True)); (TMP / "m.csv").write_text("施設,設備,日,時刻,残留塩素(mg/L),温度(℃),pH,したこと,ひとこと,測った人\n試験旅館,男湯," + D(-15) + ",9:00,0.6,41,,,,紙\n試験旅館,男湯," + D(-15) + ",20:00,x,41,,,,紙\n"); o.go("?p=import"); o.g.locator("form:has(input[value=meas]) input[type=file]").set_input_files(str(TMP / "m.csv")); o.g.locator("form:has(input[value=meas]) button").click(); o.g.wait_for_load_state(); check("取り込みの誤りを行で言う", ("3行目" in o.text(), "1行も入れていません" in o.text()), (True, True)); (TMP / "m.csv").write_text((TMP / "m.csv").read_text().replace(",x,", ",0.7,")); o.g.locator("form:has(input[value=meas]) input[type=file]").set_input_files(str(TMP / "m.csv")); o.g.locator("form:has(input[value=meas]) button").click(); o.g.wait_for_load_state(); check("取り込み", "2 行を入れました" in o.text())
    # AI の窓口
    check("合言葉なし", mcp(U["a"], "", "summary")[0], 401); check("違う合言葉", mcp(U["a"], "testtoken-b", "summary")[0], 401); st, r = mcp(U["a"], "testtoken-a", "summary"); check("概要", (st, r["sites"], r["ordinance_not_checked"]), (200, 2, 2)); st, r = mcp(U["a"], "testtoken-a", "draft_test", {"tub_id": 3, "sampled_on": D(-2), "reported_on": D(-1), "legi": "nd", "by": "試験の AI"}); check("下書き", st, 200); o.go(); check("ホームに下書き", "試験の AI" in o.text()); o.go(f"?p=test_edit&id={r['draft_id']}"); t = o.save({}); check("人が確かめて記録になる", "確かめて、記録にしました" in t); check("GET は受けない", raw(U["a"] + "?api=mcp")[0], 405)
    env = {**os.environ, "KYOKUSOU_URL": U["a"], "KYOKUSOU_TOKEN": "testtoken-a"}; q = [{"jsonrpc": "2.0", "id": 1, "method": "initialize", "params": {}}, {"jsonrpc": "2.0", "method": "notifications/initialized"}, {"jsonrpc": "2.0", "id": 2, "method": "tools/list"}, {"jsonrpc": "2.0", "id": 3, "method": "tools/call", "params": {"name": "ky_tubs", "arguments": {"site_id": 1}}}, {"jsonrpc": "2.0", "id": 4, "method": "tools/call", "params": {"name": "ky_delete", "arguments": {}}}]
    out = subprocess.run(["php", str(ROOT / "public/kyokusou_mcp.php")], input="\n".join(map(json.dumps, q)) + "\n", capture_output=True, text=True, env=env, timeout=60).stdout; L = {x["id"]: x for x in map(json.loads, out.splitlines())}; check("MCP の道すじ", (len(L), len(L[2]["result"]["tools"]), "男湯" in L[3]["result"]["content"][0]["text"], L[4]["result"]["isError"]), (4, 11, True, True)); check("https でない外の宛先を断る", subprocess.run(["php", str(ROOT / "public/kyokusou_mcp.php")], input="", capture_output=True, text=True, env={**env, "KYOKUSOU_URL": "http://example.com/x"}).returncode, 1)
    # ログインが混ざらない・停止・試す回数
    b2 = P(br, U["b"]); b2.go(); b2.fill({"setup": "setup-b", "name": "b の人", "login": "ichiko", "pass": O}); b2.g.click("button[name=enter]"); check("b で登録", "b の人" in b2.text()); ck = o.cookies(); x = raw(U["b"] + "?p=clients", None, {"Cookie": "; ".join(re.sub(r"^kyokusou_\w+", b2.cookies().split("=")[0], c) for c in ck.split("; ")), "User-Agent": UA}); check("a の印で b に入れない", "お客様を足す" in x[2], False)
    o.go("?p=user_edit&id=2"); o.g.uncheck("input[name=active]"); o.g.click("form[method=post] button.btn"); o.g.wait_for_load_state(); f.go("?p=sites"); check("停止した人は、開いたままでも止まる", "入るときの名前" in f.text()); o.go("?p=user_edit&id=1"); o.g.uncheck("input[name=active]"); o.g.click("form[method=post] button.btn"); check("最後の事務の人は停止できない", "ほかにいません" in o.text()); o.go("?p=user_edit&id=3"); o.fill({"site_id": "2"}); o.g.click("form[method=post] button.btn"); o.g.wait_for_load_state(); s.go(); check("見てよい施設を変えると、入り直し", "入るときの名前" in s.text())
    r = login(s, "mitsuha", "field-pass-123"); check("変えたあとの施設だけ", ("ひみつの湯" in r, "男湯" in r), (True, False)); c = P(br, U["c"]); c.go(); c.fill({"setup": "setup-c", "name": "c", "login": "cc", "pass": O}); c.g.click("button[name=enter]"); c.g.wait_for_load_state()
    # 使用を止める・戻す（設備の状態と、対応の記録の両方）
    o.go("?p=tub_edit&site=2"); v = {"name": "止める湯", "kind": "tub", "way": "keep", "disinfect": "free", "state": "stop"}; t = o.save(v); check("止めた日が要る", "日を入れて" in t); t = o.save({"state_on": D(-10)}); tid = re.search(r"id=(\d+)", o.g.url).group(1); check("止めている・再開の前に確かめること", (f"止めている（{D(-10)} から）" in t, "再開の前に確かめること" in t, "生物膜を除く" in t, "不検出" in t), (True, True, True, False))
    due = lambda: (o.go("?p=due"), o.g.locator(".card:has(h2:has-text('期限を過ぎた')), .card:has(h2:has-text('近い')), .card:has(h2:has-text('未確認'))").all_inner_texts())[1]; check("期限の一覧に入れず、分けて出す", (any("止める湯" in x for x in due()), "止める湯" in o.g.locator(".card:has(h2:has-text('止めている設備'))").inner_text()), (False, True)); check("CSV", re.search(r"止める湯.*止めている", o.c.request.get(U["a"] + "?p=csv&t=due").text()) is not None)
    s.go(); check("施設の人の画面で、止めている設備を分ける", (s.g.locator("#stopped summary").first.is_visible(), s.g.locator(f"#m{tid}cl").is_visible()), (True, False)); s.g.locator("#stopped summary").first.click(); check("開くと記録できる", s.g.locator(f"#m{tid}cl").is_visible()); s.g.locator(f'[name="j[{tid}][haikan]"]').check(); s.fill({"at": "00:06"}); s.g.click("form[data-once] button.btn"); s.g.wait_for_load_state(); check("止めている間の消毒が入る", "作業 1" in s.text()); check("幅390で崩れない", no_overflow(s.g)); s.go(f"?p=tub&id={tid}"); check("消毒の記録が出る", f"{D(0)}　ろ過器・循環配管" in s.text())
    o.go(f"?p=tub_edit&id={tid}"); t = o.save({"state": "use"}); check("戻すときは始めた日が要る", "使用を始めた日を入れて" in t); t = o.save({"state": "use", "back_on": D(-2)}); check("戻すと、止めた間のことを確かめるよう出す", (f"{D(-10)} から止め、{D(-2)} に使用を始めた" in t, "止めていた間のことを確かめた" in t, "期限を過ぎ" in t or "過ぎたもの" in t), (True, True, True)); check("期限の画面にも出る", (due(), "使用を始めた設備で確かめること（1）" in o.text())[1]); o.go(); check("ホームにも出る", "使用を始めた設備の、止めていた間のこと" in o.text())
    s.go(f"?p=tub&id={tid}"); check("施設の人には、確かめたのボタンが無い", s.g.locator("button[name=back_ok]").count(), 0); s.go("?p=day"); check("施設の人は送れない", raw(U["a"] + f"?p=tub&id={tid}", {"csrf": s.csrf(), "back_ok": "1"}, {"Cookie": s.cookies(), "User-Agent": UA})[0], 403); o.go(f"?p=tub&id={tid}"); o.g.click("button[name=back_ok]"); o.g.wait_for_load_state(); check("確かめた記録が残り、知らせが消える", ("まで止めていた間のことを" in o.text(), o.g.locator("button[name=back_ok]").count()), (True, 0))
    o.go(f"?p=act_edit&site=2&tub={tid}&kind=other"); t = o.save({"kind": "other", "what": "ポンプの故障", "stop_on": D(-1), "tub_id": tid}); aid = re.search(r"id=(\d+)", o.g.url).group(1); o.go(f"?p=tub&id={tid}"); check("対応で止めても、止めていると出る", (f"止めている（{D(-1)} から）" in o.text(), o.g.locator("a:has-text('もとの対応を開く')").count()), (True, 1)); check("対応で止めても、期限に入れない", any("止める湯" in x for x in due()), False); st, r = mcp(U["a"], "testtoken-a", "due", {"site_id": 2}); check("AI の窓口でも分ける", ([x["tub"] for x in r["stopped"]], any(x["tub"] == "止める湯" for x in r["due"])), (["止める湯"], False))
    o.go(f"?p=act_edit&id={aid}"); t = o.save({"state": "done", "done_on": D(0), "cause": "故障", "result": "直した"}); check("始めた日が無いと終えられない", "使用を始めた日がまだ" in t); t = o.save({"reopen_on": D(0)}); check("終えられる", "終わった" in t); o.go(f"?p=tub&id={tid}"); check("対応で始めても、確かめるよう出す", f"{D(-1)} から止め、{D(0)} に使用を始めた" in o.text())
    rs = at_once(base + "/a/kyokusou-mascot.png", [lambda i=i: raw(U["c"] + "?p=login", {"enter": "1", "login": "cc", "pass": "x%d" % i}, {"User-Agent": UA})[0] for i in range(24)])
    check("合言葉を試すのは10回まで", (sum(x == 200 for x in rs), sum(x == 429 for x in rs)), (10, 14)); check("入っていない人の送信は保存しない", raw(U["a"] + "?p=client_edit", {"name": "x"}, {"User-Agent": UA})[0], 401)
    for y in (o, f, s, b2): check("画面の中のエラー", y.err, [])


def ky_id(p, sel):
    return re.search(r"id=(\d+)", p.g.locator(sel).first.get_attribute("href")).group(1)


def demo(br, base):
    U = base + "/kyokusou.php"; pm = (TODAY - datetime.timedelta(days=28)).strftime("%Y-%m"); pages = {"home": "", "clients": "?p=clients", "client": "?p=client&id=1", "client_edit": "?p=client_edit&id=1", "sites": "?p=sites", "site": "?p=site&id=1", "site2": "?p=site&id=2", "site3": "?p=site&id=3", "site_edit": "?p=site_edit&id=1", "day": "?p=day&site=1", "day2": "?p=day&site=2", "tub": "?p=tub&id=3", "tub_tank": "?p=tub&id=6", "tub_stop": "?p=tub&id=9", "tub_stop2": "?p=tub&id=14", "tub_back": "?p=tub&id=12", "p_tub_stop": "?p=print&f=tub&id=9", "day3": "?p=day&site=3", "tub_edit": "?p=tub_edit&id=2", "tests": "?p=tests", "test": "?p=test&id=8", "test_edit": "?p=test_edit&id=8", "acts": "?p=acts&all=1", "act": "?p=act&id=1", "act_edit": "?p=act_edit&id=3", "act_new": "?p=act_edit", "meas_edit": "?p=meas_edit&id=1", "job_edit": "?p=job_edit&id=1", "due": "?p=due", "report": f"?p=report&site=1&ym={pm}", "rules": "?p=rules", "import": "?p=import", "settings": "?p=settings", "logs": "?p=logs", "users": "?p=users", "p_report": f"?p=print&f=report&site=1&ym={pm}", "p_report2": f"?p=print&f=report&site=2&ym={YM}", "p_sheet": f"?p=print&f=sheet&site=1&ym={pm}", "p_tub": "?p=print&f=tub&id=3", "p_blank": "?p=print&f=blank&site=1"}
    for w, tag in ((1200, "pc"), (390, "sp")):
        p = P(br, U, w)
        for role in ("office", "field", "site"):
            p.go(); p.g.click(f"button[name=role][value={role}]") if role != "office" else None
            for k, q in pages.items():
                st = p.go(q); 
                if role == "office": check(f"{tag} {k} 開く", st, 200)
                check(f"{tag} {role} {k} 崩れない・知らせが無い", (whole(p.g), no_overflow(p.g)), (True, True)); 
                if st == 200: p.g.screenshot(path=str(SHOTS / f"{role}_{k}_{tag}.png"), full_page=True)
            if role == "site": p.go("?p=sites"); check("施設の人に契約と電話が出ない", any(x in p.text() for x in ("000-1111", "000-2222", "くらげの湯", "見本苑")), False)
        check("画面の中のエラー", p.err, [])
        if tag == "pc":
            for k in ("p_report", "p_report2", "p_sheet", "p_tub", "p_blank"): p.go(); p.g.click("button[name=role][value=office]") if p.g.locator("button[name=role][value=office]").count() else None; p.go(pages[k]); p.g.pdf(path=str(PRINT / f"{k}.pdf"), prefer_css_page_size=True)
        r = p.g.goto(base + "/"); check(f"{tag} 説明の頁", (r.status, whole(p.g), no_overflow(p.g)), (200, True, True)); p.g.screenshot(path=str(SHOTS / f"lp_{tag}.png"), full_page=True); check("検索に出す", "noindex" in p.g.content(), False)
    for q in ("?p=user_edit", "?p=password", "?p=logout"): check(f"デモで人を変えない {q}", p.go(q), 404)
    check("デモの窓口は閉じている", mcp(U, "x", "summary")[0], 404); q = P(br, U); q.go("?p=client_edit"); q.save({"name": "わたしだけの会社"}); q2 = P(br, U); q2.go("?p=clients"); check("訪問者ごとに別のデータ", "わたしだけの会社" in q2.text(), False); s, h, b = raw(U, None, {"User-Agent": "Googlebot/2.1"}); check("検索の巡回にも開く・印を渡さない", (s, "ky_d=" in str(h)), (200, False))


with sync_playwright() as pw:
    br = pw.chromium.launch()
    if A.plain: plain(br, A.plain.rstrip("/"))
    if A.demo: demo(br, A.demo.rstrip("/"))
    br.close()
print(f"{n[0]} 件中 {n[0] - len(errors)} 件 通りました"); sys.exit(1 if errors else 0)
