#!/usr/bin/env python3
"""デモの OGP 画像（1200×630）を作る: /usr/bin/python3 scripts/make_ogp.py → outputs/kyokusou-ogp.png
看板は検索の言葉（浴槽の水質管理）をいちばん大きく。マスコットは public/kyokusou-mascot.png をそのまま（変形させない）。"""
import base64, pathlib
from playwright.sync_api import sync_playwright
ROOT = pathlib.Path(__file__).resolve().parent.parent
m = base64.b64encode((ROOT / "public" / "kyokusou-mascot.png").read_bytes()).decode()
html = f"""<!doctype html><html lang="ja"><meta charset="utf-8"><style>
body{{margin:0;width:1200px;height:630px;background:#f4fafb;font-family:"Noto Sans CJK JP","Noto Sans JP",sans-serif;color:#1b2329}}
.w{{position:absolute;inset:0;padding:60px 70px;border-top:18px solid #1f7a8c}}
.k{{font-size:128px;font-weight:900;line-height:1.1;color:#0f5566;letter-spacing:.02em}}
.s{{font-size:44px;font-weight:800;margin-top:22px;line-height:1.45}}
.t{{font-size:30px;font-weight:700;margin-top:14px;color:#3d4f5b}}
.b{{position:absolute;left:70px;bottom:44px;font-size:34px;font-weight:900;display:flex;flex-direction:column;gap:6px}}
.b small{{font-size:24px;font-weight:700;color:#55626c}}
img{{position:absolute;right:70px;bottom:48px;height:240px;width:auto}}
</style><div class="w"><div class="k">浴槽の水質管理</div><div class="s">旅館・銭湯・介護施設の<br>残留塩素と水質検査の記録システム</div>
<div class="t">レジオネラ属菌の検査の期限・配管の消毒の記録<br>毎日の測定から月の報告書まで</div>
<div class="b">Kurage 浴槽水質台帳<small>株式会社エクスブリッジ</small></div><img src="data:image/png;base64,{m}" alt=""></div></html>"""
with sync_playwright() as p:
    b = p.chromium.launch(); pg = b.new_page(viewport={"width": 1200, "height": 630}); pg.set_content(html)
    (ROOT / "outputs").mkdir(exist_ok=True); pg.screenshot(path=str(ROOT / "outputs" / "kyokusou-ogp.png")); b.close()
print(ROOT / "outputs" / "kyokusou-ogp.png")
