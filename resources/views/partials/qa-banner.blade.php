{{-- 2.12.5 แถบโหมดทดสอบ QA — แสดงทุกหน้าระหว่างสวมสิทธิ์ และมีปุ่มกลับเป็นบัญชีเดิม --}}
@if (auth()->check() && \App\Support\QaAccounts::impersonating())
    <style>
        .mf-qa-banner{position:fixed;left:0;right:0;bottom:0;z-index:1060;display:flex;flex-wrap:wrap;align-items:center;gap:.5rem 1rem;
            padding:.5rem 1rem;background:#fff4d6;color:#5c3d00;border-top:2px solid #e0a100;box-shadow:0 -4px 12px rgba(0,0,0,.08);font-size:.9rem}
        .mf-qa-banner b{font-weight:700}
        .mf-qa-banner form{margin:0 0 0 auto}
        .mf-qa-banner .btn{background:#5c3d00;color:#fff;border:0;padding:.3rem .8rem;font-size:.85rem;border-radius:.4rem}
        .mf-qa-banner .btn:hover,.mf-qa-banner .btn:focus{background:#3d2900;color:#fff}
        body{padding-bottom:3.25rem}
        @media (max-width:575.98px){body{padding-bottom:6rem}.mf-qa-banner form{margin-left:0;width:100%}.mf-qa-banner .btn{width:100%}}
    </style>
    <div class="mf-qa-banner" role="status" data-qa-banner>
        <span><i class="fas fa-flask mr-1" aria-hidden="true"></i>โหมดทดสอบ QA · กำลังใช้สิทธิ์ของ
            <b>{{ auth()->user()->username }}</b> ({{ \App\Support\QaAccounts::label(auth()->user()) }})</span>
        <form method="POST" action="{{ route('qa.leave') }}">
            @csrf
            <button type="submit" class="btn" data-qa-leave>กลับเป็นบัญชีเดิม</button>
        </form>
    </div>
@endif
