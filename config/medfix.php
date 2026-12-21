<?php

return [
    /*
     * เลขเวอร์ชันของระบบ (MAJOR.MINOR.PATCH) — ทีมเปลี่ยนทุกครั้งที่ออกเวอร์ชันใหม่ ให้ตรงกับแท็บ "เวอร์ชันระบบ" ในชีต
     * แสดงใน <meta name="medfix-version"> ทุกหน้า + ท้ายหน้า → ใช้ตรวจว่า production ขึ้นเวอร์ชันไหนแล้ว (2.12.0)
     */
    'version' => '2.15.16',

    /*
     * สวมสิทธิ์บัญชีทดสอบ QA (2.12.5) — ใช้ได้เมื่อรัน `php artisan medfix:qa setup` แล้วเท่านั้น
     * ปิดทั้งระบบได้ด้วย MEDFIX_QA_IMPERSONATE=false (หรือ `medfix:qa teardown` ลบบัญชีทิ้ง)
     */
    'qa_impersonate' => env('MEDFIX_QA_IMPERSONATE', true),
];
