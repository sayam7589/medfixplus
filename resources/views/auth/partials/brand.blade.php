{{-- 2.15.13: แผงแบรนด์ฝั่งขวาของหน้าเข้าสู่ระบบ / ยืนยัน OTP — เปลี่ยนชื่อระบบเป็น MEDCAS (Medical Communication Asset System)
     ภาพประกอบชีสะวาดใหม่ทั้งหมด: จอคอมมีป้ายกากบาทแพทย์ + คลื่นสัญญาณ (พี่ขอเปลี่ยนจากเสาสัญญาณ), วิทยุสื่อสารมือถือ, อุปกรณ์เครือข่าย, ป้าย QR ติดครุภัณฑ์
     แบบ 3 มิติเดิม (มีความหนา เงา ไฮไลต์) · ลอยเบา ๆ + คลื่นกะพริบ หยุดเมื่อเครื่องตั้งลดการเคลื่อนไหว --}}
<aside class="mf-auth-brand" aria-hidden="true">
    <span class="mf-orb mf-orb-1"></span>
    <span class="mf-orb mf-orb-2"></span>
    <span class="mf-orb mf-orb-3"></span>

    <div class="mf-brand-top">
        <span class="mf-brand-mark"><x-medcas-mark /></span>
        <div>
            <div class="mf-brand-name">MED<b>CAS</b></div>
            {{-- 2.15.17: ภาษาไทยอยู่บรรทัดเดียวกัน (พี่ขอ) · ภาษาอังกฤษแยกบรรทัดล่าง --}}
            <div class="mf-brand-sub">ระบบรวบรวมครุภัณฑ์สายสื่อสาร กรมแพทย์ทหารอากาศ</div>
            <div class="mf-brand-co">Medical Communication Asset System</div>
        </div>
    </div>

    <div class="mf-scene">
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
            <ellipse cx="78" cy="340" rx="54" ry="8" fill="#0c7187" opacity=".14" filter="url(#mffBlur)"/>
            <ellipse cx="470" cy="340" rx="64" ry="7" fill="#0c7187" opacity=".12" filter="url(#mffBlur)"/>

            {{-- จุดตกแต่ง --}}
            <circle cx="40" cy="84" r="6" fill="#14b8a6" opacity=".35"/>
            <circle cx="150" cy="40" r="3.5" fill="#0c7187" opacity=".3"/>
            <circle cx="520" cy="176" r="5" fill="#14b8a6" opacity=".4"/>
            <circle cx="392" cy="214" r="4" fill="#0c7187" opacity=".25"/>

            {{-- วิทยุสื่อสารมือถือ: เอียงซ้าย มีความหนา จอแสดงขีดสัญญาณ --}}
            <g class="mf-fl mf-fl-b">
                <g transform="translate(34 168) rotate(-8)" filter="url(#mffDrop)">
                    <rect x="14" y="-50" width="15" height="58" rx="7.5" fill="#064452"/>
                    <rect x="10" y="-54" width="15" height="58" rx="7.5" fill="url(#mfgClip)"/>
                    <rect x="13" y="-48" width="4" height="44" rx="2" fill="#fff" opacity=".3"/>
                    <rect x="54" y="-11" width="16" height="15" rx="4" fill="#0a5f72"/>
                    <rect x="9" y="9" width="84" height="146" rx="18" fill="#0d8f84"/>
                    <rect x="0" y="0" width="84" height="146" rx="18" fill="url(#mfgBoard)" stroke="#2cc4b1" stroke-width="2.5"/>
                    <rect x="6" y="6" width="72" height="9" rx="4.5" fill="#fff" opacity=".7"/>
                    <rect x="12" y="18" width="60" height="42" rx="9" fill="url(#mfgScreen)" stroke="#9cc8d3" stroke-width="2"/>
                    <rect x="22" y="42" width="7" height="8" rx="2" fill="#16b8a5"/>
                    <rect x="32" y="36" width="7" height="14" rx="2" fill="#16b8a5"/>
                    <rect x="42" y="30" width="7" height="20" rx="2" fill="#16b8a5"/>
                    <rect x="52" y="24" width="7" height="26" rx="2" fill="#b7dbe3"/>
                    <rect x="16" y="72" width="52" height="6" rx="3" fill="#cfe6ec"/>
                    <rect x="16" y="83" width="52" height="6" rx="3" fill="#cfe6ec"/>
                    <rect x="16" y="94" width="52" height="6" rx="3" fill="#cfe6ec"/>
                    <circle cx="24" cy="116" r="7" fill="#0a5f72"/>
                    <circle cx="42" cy="116" r="7" fill="url(#mfgMint)"/>
                    <circle cx="60" cy="116" r="7" fill="#0a5f72"/>
                    <circle cx="24" cy="134" r="7" fill="#0a5f72"/>
                    <circle cx="42" cy="134" r="7" fill="#0a5f72"/>
                    <circle cx="60" cy="134" r="7" fill="url(#mfgAmber)" stroke="#e0a13a" stroke-width="2"/>
                </g>
            </g>

            {{-- จอคอม: ขอบหนา ด้านข้างสีเข้ม จอเว้าลง · บนจอเป็นป้ายกากบาทแพทย์อยู่กลางจอ + คลื่นสัญญาณสองข้างแบบเดียวกับโลโก้ --}}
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
                <g fill="none" stroke-linecap="round" stroke="#0c7187" stroke-width="7">
                    <path class="mf-wave mf-wave-1" d="M329.0 143.6A46 46 0 0 1 329.0 192.4M251.0 192.4A46 46 0 0 1 251.0 143.6"/>
                    <path class="mf-wave mf-wave-2" d="M345.4 136.0A64 64 0 0 1 345.4 200.0M234.6 200.0A64 64 0 0 1 234.6 136.0" opacity=".7"/>
                </g>
                <circle cx="294" cy="172" r="30" fill="#063f4c" opacity=".5"/>
                <circle cx="290" cy="168" r="30" fill="url(#mfgShield)"/>
                <path d="M266 164a24 24 0 0 1 28-20c-11 5-20 13-25 24z" fill="#fff" opacity=".16"/>
                <rect x="286" y="153" width="12" height="34" rx="3" fill="#063f4c" opacity=".35"/>
                <rect x="275" y="164" width="34" height="12" rx="3" fill="#063f4c" opacity=".35"/>
                <rect x="284" y="151" width="12" height="34" rx="3" fill="#fff"/>
                <rect x="273" y="162" width="34" height="12" rx="3" fill="#fff"/>
                <rect x="250" y="214" width="80" height="7" rx="3.5" fill="#cfe6ec"/>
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

            {{-- ป้าย QR ติดครุภัณฑ์: การ์ดหนา --}}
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

            {{-- อุปกรณ์เครือข่าย (เราเตอร์/สวิตช์): กล่องหนา พอร์ต ไฟสถานะ เสาอากาศคู่ --}}
            <g class="mf-fl mf-fl-c">
                <g transform="translate(418 262)">
                    <g transform="translate(22 -40)" fill="none" stroke="#0c7187" stroke-width="3.5" stroke-linecap="round" opacity=".5">
                        <path class="mf-wave mf-wave-1" d="M-7.7 -9.2A12 12 0 0 1 7.7 -9.2"/>
                        <path class="mf-wave mf-wave-2" d="M-12.9 -15.3A20 20 0 0 1 12.9 -15.3"/>
                    </g>
                    <rect x="20" y="-34" width="8" height="40" rx="4" fill="#064452"/>
                    <rect x="88" y="-34" width="8" height="40" rx="4" fill="#064452"/>
                    <rect x="18" y="-36" width="8" height="40" rx="4" fill="url(#mfgMetal)"/>
                    <rect x="86" y="-36" width="8" height="40" rx="4" fill="url(#mfgMetal)"/>
                    <g filter="url(#mffDrop)">
                        <rect x="8" y="8" width="112" height="44" rx="12" fill="#0a5f72"/>
                        <rect x="0" y="0" width="112" height="44" rx="12" fill="url(#mfgBezel)"/>
                        <rect x="1" y="1" width="110" height="42" rx="11" fill="none" stroke="#fff" stroke-width="2"/>
                    </g>
                    <circle cx="16" cy="14" r="3.5" fill="#16b8a5"/>
                    <circle cx="28" cy="14" r="3.5" fill="#16b8a5"/>
                    <circle cx="40" cy="14" r="3.5" fill="#f6d79a" stroke="#e0a13a" stroke-width="1.2"/>
                    <rect x="54" y="11" width="46" height="6" rx="3" fill="#cfe6ec"/>
                    <rect x="12" y="25" width="13" height="10" rx="2.5" fill="#0a5f72"/>
                    <rect x="30" y="25" width="13" height="10" rx="2.5" fill="#0a5f72"/>
                    <rect x="48" y="25" width="13" height="10" rx="2.5" fill="#0a5f72"/>
                    <rect x="66" y="25" width="13" height="10" rx="2.5" fill="#0a5f72"/>
                    <rect x="84" y="25" width="16" height="10" rx="2.5" fill="#14b8a6"/>
                </g>
            </g>
        </svg>
    </div>

    <div class="mf-brand-foot">
        <i class="fas fa-shield-alt"></i>
        เข้าสู่ระบบด้วยอีเมล ทอ. และยืนยันตัวตนด้วย OTP ทุกครั้ง
    </div>
</aside>
