#!/usr/bin/env python3
"""public/kyokusou_seido.php の決まり・法令の版・出どころを docs/03_sources.md に書き出す: /usr/bin/python3 scripts/write_sources.py"""
import json
import pathlib
import subprocess

R = pathlib.Path(__file__).resolve().parent.parent
S = json.loads(subprocess.run(["php", "-r", f"require '{R}/public/kyokusou_seido.php'; echo json_encode(array('d' => KY_CHECKED_ON, 'r' => ky_rule_rows(), 'a' => ky_ask_rows(), 'l' => ky_laws(), 's' => ky_sources(), 'i' => array_values(array_map(fn($x) => array('t' => $x['t'], 'd' => $x['d'], 'b' => $x['b']), ky_tasks())), 'e' => ky_every(), 'loc' => ky_local_rows(), 'q' => array(ky_items('tub'), ky_items('genyu'))));"], capture_output=True, text=True, check=True).stdout)
o = [f"# 法令・指針の出どころ\n\n確かめた日: {S['d']}。画面の「決まりと出どころ」と同じ中身です（`scripts/write_sources.py` で `public/kyokusou_seido.php` から書き出し）。\n\n## 決まり\n"]
o += [f"- **{t}**：{x}（{b}）" for t, x, b in S["r"]]
o += ["\n## この台帳では決められないこと（確かめる先）\n"] + [f"- {a} → {b}" for a, b in S["a"]]
o += ["\n## 作業の目安の間隔\n"] + [f"- {x['t']}：{S['e'][x['d']][0] if x['d'] else '数なし（施設で決める）'}（{x['b']}）" for x in S["i"]]
o += ["\n## 水質の基準\n"] + [f"- {n}・{x['t']}：{x['s']}" for n, q in zip(("浴槽水", "原湯・上がり用湯など"), S["q"]) for x in q.values()]
o += ["\n## 自治体の例（公表ページ）\n"] + [f"- [{a}]({u})：{x}" for a, x, u in S["loc"]]
o += ["\n## 法令の版（e-Gov 法令API v2）\n"] + [f"- [{x['name']}](https://laws.e-gov.go.jp/law/{x['id']})（{x['num']}）`{x['ver']}`" for x in S["l"]]
o += ["\n## 指針・公表物\n"] + [f"- [{t}]({u})" for t, u in S["s"]]
(R / "docs" / "03_sources.md").write_text("\n".join(o) + "\n", encoding="utf-8")
print("ok")
