{{-- 2.15.19: คอลัมน์ "ลำดับ" = เลขเรียง 1, 2, 3 … ตามที่เห็นบนจอ (เดิมหลายหน้าเอา id ในฐานข้อมูลมาแสดง)
     ใช้กับตาราง DataTables ที่หัวคอลัมน์มี class="mf-rownum" · นับใหม่ทุกครั้งที่ค้นหา/กรอง/เรียง/เปลี่ยนหน้า
     ไฟล์ที่ส่งออก (Excel/พิมพ์/PDF) และแถวย่อยบนมือถือได้เลขเดียวกัน เพราะแก้ค่าที่ DataTables ใช้แสดงผลก่อนวาด
     การเรียงคอลัมน์นี้ใช้ data-order (id) — กดหัวคอลัมน์แล้วสลับเก่า/ใหม่ได้เหมือนเดิม --}}
<script>
    (function ($) {
        if (!$ || !$.fn.dataTable) return;
        $(document).on('preDraw.dt.mfRownum', function (e, s) {
            if (!s || !s.aoColumns) return;
            var col = -1;
            for (var c = 0; c < s.aoColumns.length; c++) {
                if ($(s.aoColumns[c].nTh).hasClass('mf-rownum')) { col = c; break; }
            }
            if (col < 0) return;
            for (var i = 0; i < s.aiDisplay.length; i++) { // aiDisplay = แถวที่ผ่านตัวกรอง ตามลำดับที่เรียงอยู่
                var row = s.aoData[s.aiDisplay[i]], n = String(i + 1), v = row._aData[col];
                if (v !== null && typeof v === 'object') v.display = n;
                else if (!s.oFeatures.bSort) row._aData[col] = n; // ไม่มี data-order: แก้ตรงได้เฉพาะตารางที่ปิดการเรียง
                var td = row.anCells && row.anCells[col];
                if (td && td.textContent !== n) td.textContent = n;
            }
        });
    })(window.jQuery);
</script>
