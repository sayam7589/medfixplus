{{-- 2.15.1: แผงแบรนด์ฝั่งขวาของหน้าเข้าสู่ระบบ / ยืนยัน OTP (แบบเดียวกับ Stock Service ในโทน MEDFIX+)
     ภาพประกอบชีสะวาดใหม่ทั้งหมด (จอคอม + โล่กากบาท, คลิปบอร์ด, ประแจ, ป้าย QR) · 2.15.2 แบบ 3 มิติ · ลอยเบา ๆ หยุดเมื่อเครื่องตั้งลดการเคลื่อนไหว --}}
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
        {{-- 2.15.2: วาดใหม่แบบ 3 มิติ (มีความหนา เงา ไฮไลต์) · คลิปบอร์ดแยกห่างจากจอ เอียงเล็กน้อย (พี่ขอ) --}}
        <svg viewBox="0 0 540 372" width="540" height="372" focusable="false">
            <defs>
                <linearGradient id="mfgBezel" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#ffffff"/><stop offset="1" stop-color="#e2f1f5"/></linearGradient>
                <linearGradient id="mfgScreen" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#eef9fb"/><stop offset="1" stop-color="#c6e6ee"/></linearGradient>
                <linearGradient id="mfgDepth" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#0e7a92"/><stop offset="1" stop-color="#064452"/></linearGradient>
                <linearGradient id="mfgShield" x1="0" y1="0" x2=".7" y2="1"><stop offset="0" stop-color="#1ca8c0"/><stop offset="1" stop-color="#0a5b6e"/></linearGradient>
                <linearGradient id="mfgBoard" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#ffffff"/><stop offset="1" stop-color="#e3f5f2"/></linearGradient>
                <linearGradient id="mfgClip" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#1698b0"/><stop offset="1" stop-color="#0a5b6e"/></linearGradient>
                <linearGradient id="mfgMetal" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#1ca8c0"/><stop offset=".55" stop-color="#0e7a92"/><stop offset="1" stop-color="#085062"/></linearGradient>
                <linearGradient id="mfgBase" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#f1fafc"/><stop offset="1" stop-color="#c3e2ea"/></linearGradient>
                <radialGradient id="mfgMint" cx=".35" cy=".3" r=".75"><stop offset="0" stop-color="#7beadc"/><stop offset=".55" stop-color="#16b8a5"/><stop offset="1" stop-color="#0b8a7f"/></radialGradient>
                <radialGradient id="mfgAmber" cx=".35" cy=".3" r=".75"><stop offset="0" stop-color="#fff6e3"/><stop offset="1" stop-color="#f6d79a"/></radialGradient>
                <filter id="mffBlur" x="-50%" y="-200%" width="200%" height="500%"><feGaussianBlur stdDeviation="6"/></filter>
                <filter id="mffDrop" x="-30%" y="-30%" width="160%" height="170%"><feDropShadow dx="0" dy="12" stdDeviation="11" flood-color="#0c7187" flood-opacity=".22"/></filter>
            </defs>

            {{-- เงาพื้นของแต่ละชิ้น --}}
            <ellipse class="mf-shadow" cx="292" cy="340" rx="118" ry="11" fill="#0c7187" opacity=".2" filter="url(#mffBlur)"/>
            <ellipse cx="76" cy="340" rx="58" ry="8" fill="#0c7187" opacity=".14" filter="url(#mffBlur)"/>
            <ellipse cx="478" cy="340" rx="40" ry="6" fill="#0c7187" opacity=".12" filter="url(#mffBlur)"/>

            {{-- จุดตกแต่ง --}}
            <circle cx="40" cy="84" r="6" fill="#14b8a6" opacity=".35"/>
            <circle cx="150" cy="40" r="3.5" fill="#0c7187" opacity=".3"/>
            <circle cx="510" cy="186" r="5" fill="#14b8a6" opacity=".4"/>
            <circle cx="404" cy="300" r="4" fill="#0c7187" opacity=".25"/>

            {{-- คลิปบอร์ด: แยกออกมาทางซ้าย เอียง มีความหนา --}}
            <g class="mf-fl mf-fl-b">
                <g transform="translate(18 170) rotate(-9)" filter="url(#mffDrop)">
                    <rect x="9" y="9" width="104" height="136" rx="16" fill="#0d8f84"/>
                    <rect x="0" y="0" width="104" height="136" rx="16" fill="url(#mfgBoard)" stroke="#2cc4b1" stroke-width="2.5"/>
                    <rect x="6" y="6" width="92" height="10" rx="5" fill="#fff" opacity=".7"/>
                    <rect x="31" y="-11" width="48" height="24" rx="8" fill="#064452"/>
                    <rect x="27" y="-15" width="48" height="24" rx="8" fill="url(#mfgClip)"/>
                    <rect x="33" y="-11" width="36" height="4" rx="2" fill="#fff" opacity=".35"/>
                    <circle cx="23" cy="40" r="9" fill="url(#mfgMint)"/><path d="M19 40l3 3 6-6" fill="none" stroke="#fff" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>
                    <rect x="40" y="36" width="48" height="8" rx="4" fill="#cfe6ec"/>
                    <circle cx="23" cy="70" r="9" fill="url(#mfgMint)"/><path d="M19 70l3 3 6-6" fill="none" stroke="#fff" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>
                    <rect x="40" y="66" width="40" height="8" rx="4" fill="#cfe6ec"/>
                    <circle cx="23" cy="100" r="9" fill="url(#mfgAmber)" stroke="#e0a13a" stroke-width="2"/>
                    <rect x="40" y="96" width="44" height="8" rx="4" fill="#cfe6ec"/>
                </g>
            </g>

            {{-- จอคอม + โล่กากบาท: ขอบหนา ด้านข้างสีเข้ม จอเว้าลง --}}
            <g class="mf-fl mf-fl-a">
                <g filter="url(#mffDrop)">
                    <rect x="184" y="98" width="236" height="170" rx="20" fill="url(#mfgDepth)"/>
                    <rect x="172" y="88" width="236" height="170" rx="20" fill="url(#mfgBezel)"/>
                    <rect x="173" y="89" width="234" height="168" rx="19" fill="none" stroke="#fff" stroke-width="2"/>
                </g>
                <rect x="188" y="104" width="204" height="128" rx="12" fill="url(#mfgScreen)"/>
                <path d="M200 104h180a12 12 0 0 1 12 12v3H188v-3a12 12 0 0 1 12-12z" fill="#0c7187" opacity=".08"/>
                <circle cx="206" cy="120" r="4" fill="#14b8a6"/>
                <circle cx="219" cy="120" r="4" fill="#b7dbe3"/>
                <circle cx="290" cy="245" r="3.5" fill="#b7dbe3"/>
                {{-- โล่ --}}
                <path d="M295 133l40 14v30c0 26-18 44-40 54-22-10-40-28-40-54v-30z" fill="#063f4c" opacity=".55"/>
                <path d="M290 127l40 14v30c0 26-18 44-40 54-22-10-40-28-40-54v-30z" fill="url(#mfgShield)"/>
                <path d="M290 133l-33 11.5v26c0 9 2.6 17 7 24 6-30 18-50 26-61.5z" fill="#fff" opacity=".16"/>
                <rect x="285" y="149" width="14" height="44" rx="3" fill="#063f4c" opacity=".35"/>
                <rect x="270" y="164" width="44" height="14" rx="3" fill="#063f4c" opacity=".35"/>
                <rect x="283" y="146" width="14" height="44" rx="3" fill="#fff"/>
                <rect x="268" y="161" width="44" height="14" rx="3" fill="#fff"/>
                {{-- ขาตั้ง + ฐานทรงกระบอก --}}
                <path d="M270 258h40l10 40h-60z" fill="url(#mfgDepth)"/>
                <path d="M272 258h8l-6 40h-12z" fill="#fff" opacity=".12"/>
                <ellipse cx="290" cy="310" rx="62" ry="10" fill="#085062"/>
                <rect x="228" y="298" width="124" height="12" fill="#0a5f72"/>
                <ellipse cx="290" cy="298" rx="62" ry="10" fill="url(#mfgBase)"/>
            </g>

            {{-- ป้ายตรวจแล้ว: ทรงกลมนูน --}}
            <g class="mf-fl mf-fl-e">
                <circle cx="182" cy="90" r="22" fill="#0b7d73"/>
                <circle cx="179" cy="86" r="22" fill="url(#mfgMint)"/>
                <ellipse cx="172" cy="77" rx="9" ry="5" fill="#fff" opacity=".4"/>
                <path d="M170 86l6.5 6.5 11-12" fill="none" stroke="#fff" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>
            </g>

            {{-- ป้าย QR ติดเครื่อง: การ์ดหนา --}}
            <g class="mf-fl mf-fl-d">
                <path d="M408 120 C 422 110, 428 102, 436 92" fill="none" stroke="#9cc8d3" stroke-width="2.5" stroke-dasharray="4 5"/>
                <g filter="url(#mffDrop)">
                    <rect x="440" y="28" width="86" height="86" rx="16" fill="#0a5f72"/>
                    <rect x="432" y="20" width="86" height="86" rx="16" fill="url(#mfgBezel)"/>
                    <rect x="433" y="21" width="84" height="84" rx="15" fill="none" stroke="#fff" stroke-width="2"/>
                </g>
                <rect x="447" y="35" width="22" height="22" rx="5" fill="#0a5f72"/><rect x="453" y="41" width="10" height="10" rx="2" fill="#fff"/>
                <rect x="481" y="35" width="22" height="22" rx="5" fill="#0a5f72"/><rect x="487" y="41" width="10" height="10" rx="2" fill="#fff"/>
                <rect x="447" y="69" width="22" height="22" rx="5" fill="#0a5f72"/><rect x="453" y="75" width="10" height="10" rx="2" fill="#fff"/>
                <rect x="481" y="69" width="9" height="9" rx="2" fill="#14b8a6"/><rect x="494" y="69" width="9" height="9" rx="2" fill="#0a5f72"/>
                <rect x="481" y="82" width="9" height="9" rx="2" fill="#0a5f72"/><rect x="494" y="82" width="9" height="9" rx="2" fill="#14b8a6"/>
            </g>

            {{-- ประแจ: โลหะไล่สี มีความหนา --}}
            <g class="mf-fl mf-fl-c">
                <g transform="translate(476 218) rotate(38)" filter="url(#mffDrop)">
                    <rect x="-5" y="8" width="18" height="98" rx="9" fill="#064452"/>
                    <circle cx="4" cy="0" r="25" fill="#064452"/>
                    <rect x="-9" y="4" width="18" height="98" rx="9" fill="url(#mfgMetal)"/>
                    <circle cx="0" cy="-4" r="25" fill="url(#mfgMetal)"/>
                    <rect x="-7" y="-34" width="14" height="27" rx="3" fill="#dff0f4"/>
                    <rect x="-5" y="12" width="4" height="80" rx="2" fill="#fff" opacity=".22"/>
                    <circle cx="0" cy="88" r="4" fill="#dff0f4"/>
                </g>
            </g>
        </svg>
    </div>

    <div class="mf-brand-foot">
        <i class="fas fa-shield-alt"></i>
        เข้าสู่ระบบด้วยอีเมล ทอ. และยืนยันตัวตนด้วย OTP ทุกครั้ง
    </div>
</aside>
