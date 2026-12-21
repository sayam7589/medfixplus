# MEDFIX+ · อัปเกรดเซิร์ฟเวอร์เป็น PHP 8.3 และระบบเป็น Laravel 13

เตรียมโดยทีม (18 ธ.ค. 2569) · ใช้คู่กับ `scripts/php-security-check.sh` และ `scripts/deploy.sh`

## ทำไมต้องทำ
- PHP ออกแพตช์ความปลอดภัย 17 ธ.ค. 2569 (วิกฤต 5 ตัว) ให้ **8.2.37 / 8.3.38 / 8.4.29 / 8.5.14 / 8.6.1** เท่านั้น
- PHP 8.1 หมดอายุแล้ว (31 ธ.ค. 2568) ไม่ได้แพตช์ · Laravel 10 ก็หมดแพตช์ความปลอดภัยแล้ว (4 ก.พ. 2568)
- เป้าหมาย: **PHP 8.3** (แพตช์ถึง 31 ธ.ค. 2570) + **Laravel 13** (แพตช์ถึง 17 มี.ค. 2571)

## ลำดับ (ห้ามสลับ)
1. **ตรวจ** — `bash scripts/php-security-check.sh` ส่งผลให้ทีม
2. **ติดตั้ง PHP 8.3 คู่กับของเดิม แล้วสลับเว็บไปใช้** — ระบบรุ่นปัจจุบัน (Laravel 10) รันบน PHP 8.3 ได้อยู่แล้ว (เทสต์ 260 ข้อผ่านบน 8.3)
3. **deploy รุ่น Laravel 13** (branch `upgrade/laravel13`) — `deploy.sh` จะหยุดเองถ้าเครื่องยังไม่ใช่ PHP 8.3

## ขั้น 2: ติดตั้ง PHP 8.3 (Ubuntu)
```bash
# 2.1 สำรองค่าเดิม
sudo cp -a /etc/php /root/etc-php-backup-$(date +%F)

# 2.2 ติดตั้ง (Ubuntu 22.04/24.04 ใช้ PPA ของ Ondřej Surý ซึ่งได้ 8.3.38 ที่แก้ช่องโหว่แล้ว)
sudo apt update
sudo apt install -y software-properties-common
sudo add-apt-repository -y ppa:ondrej/php
sudo apt update
sudo apt install -y php8.3-{cli,fpm,common,mysql,mbstring,xml,curl,zip,gd,intl,bcmath,opcache,readline}
php8.3 -v        # ต้องเป็น 8.3.38 ขึ้นไป

# 2.3 คัดค่าที่เคยปรับไว้จากรุ่นเดิม (upload_max_filesize, post_max_size, memory_limit, max_execution_time)
grep -E '^(upload_max_filesize|post_max_size|memory_limit|max_execution_time)' /etc/php/8.1/fpm/php.ini
#   → แก้ค่าเดียวกันใน /etc/php/8.3/fpm/php.ini
#   → ถ้าเคยแก้ pool (/etc/php/8.1/fpm/pool.d/www.conf: user, group, listen) ให้แก้ใน 8.3 ให้ตรงกัน
grep -E '^opcache.jit' /etc/php/8.3/fpm/php.ini /etc/php/8.3/mods-available/opcache.ini   # ถ้าเปิด JIT ให้ตั้ง opcache.jit=disable

# 2.4 คำสั่ง php (artisan / cron / backup) ให้เป็น 8.3
sudo update-alternatives --set php /usr/bin/php8.3
php -v
```
Debian 12: ใช้ repo `packages.sury.org/php` แทน PPA (คำสั่งติดตั้งแพ็กเกจเหมือนกัน)

### 2.5 สลับเว็บไปใช้ PHP 8.3 (เลือกตามผลสคริปต์ข้อ 2)
**nginx + php-fpm**
```bash
sudo grep -rn 'php8.1-fpm.sock' /etc/nginx/        # แก้เป็น /run/php/php8.3-fpm.sock
sudo systemctl enable --now php8.3-fpm
sudo nginx -t && sudo systemctl reload nginx
```
**Apache + php-fpm**
```bash
sudo a2disconf php8.1-fpm && sudo a2enconf php8.3-fpm
sudo systemctl enable --now php8.3-fpm
sudo apache2ctl configtest && sudo systemctl reload apache2
```
**Apache + mod_php** (เสี่ยง 2 ช่องโหว่วิกฤต — แนะนำย้ายไป php-fpm พร้อมกันเลย)
```bash
sudo a2dismod php8.1 mpm_prefork
sudo a2enmod mpm_event proxy_fcgi setenvif
sudo a2enconf php8.3-fpm
sudo systemctl enable --now php8.3-fpm
sudo apache2ctl configtest && sudo systemctl restart apache2
```

### 2.6 ตรวจหลังสลับ
```bash
cd /var/www/medfixplus
bash scripts/php-security-check.sh        # ข้อ 1–3 ต้องผ่าน
curl -sI https://medfix.site/login | head -1   # 200
sudo systemctl disable --now php8.1-fpm   # เมื่อมั่นใจแล้ว (ถ้ามี)
```
แจ้งทีม → อุซางิตรวจทุกหน้าบน medfix.site

**ย้อนกลับ (ถ้าเว็บมีปัญหา):** ชี้ socket/conf กลับไป php8.1-fpm แล้ว reload เว็บเซิร์ฟเวอร์ · `sudo update-alternatives --set php /usr/bin/php8.1`

## ขั้น 3: deploy รุ่น Laravel 13
ทำหลังขั้น 2 ผ่านแล้วเท่านั้น
```bash
# บนเครื่องพี่ (Laragon): รวม branch เข้า main แล้ว push
git checkout main
git merge --ff-only upgrade/laravel13
git push

# บนเซิร์ฟเวอร์
cd /var/www/medfixplus && sudo bash scripts/deploy.sh
```
- `deploy.sh` ข้อ 1.5 ตรวจว่า PHP ของเครื่องถึง 8.3 ก่อนดึงโค้ด — ถ้ายังไม่ถึงจะหยุดโดยไม่แตะเว็บ
- composer.lock เปลี่ยน → `composer install --no-dev` + reload php-fpm ให้เอง
- ไม่มี migration · ผู้ใช้ที่ login อยู่ไม่หลุด (คงรูปแบบ session และชื่อ cookie เดิม)

**ย้อนกลับ:** `git reset --hard <commit ก่อน deploy ที่ deploy.sh พิมพ์ไว้>` → `composer install --no-dev --optimize-autoloader` → `php artisan optimize:clear` → reload php-fpm
