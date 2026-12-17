{{-- 2.15.1: แผงแบรนด์ฝั่งขวาของหน้าเข้าสู่ระบบ / ยืนยัน OTP (แบบเดียวกับ Stock Service ในโทน MEDFIX+)
     ภาพประกอบชีสะวาดใหม่ทั้งหมด (จอคอม + โล่กากบาท, คลิปบอร์ด, ประแจ, ป้าย QR) · ลอยเบา ๆ หยุดเมื่อเครื่องตั้งลดการเคลื่อนไหว --}}
<aside class="mf-auth-brand" aria-hidden="true">
    <span class="mf-orb mf-orb-1"></span>
    <span class="mf-orb mf-orb-2"></span>
    <span class="mf-orb mf-orb-3"></span>

    <div class="mf-brand-top">
        <span class="mf-brand-mark"><i class="fas fa-briefcase-medical"></i></span>
        <div>
            <div class="mf-brand-name">MED<b>FIX+</b></div>
            <div class="mf-brand-sub">ระบบบัญชีสินทรัพย์ IT และใบแจ้งซ่อม</div>
            <div class="mf-brand-co">Medical RTAF</div>
        </div>
    </div>

    <div class="mf-scene">
        <svg viewBox="0 0 520 420" width="520" height="420" focusable="false">
            <ellipse class="mf-shadow" cx="262" cy="376" rx="176" ry="15" fill="#0c7187" opacity=".10"/>
            <circle cx="70" cy="96" r="6" fill="#14b8a6" opacity=".35"/>
            <circle cx="476" cy="300" r="5" fill="#0c7187" opacity=".28"/>
            <circle cx="430" cy="160" r="4" fill="#14b8a6" opacity=".4"/>

            {{-- คลิปบอร์ด --}}
            <g class="mf-fl mf-fl-b">
                <rect x="34" y="176" width="100" height="128" rx="14" fill="#fff" stroke="#14b8a6" stroke-width="4"/>
                <rect x="62" y="164" width="44" height="20" rx="7" fill="#0c7187"/>
                <circle cx="56" cy="212" r="8" fill="#d9f3ef"/><path d="M52 212l3 3 6-6" fill="none" stroke="#14b8a6" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>
                <rect x="70" y="208" width="48" height="7" rx="3.5" fill="#cfe6ec"/>
                <circle cx="56" cy="240" r="8" fill="#d9f3ef"/><path d="M52 240l3 3 6-6" fill="none" stroke="#14b8a6" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>
                <rect x="70" y="236" width="40" height="7" rx="3.5" fill="#cfe6ec"/>
                <circle cx="56" cy="268" r="8" fill="#fef3e2" stroke="#d9952b" stroke-width="2"/>
                <rect x="70" y="264" width="44" height="7" rx="3.5" fill="#cfe6ec"/>
            </g>

            {{-- จอคอม + โล่กากบาท --}}
            <g class="mf-fl mf-fl-a">
                <rect x="140" y="106" width="250" height="172" rx="18" fill="#fff" stroke="#0c7187" stroke-width="5"/>
                <rect x="158" y="124" width="214" height="136" rx="10" fill="#e6f3f7"/>
                <circle cx="176" cy="142" r="4.5" fill="#14b8a6"/>
                <circle cx="191" cy="142" r="4.5" fill="#cfe6ec"/>
                <path d="M265 146l42 15v31c0 27-19 46-42 56-23-10-42-29-42-56v-31z" fill="#0c7187"/>
                <rect x="257" y="170" width="16" height="46" rx="3" fill="#fff"/>
                <rect x="242" y="185" width="46" height="16" rx="3" fill="#fff"/>
                <path d="M246 278h38l8 30h-54z" fill="#0a637b"/>
                <rect x="216" y="306" width="98" height="13" rx="6.5" fill="#085468"/>
            </g>

            {{-- ป้าย QR ติดเครื่อง --}}
            <g class="mf-fl mf-fl-d">
                <path d="M390 128 C 404 118, 410 110, 420 100" fill="none" stroke="#9cc8d3" stroke-width="2.5" stroke-dasharray="4 5"/>
                <rect x="404" y="34" width="86" height="86" rx="14" fill="#fff" stroke="#0c7187" stroke-width="4"/>
                <rect x="418" y="48" width="22" height="22" rx="4" fill="#0c7187"/><rect x="424" y="54" width="10" height="10" rx="2" fill="#fff"/>
                <rect x="454" y="48" width="22" height="22" rx="4" fill="#0c7187"/><rect x="460" y="54" width="10" height="10" rx="2" fill="#fff"/>
                <rect x="418" y="84" width="22" height="22" rx="4" fill="#0c7187"/><rect x="424" y="90" width="10" height="10" rx="2" fill="#fff"/>
                <rect x="454" y="84" width="8" height="8" rx="2" fill="#14b8a6"/><rect x="468" y="84" width="8" height="8" rx="2" fill="#0c7187"/>
                <rect x="454" y="98" width="8" height="8" rx="2" fill="#0c7187"/><rect x="468" y="98" width="8" height="8" rx="2" fill="#14b8a6"/>
            </g>

            {{-- ประแจ --}}
            <g class="mf-fl mf-fl-c">
                <g transform="rotate(36 438 250)">
                    <rect x="430" y="232" width="16" height="92" rx="8" fill="#0a637b"/>
                    <circle cx="438" cy="226" r="22" fill="#0a637b"/>
                    <rect x="431" y="196" width="14" height="26" rx="3" fill="#e6f3f7"/>
                </g>
            </g>

            {{-- ป้ายตรวจแล้ว --}}
            <g class="mf-fl mf-fl-e">
                <circle cx="148" cy="100" r="21" fill="#14b8a6"/>
                <path d="M139 100l6.5 6.5 11-12" fill="none" stroke="#fff" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>
            </g>
        </svg>
    </div>

    <div class="mf-brand-foot">
        <i class="fas fa-shield-alt"></i>
        เข้าสู่ระบบด้วยอีเมล ทอ. และยืนยันตัวตนด้วย OTP ทุกครั้ง
    </div>
</aside>
