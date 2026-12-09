{{-- 2.12.5 เมนูสวมสิทธิ์บัญชี QA — เฉพาะ superadmin และเฉพาะเมื่อรัน `medfix:qa setup` แล้ว --}}
@if (auth()->check() && !\App\Support\QaAccounts::impersonating() && auth()->user()->hasRole('superadmin'))
    @php($qaAccounts = \App\Support\QaAccounts::accounts())
    @if ($qaAccounts->isNotEmpty())
        <div class="dropdown-divider"></div>
        <h6 class="dropdown-header"><i class="fas fa-flask mr-1" aria-hidden="true"></i>โหมดทดสอบ QA: สวมสิทธิ์เป็น</h6>
        @foreach ($qaAccounts as $qa)
            <form method="POST" action="{{ route('qa.impersonate', $qa->id) }}" class="m-0">
                @csrf
                <button type="submit" class="dropdown-item small" data-qa-impersonate="{{ $qa->username }}">
                    {{ $qa->username }} <span class="text-muted">· {{ \App\Support\QaAccounts::label($qa) }}</span>
                </button>
            </form>
        @endforeach
    @endif
@endif
