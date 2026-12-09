{{-- 2.12.0: เวอร์ชันที่รันอยู่ — ทีมใช้ตรวจหลัง deploy ว่า production ขึ้นเวอร์ชันไหน (scripts/deploy.sh เช็กจากหน้า login ด้วย) --}}
<meta name="medfix-version" content="{{ \App\Support\AppVersion::version() }}"@if ($c = \App\Support\AppVersion::commit()) data-commit="{{ $c }}"@endif>
