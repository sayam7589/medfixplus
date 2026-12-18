#!/usr/bin/env bash
# =====================================================================
#  MEDFIX+ · ตรวจความเสี่ยงจาก PHP security release 17 ธ.ค. 2569 (2.15.11)
#  ใช้บนเซิร์ฟเวอร์:  cd /var/www/medfixplus && bash scripts/php-security-check.sh
#
#  อ่านอย่างเดียว — ไม่แก้ไฟล์ ไม่รีสตาร์ตบริการ ไม่อ่าน/ไม่แสดงค่าใน .env
#  ตรวจ 5 ช่องโหว่ระดับวิกฤต + ข้อที่เกี่ยวกับ FPM:
#   CVE-2026-151070 mysqlnd + gb18030 → SQL injection
#   CVE-2026-128988 escapeshellcmd()/mail() + locale หลายไบต์ → command injection
#   CVE-2026-151113 / CVE-2026-150630 mod_php (PHP เป็นโมดูล Apache)
#   CVE-2026-150691 OPcache JIT
#   CVE-2024-8928   ไฟล์ชั่วคราวจาก request ที่ถูกตัด เต็มดิสก์ (FPM/CGI)
#   CVE-2026-150387 หน้า status.html ตัวอย่างของ FPM
#  เวอร์ชันที่แก้แล้ว: 8.2.37 · 8.3.38 · 8.4.29 · 8.5.14 · 8.6.1 (8.1 ลงไป: PHP ไม่ออกแพตช์ให้)
# =====================================================================
set -uo pipefail

ok()   { printf '\033[32m  ✓ %s\033[0m\n' "$1"; }
warn() { printf '\033[33m  ! %s\033[0m\n' "$1"; WARN=$((WARN+1)); }
bad()  { printf '\033[31m  ✗ %s\033[0m\n' "$1"; BAD=$((BAD+1)); }
step() { printf '\n\033[1;36m== %s\033[0m\n' "$1"; }
WARN=0; BAD=0

# เวอร์ชันขั้นต่ำที่มีแพตช์ ต่อสาย (major.minor)
min_patch() {
    case "$1" in
        8.2) echo 37 ;; 8.3) echo 38 ;; 8.4) echo 29 ;; 8.5) echo 14 ;; 8.6) echo 1 ;;
        *) echo "" ;;
    esac
}
# ตัดสินเวอร์ชัน: ok / patch / eol  (Ubuntu/Debian อาจ backport โดยเลขไม่ขึ้น — ดู changelog ของแพ็กเกจประกอบ)
judge() {
    local v="$1" mm patch need
    mm="$(echo "$v" | cut -d. -f1,2)"; patch="$(echo "$v" | cut -d. -f3 | grep -o '^[0-9]*')"
    need="$(min_patch "$mm")"
    if [ -z "$need" ]; then echo eol; elif [ "${patch:-0}" -ge "$need" ]; then echo ok; else echo patch; fi
}
CRIT_CVES="CVE-2026-151070 CVE-2026-128988 CVE-2026-151113 CVE-2026-150630 CVE-2026-150691"
# Ubuntu/Debian แก้ช่องโหว่ด้วยการ backport — เลขเวอร์ชันไม่ขึ้น ต้องดู changelog ของแพ็กเกจ
backported() { # $1 = major.minor → echo จำนวน CVE วิกฤตที่พบใน changelog (ว่าง = ตรวจไม่ได้)
    local log="${MF_DOC_DIR:-/usr/share/doc}/php$1-common/changelog.Debian.gz" n=0 c
    [ -r "$log" ] || { echo ""; return; }
    for c in $CRIT_CVES; do zgrep -q "$c" "$log" 2>/dev/null && n=$((n+1)); done
    echo "$n"
}
report_ver() { # $1 = ชื่อ, $2 = เวอร์ชัน
    local mm bp; mm="$(echo "$2" | cut -d. -f1,2)"; bp="$(backported "$mm")"
    if [ "$(judge "$2")" != ok ] && [ -n "$bp" ]; then
        if [ "$bp" -ge 5 ]; then ok "$1 = $2 · แพ็กเกจ distro backport แพตช์ครบ 5 CVE วิกฤตแล้ว (ดูจาก changelog)"; return; fi
        bad "$1 = $2 · แพ็กเกจ distro ยังไม่มีแพตช์ (changelog มี $bp/5 CVE วิกฤต) → apt update && apt upgrade เมื่อ distro ออกแพตช์ หรือย้ายไปแพ็กเกจที่ออกแล้ว"; return
    fi
    case "$(judge "$2")" in
        ok)    ok "$1 = $2 (มีแพตช์ 17 ธ.ค. แล้ว)" ;;
        patch) bad "$1 = $2 → ต้องอัปเดตเป็น $(echo "$2" | cut -d. -f1,2).$(min_patch "$(echo "$2" | cut -d. -f1,2)") ขึ้นไป" ;;
        eol)   bad "$1 = $2 → สายนี้หมดอายุแล้ว PHP ไม่ออกแพตช์ให้ ต้องย้ายไป 8.3 หรือ 8.4 (หรือใช้แพ็กเกจที่ distro backport — ตรวจ changelog)" ;;
    esac
}

# ให้เทสต์เรียกใช้ฟังก์ชันได้โดยไม่รันการตรวจ
[ "${MF_SOURCE_ONLY:-}" = 1 ] && return 0 2>/dev/null

step "0) ระบบปฏิบัติการ"
if [ -r /etc/os-release ]; then . /etc/os-release; ok "${PRETTY_NAME:-ไม่ทราบ}"; else warn "อ่าน /etc/os-release ไม่ได้"; fi

step "1) เวอร์ชัน PHP"
if command -v php >/dev/null 2>&1; then
    CLI_VER="$(php -r 'echo PHP_VERSION;')"
    report_ver "PHP CLI (ใช้กับ artisan/cron/backup)" "$CLI_VER"
else
    bad "ไม่พบคำสั่ง php"
fi
FPM_FOUND=0
for bin in /usr/sbin/php-fpm* /usr/local/sbin/php-fpm*; do
    [ -x "$bin" ] || continue
    FPM_FOUND=1
    v="$("$bin" -v 2>/dev/null | head -1 | grep -o 'PHP [0-9.]*' | cut -d' ' -f2)"
    [ -n "$v" ] && report_ver "PHP-FPM ($(basename "$bin"))" "$v"
done
[ "$FPM_FOUND" = 0 ] && warn "ไม่พบ php-fpm (เว็บอาจรัน PHP เป็นโมดูล Apache — ดูข้อ 2)"
if command -v dpkg >/dev/null 2>&1; then
    dpkg -l 'php*-common' 'libapache2-mod-php*' 2>/dev/null | awk '/^ii/{print "    แพ็กเกจ: "$2" "$3}'
fi

step "2) PHP รันแบบไหน (mod_php เสี่ยง CVE-2026-151113 / CVE-2026-150630)"
MODPHP=""
if command -v apache2ctl >/dev/null 2>&1; then MODPHP="$(apache2ctl -M 2>/dev/null | grep -i 'php' || true)"
elif command -v httpd >/dev/null 2>&1; then MODPHP="$(httpd -M 2>/dev/null | grep -i 'php' || true)"; fi
if [ -n "$MODPHP" ]; then
    bad "Apache โหลด PHP เป็นโมดูล: $MODPHP → อัปเดต PHP และ/หรือย้ายไป PHP-FPM"
    if grep -RIsqE 'ErrorDocument[[:space:]]+[0-9]+[[:space:]]+/.*\.php' /etc/apache2 /etc/httpd 2>/dev/null; then
        bad "มี ErrorDocument ชี้ไปไฟล์ .php (เงื่อนไขของ CVE-2026-151113) → ตั้ง ErrorDocument 400/500 default ชั่วคราว"
    fi
else
    ok "ไม่พบ PHP เป็นโมดูล Apache"
fi
for svc in $(systemctl list-units --type=service --no-legend 2>/dev/null | awk '{print $1}' | grep -E '^php.*fpm' || true); do
    ok "บริการ $svc: $(systemctl is-active "$svc" 2>/dev/null)"
done
command -v nginx >/dev/null 2>&1 && ok "พบ nginx"

step "3) OPcache JIT (CVE-2026-150691)"
check_jit() { # $1 = ป้าย, $2.. = คำสั่งที่พิมพ์ ini
    local out jit buf
    out="$("${@:2}" 2>/dev/null | grep -E '^opcache\.(jit|jit_buffer_size|enable) ' || true)"
    jit="$(echo "$out" | awk -F'=> ' '/^opcache.jit /{print $2}' | awk '{print $1}')"
    buf="$(echo "$out" | awk -F'=> ' '/^opcache.jit_buffer_size /{print $2}' | awk '{print $1}')"
    if [ -z "$out" ]; then warn "$1: อ่านค่า opcache ไม่ได้"; return; fi
    if [ "${jit:-disable}" = "disable" ] || [ "${jit}" = "off" ] || [ "${buf:-0}" = "0" ]; then
        ok "$1: JIT ปิดอยู่ (jit=${jit:-?}, buffer=${buf:-?})"
    else
        bad "$1: JIT เปิดอยู่ (jit=$jit, buffer=$buf) → ตั้ง opcache.jit=disable จนกว่าจะอัปเดต"
    fi
}
command -v php >/dev/null 2>&1 && check_jit "CLI" php -i
for bin in /usr/sbin/php-fpm* /usr/local/sbin/php-fpm*; do [ -x "$bin" ] && check_jit "$(basename "$bin")" "$bin" -i; done

step "4) locale + mail() (CVE-2026-128988)"
LOC="$(locale 2>/dev/null | grep -E '^(LANG|LC_ALL|LC_CTYPE)=' | tr '\n' ' ')"
if echo "$LOC" | grep -qiE 'gbk|gb18030|gb2312|big5|shift_jis|sjis|euc-tw|euctw'; then
    bad "locale ของเครื่องเป็นชุดอักษรหลายไบต์แบบเก่า: $LOC → ใช้ C.UTF-8 หรือ en_US.UTF-8"
else
    ok "locale: ${LOC:-ค่าเริ่มต้น (C/POSIX)}"
fi
if command -v php >/dev/null 2>&1; then
    PHP_LOC="$(php -r 'echo setlocale(LC_CTYPE, 0);')"
    echo "$PHP_LOC" | grep -qiE 'gbk|gb18030|big5|shift_jis|sjis' && bad "PHP LC_CTYPE = $PHP_LOC" || ok "PHP LC_CTYPE = $PHP_LOC"
    FXP="$(php -r 'echo ini_get("mail.force_extra_parameters");')"
    ok "sendmail_path = $(php -r 'echo ini_get("sendmail_path");') · mail.force_extra_parameters = ${FXP:-(ว่าง)}"
fi
if grep -RIsqE 'escapeshellcmd\(|[^_a-z]mail\(' app routes config 2>/dev/null; then
    warn "โค้ดของระบบมีการเรียก escapeshellcmd()/mail() — ตรวจว่าไม่ส่งค่าจากผู้ใช้เข้าไป"
else
    ok "โค้ดของ MEDFIX+ ไม่เรียก escapeshellcmd() หรือ mail() โดยตรง"
fi

step "5) ฐานข้อมูล MySQL charset (CVE-2026-151070)"
if [ -f artisan ]; then
    CS="$(php artisan tinker --execute="\$r = DB::selectOne('select @@character_set_server s, @@character_set_connection c, @@character_set_client k'); echo \$r->s.'|'.\$r->c.'|'.\$r->k;" 2>/dev/null | tail -1)"
    echo "$CS" | grep -qE '^[A-Za-z0-9_]+\|[A-Za-z0-9_]+\|[A-Za-z0-9_]+$' || CS=""
    if [ -z "$CS" ]; then
        warn "ต่อฐานข้อมูลไม่ได้ (ข้ามข้อนี้) — ตรวจเองด้วย SHOW VARIABLES LIKE 'character_set%'"
    else
        IFS='|' read -r SRV CONN CLI <<<"$CS"
        echo "$CONN$CLI" | grep -qi 'gb18030' && bad "การเชื่อมต่อของระบบใช้ gb18030 ($CONN)" || ok "การเชื่อมต่อของระบบ: connection=$CONN client=$CLI"
        echo "$SRV" | grep -qi 'gb18030' && warn "ค่าเริ่มต้นของเซิร์ฟเวอร์ MySQL เป็น gb18030 — ระบบอื่นบนเครื่องเดียวกันเสี่ยง" || ok "ค่าเริ่มต้นของเซิร์ฟเวอร์ MySQL: $SRV"
    fi
else
    warn "ไม่ได้รันในโฟลเดอร์ระบบ (ไม่พบ artisan) — ข้ามข้อนี้"
fi

step "6) FPM: หน้า status ตัวอย่าง (CVE-2026-150387) + ไฟล์ชั่วคราว (CVE-2024-8928)"
if grep -RIsqE '^[[:space:]]*pm\.status_path' /etc/php 2>/dev/null; then
    warn "เปิด pm.status_path ไว้: $(grep -RIshE '^[[:space:]]*pm\.status_path' /etc/php | head -1) — อย่าเปิดให้เข้าจากภายนอก"
else
    ok "ไม่ได้เปิด pm.status_path"
fi
if grep -RIsq 'status.html' /etc/nginx /etc/apache2 /etc/httpd 2>/dev/null; then
    bad "เว็บเซิร์ฟเวอร์เสิร์ฟ status.html ตัวอย่างของ FPM → ปิดก่อน"
else
    ok "ไม่พบการเสิร์ฟ status.html ตัวอย่าง"
fi
if command -v php >/dev/null 2>&1; then
    TMPD="$(php -r '$d = ini_get("upload_tmp_dir"); echo $d !== "" ? $d : sys_get_temp_dir();')"
    USE="$(df -P "$TMPD" 2>/dev/null | awk 'NR==2{print $5}')"
    N="$(find "$TMPD" -maxdepth 1 -name 'php*' -type f -mmin +60 2>/dev/null | wc -l)"
    ok "ไฟล์ชั่วคราว PHP: $TMPD ใช้ดิสก์ ${USE:-?} · ไฟล์ php* ค้างเกิน 1 ชม. $N ไฟล์"
    [ "${USE%\%}" != "" ] && [ "${USE%\%}" -ge 85 ] 2>/dev/null && warn "ดิสก์ที่เก็บไฟล์ชั่วคราวใช้เกิน 85%"
fi

step "สรุป"
if [ "$BAD" -gt 0 ]; then
    printf '\033[31m  ต้องแก้ %s ข้อ · ควรดู %s ข้อ — ส่งผลนี้ให้ทีมได้เลย (ไม่มีค่าลับ)\033[0m\n' "$BAD" "$WARN"
    exit 1
fi
printf '\033[32m  ไม่มีข้อที่ต้องแก้ทันที · ควรดู %s ข้อ\033[0m\n' "$WARN"
