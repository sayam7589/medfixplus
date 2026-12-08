{{-- ขั้นตอนนำเข้า 3 ขั้น — $step = 1 | 2 | 3 --}}
<ol class="imp-steps" aria-label="ขั้นตอนการนำเข้าไฟล์">
    @foreach ([1 => ['อัปโหลดไฟล์', '.xlsx หรือ .csv'], 2 => ['ตรวจตัวอย่าง', 'จับคู่หน่วย · ยังไม่บันทึก'], 3 => ['ยืนยันนำเข้า', 'บันทึกลงบัญชีสินทรัพย์']] as $n => [$title, $sub])
        <li class="{{ $n < $step ? 'is-done' : ($n === $step ? 'is-active' : '') }}" @if ($n === $step) aria-current="step" @endif>
            <span>{{ $title }}<small>{{ $sub }}</small></span>
        </li>
    @endforeach
</ol>
