#!/usr/bin/env bash
# 手元で画面を試す: tests/serve_local.sh ポート [demo]
# ポートは決める前に ss -ltn で空きを確かめる。常駐させない。試験が終わったら止める。
# outputs/local/（demo は outputs/local_demo/）に public の写し（リンク）と試験用の設定を置いて php -S で開く。
# 普通のほうは a/・b/・c/ の3つを同じホストに置き、2社分を置いてもログインが混ざらないこと、試す回数の上限、停止した人が止まることを並べて試せるようにする。
set -euo pipefail
cd "$(dirname "$0")/.."
port=${1:?ポート}; base=outputs/local${2:+_$2}; rm -rf "$base"
put() { mkdir -p "$1"; for f in kyokusou.php kyokusou_lib.php kyokusou_core.php kyokusou_seido.php kyokusou_print.php kyokusou-mascot.png; do ln -sf "$PWD/public/$f" "$1/$f"; done; }
if [ "${2:-}" = demo ] && [ -d demo ]; then   # 配布の zip には demo/ が無い
  put "$base"; ln -sfn "$PWD/demo/demo_seed" "$base/demo_seed"; ln -sf "$PWD/demo/index.php" "$base/index.php"; ln -sf "$PWD/demo/kyokusou_config.php" "$base/kyokusou_config.php"
  [ -f outputs/kyokusou-ogp.png ] && ln -sf "$PWD/outputs/kyokusou-ogp.png" "$base/kyokusou-ogp.png"
else
  for x in a b c; do put "$base/$x"; printf "<?php\ndefine('KY_API_TOKEN', 'testtoken-$x');\ndefine('KY_SETUP_PASS', 'setup-$x');\ndefine('KY_ORG_NAME', '試験水処理株式会社 $x');\ndefine('KY_ORG_NOTE', '貯水槽清掃の登録 見本第1号');\n" > "$base/$x/kyokusou_config.php"; done
fi
PHP_CLI_SERVER_WORKERS=8 exec php -d upload_max_filesize=16M -d post_max_size=40M -S 127.0.0.1:$port -t "$base"
