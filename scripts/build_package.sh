#!/usr/bin/env bash
# 配布用の zip を作る。合言葉・データ・デモの設定と見本は入れない。
set -euo pipefail
cd "$(dirname "$0")/.."
out=outputs/kurage-yokusou.zip; tmp=$(mktemp -d); trap 'rm -rf "$tmp"' EXIT; d="$tmp/kurage-yokusou"
mkdir -p "$d/public" "$d/docs" "$d/tests" "$d/scripts" "$d/data"
cp public/kyokusou.php public/kyokusou_lib.php public/kyokusou_core.php public/kyokusou_seido.php public/kyokusou_print.php public/kyokusou_mcp.php public/kyokusou_config.php.example public/kyokusou-mascot.png public/.htaccess "$d/public/"
cp README.md LICENSE "$d/"; cp data/NOTICE.md "$d/data/"; cp docs/01_setup.md docs/02_ai_mcp.md docs/03_sources.md "$d/docs/"
cp tests/logic_cli.php tests/verify_sources.py tests/serve_local.sh tests/e2e.py "$d/tests/"
cp scripts/write_sources.py "$d/scripts/"
for f in "$d"/public/*.php; do php -l "$f" >/dev/null; done
if find "$d" \( -name '*.sqlite*' -o -name 'kyokusou_config.php' -o -name 'kyokusou_data' -o -name 'demo_seed' -o -name '.env*' -o -name '__pycache__' \) | grep -q .; then echo "設定かデータが混ざった。止める" >&2; exit 1; fi
if grep -rqE "sk-[A-Za-z0-9]{20}|KY_(API_TOKEN|SETUP_PASS)', *'[^'\$（]{12,}|/home/[a-z]+/|192\.168\." "$d"; then echo "鍵か社内の場所らしい文字がある。止める" >&2; exit 1; fi
for p in $(sed -n '/^## 中身/,/^## 試験/p' README.md | grep -oE '^\| `[^`]+`' | tr -d '|` '); do [ -e "$d/$p" ] || { echo "README の $p が zip に無い。止める" >&2; exit 1; }; done
rm -f "$out"; (cd "$tmp" && zip -qrX - kurage-yokusou) > "$out"; unzip -l "$out"
