{{-- 2.15.7: สารบัญหมวดด้านซ้าย + แถบความคืบหน้า (แบบ E ที่พี่เลือก) — ใช้ในหน้าเพิ่ม/แก้ไขสินทรัพย์
     ติ๊กเขียวเมื่อช่องบังคับในหมวดนั้นครบ · หมวดที่ไม่มีช่องบังคับแสดง "ไม่บังคับ" · กดชื่อหมวดเพื่อเลื่อนไปที่หมวด
     นับเฉพาะช่องที่มี required และไม่ถูกปิด (ประเภทที่ไม่ใช่คอมพิวเตอร์จะปิดช่องสเปก → ไม่นับ) --}}
@php
    $mfFormSections = [
        ['fsec-1', 'desktop', 'ข้อมูลเครื่อง'],
        ['fsec-2', 'barcode', 'เลขประจำเครื่อง'],
        ['fsec-3', 'microchip', 'สเปกเครื่อง'],
        ['fsec-4', 'compact-disc', 'ซอฟต์แวร์และลิขสิทธิ์'],
        ['fsec-5', 'network-wired', 'การใช้งาน'],
        ['fsec-6', 'image', 'รายละเอียดและรูปภาพ'],
        ['fsec-7', 'user-check', 'ข้อมูลผู้ถือครอง'],
    ];
@endphp
<aside class="mf-fnav" id="fNav" aria-label="หมวดข้อมูล">
    <div class="mf-fnav-title">หมวดข้อมูล</div>
    <ol class="mf-fnav-list">
        @foreach ($mfFormSections as [$sid, $icon, $label])
            <li>
                <a href="#{{ $sid }}" class="mf-fnav-item" data-fnav="{{ $sid }}">
                    <i class="fas fa-{{ $icon }} mf-fnav-ic" aria-hidden="true"></i>
                    <span class="mf-fnav-label">{{ $label }}<small class="mf-fnav-sub" data-fnav-sub></small></span>
                    <span class="mf-fnav-ck" aria-hidden="true"><i class="fas fa-check"></i></span>
                </a>
            </li>
        @endforeach
    </ol>
    <div class="mf-fnav-prog" role="progressbar" aria-label="ความคืบหน้าช่องบังคับ" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0">
        <div class="mf-fnav-bar" id="fNavBar"></div>
    </div>
    <div class="mf-fnav-count" id="fNavCount" aria-live="polite">กรอกช่องบังคับแล้ว 0/0</div>
</aside>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        var nav = document.getElementById('fNav');
        if (!nav) return;
        var form = nav.closest('form');
        var items = Array.prototype.slice.call(nav.querySelectorAll('[data-fnav]'));
        var bar = document.getElementById('fNavBar');
        var count = document.getElementById('fNavCount');
        var prog = nav.querySelector('.mf-fnav-prog');

        function filled(el) {
            if (el.type === 'checkbox' || el.type === 'radio') return el.checked;
            if (el.type === 'file') return el.files && el.files.length > 0;
            return String(el.value || '').trim() !== '';
        }
        function fieldsOf(sec) {
            return Array.prototype.slice.call(sec.querySelectorAll('input, select, textarea'))
                .filter(function (el) { return el.type !== 'hidden' && !el.disabled && el.name; });
        }

        function update() {
            var total = 0, done = 0;
            items.forEach(function (a) {
                var sec = document.getElementById(a.getAttribute('data-fnav'));
                if (!sec) return;
                var all = fieldsOf(sec);
                var req = all.filter(function (el) { return el.required; });
                var reqDone = req.filter(filled).length;
                total += req.length; done += reqDone;
                var sub = a.querySelector('[data-fnav-sub]');
                var state;
                if (all.length === 0) { state = 'is-skip'; sub.textContent = 'ไม่ต้องกรอก'; }
                else if (req.length === 0) {
                    var any = all.some(filled);
                    state = any ? 'is-done' : 'is-optional';
                    sub.textContent = any ? 'กรอกแล้ว · ไม่บังคับ' : 'ไม่บังคับ';
                }
                else if (reqDone === req.length) { state = 'is-done'; sub.textContent = 'ครบแล้ว'; }
                else { state = reqDone ? 'is-partial' : ''; sub.textContent = 'บังคับ ' + reqDone + '/' + req.length; }
                a.classList.remove('is-done', 'is-partial', 'is-optional', 'is-skip');
                if (state) a.classList.add(state);
            });
            var pct = total ? Math.round(done * 100 / total) : 100;
            bar.style.width = pct + '%';
            prog.setAttribute('aria-valuenow', pct);
            nav.classList.toggle('is-complete', total > 0 && done === total);
            count.textContent = done === total ? 'ช่องบังคับครบแล้ว พร้อมบันทึก' : 'กรอกช่องบังคับแล้ว ' + done + '/' + total;
        }

        // select2 / jQuery ยิง change ผ่าน jQuery → ฟังทั้งสองทาง
        form.addEventListener('input', update);
        form.addEventListener('change', update);
        // ปุ่ม "ล้างฟอร์ม" เดิมแก้ค่าด้วยสคริปต์โดยไม่ยิง event → ตรวจใหม่หลังทุกการคลิก/รีเซ็ตในฟอร์ม
        form.addEventListener('click', function () { setTimeout(update, 0); });
        form.addEventListener('reset', function () { setTimeout(update, 0); });
        if (window.jQuery) { jQuery(form).on('change', 'select', update); }
        // ช่องสเปกถูกปิด/เปิดตามประเภท (สคริปต์เดิมของหน้า) → ตรวจใหม่หลังเปลี่ยนประเภท
        var type = document.getElementById('inv_type');
        if (type) type.addEventListener('change', function () { setTimeout(update, 0); });
        if (window.jQuery) { jQuery('#inv_type').on('change', function () { setTimeout(update, 0); }); }

        // ไฮไลต์หมวดที่กำลังดู
        if ('IntersectionObserver' in window) {
            var io = new IntersectionObserver(function (entries) {
                entries.forEach(function (en) {
                    if (!en.isIntersecting) return;
                    items.forEach(function (a) { a.classList.toggle('is-current', a.getAttribute('data-fnav') === en.target.id); });
                    // มือถือ: เลื่อนแถบชิปให้เห็นหมวดที่กำลังดู (เลื่อนเฉพาะแนวนอน ไม่ดึงหน้า)
                    var cur = nav.querySelector('.is-current'), list = cur && cur.closest('.mf-fnav-list');
                    if (list && list.scrollWidth > list.clientWidth) {
                        var l = cur.offsetLeft - list.offsetLeft, r = l + cur.offsetWidth;
                        if (l < list.scrollLeft || r > list.scrollLeft + list.clientWidth) list.scrollLeft = Math.max(0, l - 12);
                    }
                });
            }, { rootMargin: '-35% 0px -55% 0px' });
            items.forEach(function (a) { var s = document.getElementById(a.getAttribute('data-fnav')); if (s) io.observe(s); });
        }

        // กดชื่อหมวด → เลื่อนนุ่ม ๆ แล้วโฟกัสช่องแรกที่ยังว่าง
        items.forEach(function (a) {
            a.addEventListener('click', function (e) {
                var sec = document.getElementById(a.getAttribute('data-fnav'));
                if (!sec) return;
                e.preventDefault();
                sec.scrollIntoView({ behavior: 'smooth', block: 'start' });
                var empty = fieldsOf(sec).filter(function (el) { return el.required && !filled(el); })[0];
                if (empty) setTimeout(function () { try { empty.focus({ preventScroll: true }); } catch (x) { empty.focus(); } }, 450);
            });
        });

        update();
        setTimeout(update, 400); // หลัง select2 / ค่าที่เติมจากเซิร์ฟเวอร์
    });
</script>
