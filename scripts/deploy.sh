#!/usr/bin/env bash
# =====================================================================
#  MEDFIX+ · deploy บนเซิร์ฟเวอร์ (2.12.0)
#  ใช้:  cd /var/www/medfixplus && sudo bash scripts/deploy.sh
#        (2.15.13: ต้องรันด้วย sudo — .git ของเซิร์ฟเวอร์เป็นของ root และสคริปต์ต้อง chown storage + reload php-fpm)
#
#  ทำตามลำดับ หยุดทันทีถ้าขั้นไหนพัง:
#   1) ตรวจว่าไม่มีไฟล์ที่ถูกแก้ค้างบนเซิร์ฟเวอร์
#   2) สำรองฐานข้อมูล (ต้องได้ไฟล์ .zip ใหม่จริง ไม่งั้นหยุด)
#   3) git pull (fast-forward เท่านั้น)
#   4) composer install — เฉพาะเมื่อ composer.lock เปลี่ยน
#   5) migrate --force — เฉพาะเมื่อมีไฟล์ migration ใหม่
#   6) ล้าง cache ของ view / route / config
#   7) คืนสิทธิ์ไฟล์ storage, bootstrap/cache ให้เจ้าของเดิม (web server)
#   8) บันทึกเวอร์ชันที่ deploy + เปิดหน้า login จริงตรวจว่าเวอร์ชันตรงและไฟล์ CSS โหลดได้
#
#  สคริปต์ไม่อ่าน/ไม่แสดงค่าลับใน .env
# =====================================================================
set -Eeuo pipefail

# git pull อาจแก้ไฟล์นี้ระหว่างรัน → รันจากสำเนาชั่วคราวเสมอ
if [ -z "${MF_DEPLOY_COPY:-}" ]; then
    tmp="$(mktemp /tmp/medfix-deploy.XXXXXX.sh)"
    cp "$0" "$tmp"
    MF_DEPLOY_COPY=1 MF_DEPLOY_DIR="$(cd "$(dirname "$0")/.." && pwd)" exec bash "$tmp" "$@"
fi
trap 'rm -f "$0"' EXIT

APP_DIR="${MF_DEPLOY_DIR}"
cd "$APP_DIR"

step() { printf '\n\033[1;36m== %s\033[0m\n' "$1"; }
ok()   { printf '\033[32m  ✓ %s\033[0m\n' "$1"; }
warn() { printf '\033[33m  ! %s\033[0m\n' "$1"; }
fail() { printf '\033[31m  ✗ %s\033[0m\n' "$1"; exit 1; }
on_error() {
    printf '\n\033[31m✗ deploy หยุดที่บรรทัด %s — ยังไม่ได้ทำขั้นถัดไป\033[0m\n' "$1"
    [ -n "${BEFORE:-}" ] && printf '  ถ้าต้องการย้อนโค้ด: git reset --hard %s && php artisan view:clear\n' "$BEFORE"
    [ -n "${BACKUP:-}" ] && printf '  ไฟล์สำรองฐานข้อมูลก่อน deploy: %s\n' "$BACKUP"
}
trap 'on_error $LINENO' ERR

[ -f artisan ] || fail "ไม่พบ artisan ใน $APP_DIR"
# 2.15.13: รันโดยไม่ใช้ sudo จะพังกลางทาง (git fetch เขียน .git/FETCH_HEAD ไม่ได้, chown/reload ไม่ได้) → หยุดตั้งแต่ต้น
[ "$(id -u)" -eq 0 ] || fail "ต้องรันด้วย sudo:  sudo bash scripts/deploy.sh  (ยังไม่ได้แตะอะไรบนเซิร์ฟเวอร์)"
OWNER="$(stat -c '%U:%G' storage)"
BEFORE="$(git rev-parse HEAD)"
printf 'MEDFIX+ deploy · %s · ก่อน deploy: %s\n' "$APP_DIR" "${BEFORE:0:7}"

# ---------------------------------------------------------------------
step "1) ตรวจไฟล์ค้างบนเซิร์ฟเวอร์"
if ! git diff --quiet; then
    git status --short --untracked-files=no
    fail "มีไฟล์ที่ถูกแก้บนเซิร์ฟเวอร์โดยตรง — ตรวจก่อน (git diff) แล้วค่อย deploy"
fi
if ! git diff --cached --quiet; then
    warn "มีไฟล์ค้างใน git index (staged) — ไม่ขวาง pull แต่ควรเคลียร์:"
    git diff --cached --name-status | sed 's/^/    /'
fi
ok "ไม่มีไฟล์ที่ถูกแก้ค้าง"

# ---------------------------------------------------------------------
step "1.5) ตรวจเวอร์ชัน PHP ก่อนดึงโค้ด"
# 2.15.12: โค้ดรุ่นใหม่ (Laravel 13) ต้องใช้ PHP 8.3 ขึ้นไป — ถ้าเครื่องยังเป็น PHP รุ่นเก่า ให้หยุดตั้งแต่ตรงนี้
# (ถ้าดึงโค้ดไปแล้ว composer install พัง เว็บจะล่มค้างอยู่ครึ่งทาง)
git fetch --quiet || fail "git fetch ไม่สำเร็จ"
UPSTREAM="$(git rev-parse --abbrev-ref --symbolic-full-name '@{u}' 2>/dev/null || echo FETCH_HEAD)"
NEED_PHP="$(git show "${UPSTREAM}:composer.json" 2>/dev/null | php -r '$j = json_decode(stream_get_contents(STDIN), true); if (preg_match("/(\d+)\.(\d+)/", $j["require"]["php"] ?? "", $m)) echo $m[1] . "." . $m[2];' || true)"
CLI_PHP="$(php -r 'echo PHP_MAJOR_VERSION . "." . PHP_MINOR_VERSION;')"
WEB_PHP=""
for svc in $(systemctl list-units --type=service --state=running --no-legend 2>/dev/null | awk '{print $1}' | grep -oE '^php[0-9]+\.[0-9]+-fpm' || true); do
    WEB_PHP="$WEB_PHP ${svc#php}"; WEB_PHP="${WEB_PHP%-fpm}"
done
if [ -z "$WEB_PHP" ] && command -v apache2ctl >/dev/null 2>&1; then
    WEB_PHP="$(apache2ctl -M 2>/dev/null | grep -oE 'php[0-9]+(\.[0-9]+)?_module' | grep -oE '[0-9]+(\.[0-9]+)?' | head -1 || true)"
fi
php_lt() { php -r 'exit(version_compare($argv[1], $argv[2], "<") ? 0 : 1);' "$1" "$2"; }
if [ -n "$NEED_PHP" ]; then
    php_lt "$CLI_PHP" "$NEED_PHP" && fail "โค้ดใหม่ต้องใช้ PHP ${NEED_PHP} ขึ้นไป แต่คำสั่ง php ของเครื่องนี้เป็น ${CLI_PHP} — อัปเดต PHP ก่อน (ยังไม่ได้ดึงโค้ด เว็บยังเป็นรุ่นเดิม)"
    for v in $WEB_PHP; do
        php_lt "$v" "$NEED_PHP" && fail "โค้ดใหม่ต้องใช้ PHP ${NEED_PHP} ขึ้นไป แต่เว็บรันด้วย PHP ${v} — สลับ php-fpm/Apache ไปรุ่นใหม่ก่อน ถ้ามี php-fpm รุ่นเก่ารันค้างอยู่ให้หยุดด้วย (ยังไม่ได้ดึงโค้ด)"
    done
    WEB_SHOW="${WEB_PHP# }"
    ok "PHP พร้อม: ต้องการ ${NEED_PHP}+ · CLI ${CLI_PHP} · เว็บ ${WEB_SHOW:-ตรวจไม่ได้ (ตรวจเองว่าเว็บใช้รุ่นเดียวกัน)}"
else
    warn "อ่านเวอร์ชัน PHP ที่โค้ดใหม่ต้องการไม่ได้ — ข้ามการตรวจ"
fi

# ---------------------------------------------------------------------
step "2) สำรองฐานข้อมูล"
MARK="$(mktemp)"
sleep 1
php artisan backup:run --only-db >/tmp/medfix-backup.log 2>&1 || true   # แจ้งเตือนทางเมลพังได้ (ยังไม่ตั้งเมล) — ตัดสินจากไฟล์ที่ได้
BACKUP="$(find storage/app -name '*.zip' -newer "$MARK" -printf '%T@ %p\n' 2>/dev/null | sort -n | tail -1 | cut -d' ' -f2-)"
rm -f "$MARK"
if [ -z "$BACKUP" ] || [ ! -s "$BACKUP" ]; then
    tail -n 20 /tmp/medfix-backup.log
    fail "สำรองฐานข้อมูลไม่สำเร็จ — หยุด ไม่ deploy"
fi
ok "สำรองแล้ว: $BACKUP ($(du -h "$BACKUP" | cut -f1))"

# ---------------------------------------------------------------------
step "3) ดึงโค้ดใหม่ (git pull --ff-only)"
git pull --ff-only
AFTER="$(git rev-parse HEAD)"
if [ "$BEFORE" = "$AFTER" ]; then
    warn "ไม่มี commit ใหม่ (${AFTER:0:7}) — ทำขั้นล้าง cache และตรวจหน้าเว็บต่อ"
else
    ok "${BEFORE:0:7} → ${AFTER:0:7}"
    git log --oneline "${BEFORE}..${AFTER}" | sed 's/^/    /'
fi
CHANGED="$(git diff --name-only "$BEFORE" "$AFTER")"

# ---------------------------------------------------------------------
step "4) แพ็กเกจ PHP"
if printf '%s\n' "$CHANGED" | grep -qx 'composer.lock'; then
    command -v composer >/dev/null || fail "composer.lock เปลี่ยนแต่ไม่พบคำสั่ง composer"
    COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --optimize-autoloader --no-interaction
    ok "composer install แล้ว"
else
    ok "composer.lock ไม่เปลี่ยน — ข้าม"
fi

# ---------------------------------------------------------------------
step "5) ฐานข้อมูล (migration)"
if printf '%s\n' "$CHANGED" | grep -q '^database/migrations/'; then
    printf '%s\n' "$CHANGED" | grep '^database/migrations/' | sed 's/^/    ใหม่: /'
    php artisan migrate --force
    ok "migrate แล้ว (สำรองไว้ที่ $BACKUP)"
else
    ok "ไม่มี migration ใหม่ — ข้าม"
fi

# ---------------------------------------------------------------------
step "6) ล้าง cache"
php artisan view:clear
php artisan route:clear
php artisan config:clear
ok "view / route / config"
# 2.15.12: แพ็กเกจเปลี่ยน → reload php-fpm แบบนุ่มนวล (ไม่ตัด request ที่ค้าง) ให้ OPcache ล้างโค้ดเก่า
if printf '%s\n' "$CHANGED" | grep -qx 'composer.lock'; then
    for svc in $(systemctl list-units --type=service --state=running --no-legend 2>/dev/null | awk '{print $1}' | grep -E '^php[0-9.]+-fpm' || true); do
        systemctl reload "$svc" && ok "reload $svc" || warn "reload $svc ไม่สำเร็จ — รีสตาร์ตเองหลัง deploy"
    done
fi

# ---------------------------------------------------------------------
step "7) สิทธิ์ไฟล์"
chown -R "$OWNER" storage bootstrap/cache
ok "storage, bootstrap/cache → $OWNER"

# ---------------------------------------------------------------------
step "8) บันทึกเวอร์ชัน + ตรวจหน้าเว็บจริง"
php artisan medfix:version --record="$AFTER"
chown "$OWNER" storage/app/deployed.json
EXPECT="$(php artisan medfix:version --field=version)"
URL="$(php artisan medfix:version --field=url)"
# จากนี้ deploy ทำครบแล้ว — ถ้าตรวจไม่ผ่านให้บอกชัดว่าเป็นผลตรวจ ไม่ใช่ deploy พัง
checkfail() { printf '\033[31m  ✗ %s\033[0m\n  (deploy ทำครบทุกขั้นแล้ว แต่ตรวจหน้าเว็บจริงไม่ผ่าน — แจ้งทีมพร้อมข้อความนี้)\n' "$1"; trap - ERR; exit 2; }
PAGE="$(mktemp)"
FINAL="$(curl -fsSL --max-time 20 -H 'Cache-Control: no-cache' -o "$PAGE" -w '%{url_effective}' "${URL}/login?deploycheck=$(date +%s)" || true)"
HTML="$(cat "$PAGE")"; rm -f "$PAGE"
[ -n "$HTML" ] || checkfail "เปิด ${URL}/login ไม่ได้"
# 2.12.4: ถ้าเว็บเปิดผ่าน https ลิงก์/ฟอร์มในหน้าต้องไม่เป็น http:// (เคยทำให้ปุ่มทดลองนำเข้าขึ้น 419)
case "$FINAL" in
    https://*)
        if printf '%s' "$HTML" | grep -qE '(href|action|formaction|src)="http://'; then
            checkfail "หน้า login (https) ยังมีลิงก์/ฟอร์มเป็น http:// — ฟอร์มจะส่งไม่ผ่าน (419)"
        fi
        ok "ลิงก์และฟอร์มในหน้าเป็น https" ;;
esac
LIVE="$(printf '%s' "$HTML" | grep -o 'name="medfix-version" content="[^"]*"' | head -1 | sed 's/.*content="//; s/"$//' || true)"
[ "$LIVE" = "$EXPECT" ] || checkfail "หน้าเว็บจริงแสดงเวอร์ชัน '${LIVE:-ไม่พบ}' แต่โค้ดคือ '$EXPECT'"
ok "หน้า login แสดงเวอร์ชัน $LIVE"
CSS="$(printf '%s' "$HTML" | grep -o 'href="[^"]*medfix-theme\.css[^"]*"' | head -1 | sed 's/^href="//; s/"$//' || true)"
case "$CSS" in
    *'?v='*) ;;
    '') checkfail "ไม่พบลิงก์ไฟล์ธีม CSS ในหน้า login" ;;
    *) checkfail "ลิงก์ CSS ไม่มีเลขเวอร์ชัน (?v=) — เสี่ยงได้ไฟล์เก่าจาก cache: $CSS" ;;
esac
case "$CSS" in http*) ;; *) CSS="${URL}/${CSS#/}" ;; esac
CODE="$(curl -s -o /dev/null -w '%{http_code}' --max-time 20 "$CSS" || true)"
[ "$CODE" = "200" ] || checkfail "ไฟล์ CSS ตอบ ${CODE:-ไม่ได้}: $CSS"
ok "ไฟล์ธีม CSS โหลดได้ (200)"

printf '\n\033[1;32m✓ deploy เสร็จ: MEDFIX+ v%s (%s)\033[0m\n' "$EXPECT" "${AFTER:0:7}"
printf '  บอกทีมได้เลยว่า deploy แล้ว — อุซางิจะเข้าไปตรวจหน้าจริงต่อ\n'
