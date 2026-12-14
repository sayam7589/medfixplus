{{-- 2.12.6 แจ้งเมื่อบันทึกไม่ผ่านทุกฟอร์ม — แสดงทุกข้อในป๊อปอัปเดียว (หน้าที่แสดงข้อผิดพลาดในฟอร์มเองตั้ง @section('inline-errors') ไว้) --}}
@if ($errors->any() && !View::hasSection('inline-errors'))
    <script>
        (function () {
            var items = @json(array_slice(array_values(array_unique($errors->all())), 0, 8));
            var more = {{ max(0, count(array_unique($errors->all())) - 8) }};
            function show() {
                if (!window.Swal) { window.alert('บันทึกไม่สำเร็จ\n- ' + items.join('\n- ')); return; }
                var ul = document.createElement('ul');
                ul.style.cssText = 'text-align:left;margin:0;padding-left:1.25rem';
                items.forEach(function (t) { var li = document.createElement('li'); li.textContent = t; ul.appendChild(li); });
                if (more > 0) { var li = document.createElement('li'); li.textContent = 'และอีก ' + more + ' ข้อ'; ul.appendChild(li); }
                Swal.fire({ icon: 'error', title: 'บันทึกไม่สำเร็จ', html: ul, confirmButtonText: 'แก้ไข' });
            }
            document.addEventListener('DOMContentLoaded', function () { window.mfWithSwal ? mfWithSwal(show) : show(); });
        })();
    </script>
    <div class="d-none" data-form-errors="{{ count($errors->all()) }}">
        @foreach ($errors->all() as $message)<span>{{ $message }}</span>@endforeach
    </div>
@endif
