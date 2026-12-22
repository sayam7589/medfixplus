@extends('layouts.adminlte')

@section('title', 'แดชบอร์ด')

@section('style')
<style>
/* ====== Overall Style ====== */
.main-highlight .gong-select-wrap {
  display: flex; align-items: center; justify-content: center; flex-wrap: wrap;
  column-gap: .75rem; row-gap: .5rem;
}
.main-highlight select#gongSelect,
.main-highlight select#groupSelect {
  min-width: 200px;
  max-width: 240px;
  height: auto;
  padding: .35rem 1.75rem .35rem .75rem;
  font-size: .9rem;
  line-height: 1.5;
  vertical-align: middle;
}

/* Filter (Month/Year) — 2.15.18
   เดิมช่องเลือกจัดข้อความกึ่งกลาง: ในช่องต้องเว้นที่ให้ลูกศร แต่รายการที่กางลงมาไม่มีลูกศร ตัวเลือกเลยเยื้องไปทางขวาจากค่าในช่อง
   → ชิดซ้าย ระยะขอบซ้ายเดียวกันทั้งช่องและรายการ · จัดแถวตามความกว้างการ์ด (ไม่ใช่ความกว้างจอ เพราะแถบเมนูพับได้) */
.mf-repair-head { container-type: inline-size; }
.filter-inline {
  background: #f4f6f9; border-radius: 8px; padding: .4rem .5rem;
  box-shadow: 0 2px 4px rgba(0,0,0,0.05);
  display: flex; align-items: center; gap: .4rem .5rem;
}
.filter-inline .group { display: flex; align-items: center; column-gap: .25rem; }
.filter-inline label { margin: 0; font-size: .8rem; color: #6c757d; white-space: nowrap; }
.filter-inline select.form-control {
  width: 72px; min-width: 0; height: 32px; padding: 2px 1.5rem 2px .75rem; font-size: .9rem; text-align: left;
  -webkit-appearance: none; -moz-appearance: none; appearance: none;
  background: #fff url("data:image/svg+xml;charset=utf-8,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8'%3E%3Cpath fill='none' stroke='%2364748b' stroke-width='1.8' stroke-linecap='round' stroke-linejoin='round' d='M1 1.5l5 5 5-5'/%3E%3C/svg%3E") no-repeat right .6rem center / 10px auto;
  border: 1px solid #ced4da; border-radius: 50rem;
  transition: border-color .2s ease-in-out, box-shadow .2s ease-in-out;
}
.filter-inline select.form-control:focus {
  border-color: #0c7187; box-shadow: 0 0 3px rgba(12,113,135,.3);
}
.filter-inline .btn {
  height: 32px; line-height: 1; border-radius: 50rem; padding: 0 .8rem; font-weight: 500; white-space: nowrap;
  box-shadow: 0 1px 2px rgba(0,0,0,.06);
}
.filter-inline .btn:hover { transform: translateY(-1px); }
/* การ์ดกว้างพอ: ช่องกว้างขึ้นให้โปร่ง */
@container (min-width: 720px) {
  .filter-inline { column-gap: .75rem; padding: .5rem .75rem; }
  .filter-inline .group { column-gap: .35rem; }
  .filter-inline select.form-control { width: 88px; }
}
/* การ์ดแคบ: "ตั้งแต่" กับ "ถึง" คนละแถวแต่ช่องตรงแนวกัน ปุ่มอยู่ท้ายแถวล่าง */
@container (max-width: 484px) {
  .filter-inline { display: grid; grid-template-columns: minmax(0, 1fr) auto; width: 100%; }
  .filter-inline .group { grid-column: 1; }
  .filter-inline .group label { flex: 0 0 2.6rem; }
  .filter-inline .group select.form-control { flex: 1 1 0; width: auto; }
  .filter-inline .btn { grid-column: 2; grid-row: 2; }
}
@container (max-width: 304px) {
  .filter-inline { grid-template-columns: minmax(0, 1fr); }
  .filter-inline .btn { grid-column: 1; grid-row: auto; width: 100%; }
}

#invTypeBar, #lineChart { width: 100%; }

/* แถบ progress ตารางปัญหาที่พบบ่อย (เดิม class BS3 ไม่มีสี) */
.mf-progress-bar {
  background: linear-gradient(90deg, #14b8a6, #0c7187);
  border-radius: 20px;
}
.progress.progress-xs { background: #eef2f6; border-radius: 20px; }

/* donut ปัญหาที่พบบ่อย */
.issue-donut-wrap { width: 100%; max-width: 235px; margin: 0 auto; }

/* หัวการ์ดกราฟ: ให้ filter ตกบรรทัดได้บนจอแคบ */
.card-primary .card-header.d-flex { flex-wrap: wrap; row-gap: .5rem; }

/* สรุปใต้หัวกราฟ + ข้อความแจ้งเตือนตัวกรอง */
.mf-chart-sub { font-size: .82rem; color: #6c757d; margin: 0 0 .5rem; text-align: center; }
.mf-chart-sub strong { color: #0c7187; }
#repairFilterMsg { display: none; font-size: .82rem; }
/* จุดสีในตาราง = สีชิ้นใน donut */
.issue-dot { display: inline-block; width: .7rem; height: .7rem; border-radius: 50%; margin-right: .4rem; vertical-align: middle; }
.issue-table th, .issue-table td { vertical-align: middle; }
.issue-table td.issue-bar { min-width: 70px; }

/* แถบบอกขอบเขตข้อมูล */
.mf-scope { display: inline-flex; align-items: center; gap: .5rem; flex-wrap: wrap;
  background: #e6f4f6; color: #0c5566; border-radius: 50rem; padding: .35rem .9rem;
  font-size: .85rem; margin-bottom: .9rem; max-width: 100%; }
.mf-scope.is-all { background: #eef2f6; color: #475569; }
.mf-scope strong { margin-left: .15rem; }
</style>
@endsection

@section('content')
<div class="content-wrapper">
  <x-page-hero art="dashboard">
      <x-slot:title>แดชบอร์ด</x-slot:title>
      <x-slot:crumbs>
          <li class="breadcrumb-item active">แดชบอร์ด</li>
      </x-slot:crumbs>
      <x-slot:sub>ภาพรวมงานแจ้งซ่อมและบัญชีสินทรัพย์{{ $isAll ? 'ของทุกหน่วย' : ($scopeLabel ? 'ของหน่วย ' . $scopeLabel : 'ของหน่วยที่คุณดูแล') }}</x-slot:sub>
  </x-page-hero>

  <!-- Main Content -->
  <section class="content">
    <div class="container-fluid">

      <!-- ขอบเขตข้อมูล: admin เห็นเฉพาะหน่วยตัวเอง -->
      <div class="mf-scope {{ $isAll ? 'is-all' : '' }}" id="dashScope">
        <i class="fas {{ $isAll ? 'fa-globe-asia' : 'fa-building' }}"></i>
        @if($isAll)
          แสดงข้อมูล<strong>ทุกหน่วย</strong>
        @elseif($scopeLabel)
          แสดงข้อมูลเฉพาะหน่วย <strong>{{ $scopeLabel }}</strong>
        @else
          บัญชีนี้ยังไม่ได้ผูกกับหน่วยใด จึงยังไม่มีข้อมูลให้แสดง
        @endif
      </div>

      <!-- KPI Cards (clean minimal — ลิงก์/ข้อมูลเดิมทุกตัว) -->
      <div class="row">
        <div class="col-lg-3 col-6">
          <div class="mf-kpi">
            <div class="mf-kpi-top">
              <div>
                <p class="mf-kpi-label">รายการแจ้งซ่อม</p>
                <h3 class="mf-kpi-value">{{ number_format($medfix_count) }}</h3>
              </div>
              <span class="mf-kpi-icon is-warning"><i class="fas fa-tools"></i></span>
            </div>
            <a href="{{ route('medfix') }}" class="mf-kpi-link">รายละเอียด <i class="fas fa-arrow-right"></i></a>
          </div>
        </div>
        <div class="col-lg-3 col-6">
          <div class="mf-kpi">
            <div class="mf-kpi-top">
              <div>
                <p class="mf-kpi-label">รายการสินทรัพย์</p>
                <h3 class="mf-kpi-value">{{ number_format($inventory_count) }}</h3>
              </div>
              <span class="mf-kpi-icon is-success"><i class="fas fa-boxes"></i></span>
            </div>
            <a href="/inventorys_index" class="mf-kpi-link">รายละเอียด <i class="fas fa-arrow-right"></i></a>
          </div>
        </div>
        <div class="col-lg-3 col-6">
          <div class="mf-kpi">
            <div class="mf-kpi-top">
              <div>
                <p class="mf-kpi-label">{{ $isAll ? 'โครงการจัดซื้อ' : 'โครงการของหน่วย' }}</p>
                <h3 class="mf-kpi-value">{{ number_format($project_count) }}</h3>
              </div>
              <span class="mf-kpi-icon is-primary"><i class="fas fa-file-signature"></i></span>
            </div>
            <a href="/projects_index" class="mf-kpi-link">รายละเอียด <i class="fas fa-arrow-right"></i></a>
          </div>
        </div>
        <div class="col-lg-3 col-6">
          <div class="mf-kpi">
            <div class="mf-kpi-top">
              <div>
                <p class="mf-kpi-label">{{ $isAll ? 'ผู้ใช้งาน' : 'ผู้ใช้งานในหน่วย' }}</p>
                <h3 class="mf-kpi-value">{{ number_format($user_count) }}</h3>
              </div>
              <span class="mf-kpi-icon is-info"><i class="fas fa-users"></i></span>
            </div>
            @role('superadmin')
            <a href="{{ route('users.permissions.index') }}" class="mf-kpi-link">รายละเอียด <i class="fas fa-arrow-right"></i></a>
            @else
            {{-- หน้าสิทธิ์ผู้ใช้เปิดได้เฉพาะ superadmin (เดิม admin กดแล้วเจอ 403) --}}
            <span class="mf-kpi-link text-muted">นับตามหน่วย</span>
            @endrole
          </div>
        </div>
      </div>

      <!-- MAIN HIGHLIGHT (เลือกกอง + กราฟ) -->
      <div class="row main-highlight">
        <div class="col-12">
          <div class="card card-outline card-info">
            <div class="card-header text-center">
              <h3 class="card-title font-weight-bold">ประเภทสินทรัพย์ตามกอง</h3>
            </div>
            <div class="card-body">
              <div class="gong-select-wrap mb-3">
                <span class="mf-pair">{{-- 2.15.10: ป้าย+ช่องเลือกไม่แยกบรรทัดกันบนมือถือ --}}
                <label for="gongSelect" class="mb-0">เลือกกอง:</label>
                <select id="gongSelect" class="form-control form-control-sm">
                  <option value="" selected disabled>— เลือกกอง —</option>
                  @foreach($gongs as $gong)
                    <option value="{{ $gong }}">{{ $gong }}</option>
                  @endforeach
                </select>
                </span>
                <span class="mf-pair">
                <label for="groupSelect" class="mb-0">กลุ่ม:</label>
                <select id="groupSelect" class="form-control form-control-sm">
                  <option value="all" selected>ทั้งหมด (รวมตามกลุ่ม)</option>
                  @foreach (\App\Support\InventoryTypeCatalog::GROUP_LABELS as $g => $label)
                    <option value="{{ $g }}">{{ $g }}. {{ $label }}</option>
                  @endforeach
                  <option value="0">{{ \App\Support\InventoryTypeCatalog::UNGROUPED_LABEL }}</option>
                </select>
                </span>
              </div>
              <p id="invTypeHint" class="text-center text-muted small mb-2">คลิกแท่งของกลุ่มเพื่อดูประเภทในกลุ่มนั้น</p>
              <div class="chart" id="invTypeWrap" style="position:relative;height:260px;">
                <canvas id="invTypeBar"></canvas>
              </div>
              <p id="invTypeEmpty" class="text-center text-muted my-4" style="display:none">ไม่มีสินทรัพย์ในกลุ่มนี้</p>
            </div>
          </div>
        </div>
      </div>

      <!-- SECOND ROW -->
      <div class="row">
        <!-- Line Chart (สถิติการซ่อม) -->
        <div class="col-md-6">
          <div class="card card-primary">
            <div class="card-header mf-repair-head d-flex align-items-center justify-content-between">
              <h3 class="card-title">สถิติการซ่อม (รายเดือน)</h3>
              <div class="filter-inline">
                <div class="group">
                  <label>ตั้งแต่:</label>
                  <select id="startMonth" class="form-control form-control-sm" aria-label="เดือนเริ่มต้น">
                    @foreach(range(1,12) as $m)
                      <option value="{{ $m }}" @selected($m == $repairRange['start_month'])>{{ getThaiMonthAbbreviation($m) }}</option>
                    @endforeach
                  </select>
                  {{-- value เป็น ค.ศ. (ส่งให้ server) แต่แสดง พ.ศ. ให้ตรงกับส่วนอื่นของระบบ --}}
                  <select id="startYear" class="form-control form-control-sm" aria-label="ปีเริ่มต้น">
                    @foreach(range(now()->year-4, now()->year) as $y)
                      <option value="{{ $y }}" @selected($y == $repairRange['start_year'])>{{ $y + 543 }}</option>
                    @endforeach
                  </select>
                </div>
                <div class="group">
                  <label>ถึง:</label>
                  <select id="endMonth" class="form-control form-control-sm" aria-label="เดือนสิ้นสุด">
                    @foreach(range(1,12) as $m)
                      <option value="{{ $m }}" @selected($m == $repairRange['end_month'])>{{ getThaiMonthAbbreviation($m) }}</option>
                    @endforeach
                  </select>
                  <select id="endYear" class="form-control form-control-sm" aria-label="ปีสิ้นสุด">
                    @foreach(range(now()->year-4, now()->year) as $y)
                      <option value="{{ $y }}" @selected($y == $repairRange['end_year'])>{{ $y + 543 }}</option>
                    @endforeach
                  </select>
                </div>
                <button id="filterBtn" class="btn btn-sm btn-primary">กรองข้อมูล</button>
              </div>
            </div>
            <div class="card-body">
              <p class="mf-chart-sub" id="repairSummary">แจ้งซ่อมในช่วงนี้รวม <strong id="repairTotal">{{ number_format($repairSeries['total']) }}</strong> รายการ (นับทุกสถานะ)</p>
              <div class="alert alert-warning py-1 px-2 text-center" id="repairFilterMsg" role="alert"></div>
              <div class="chart">
                <canvas id="lineChart" style="min-height:250px;height:250px;max-height:300px;"></canvas>
              </div>
            </div>
          </div>
        </div>

        <!-- Common Issues: donut + table -->
        <div class="col-md-6">
          <div class="card">
            <div class="card-header"><h3 class="card-title">ปัญหาที่พบบ่อย · ปี {{ $issueYearBe }}</h3></div>
            @php($issueColors = ['#0c7187', '#14b8a6', '#3aa7c4', '#7fd1c5', '#b6dde8', '#cbd5e1'])
            @if($repairsByIssue->count())
            <div class="card-body pb-0 pt-3">
              <p class="mf-chart-sub">จากงานที่ช่างตรวจแล้ว <strong>{{ number_format($issueTotal) }}</strong> รายการ (ไม่นับงานที่อยู่ระหว่างดำเนินการ)</p>
              <div class="issue-donut-wrap">
                <canvas id="issueDonut" style="min-height:200px;height:210px;max-height:220px;"></canvas>
              </div>
            </div>
            <div class="card-body p-0">
              <table class="table table-striped issue-table mb-0">
                <thead>
                  <tr>
                    <th style="width:2.5rem">#</th><th>ปัญหาที่พบ</th><th>สัดส่วน</th><th class="text-center">จำนวนครั้ง</th><th class="text-center">ร้อยละ</th>
                  </tr>
                </thead>
                <tbody>
                  @foreach($repairsByIssue as $i => $repair)
                    <tr>
                      <td>{{ $i+1 }}</td>
                      {{-- จุดสีตรงกับชิ้นใน donut (6 อันดับแรก ส่วนที่เหลือรวมเป็น "อื่น ๆ" สีเทา) --}}
                      <td><span class="issue-dot" style="background: {{ $issueColors[min($i, 5)] }}"></span>{{ $repair->issue_name }}</td>
                      <td class="issue-bar">
                        <div class="progress progress-xs">
                          <div class="progress-bar mf-progress-bar" style="width: {{ $repair->percentage }}%"></div>
                        </div>
                      </td>
                      <td class="text-center"><span class="badge badge-info">{{ number_format($repair->successful_repairs) }}</span></td>
                      <td class="text-center"><span class="badge badge-neutral">{{ $repair->percentage }}%</span></td>
                    </tr>
                  @endforeach
                </tbody>
              </table>
            </div>
            @else
            <div class="card-body">
              <p class="text-center text-muted my-4" id="issueEmpty">ยังไม่มีงานซ่อมที่ช่างตรวจแล้วในปี {{ $issueYearBe }}</p>
            </div>
            @endif
          </div>
        </div>
      </div> <!-- row -->
    </div>
  </section>
</div>
@endsection

@section('scripts')
<script src="{{ asset('adminlte/plugins/chart.js/Chart.min.js') }}"></script>
<script>
$(function () {
  // ====== ค่ากลางของกราฟ (โทนเดียวกับธีม MEDCAS) ======
  const MF = {
    primary: '#0c7187',
    accent:  '#14b8a6',
    text:    '#64748b',
    grid:    'rgba(100,116,139,.12)',
    tooltipBg: 'rgba(15,23,42,.92)'
  };
  if (typeof Chart !== 'undefined') {
    Chart.defaults.global.defaultFontFamily = "'Kanit', sans-serif";
    Chart.defaults.global.defaultFontColor  = MF.text;
    Chart.defaults.global.defaultFontSize   = 13;
  }
  // tooltip สไตล์เดียวกันทุกกราฟ
  const mfTooltip = {
    backgroundColor: MF.tooltipBg,
    titleFontSize: 13, bodyFontSize: 13,
    titleFontStyle: '600',
    xPadding: 12, yPadding: 10,
    cornerRadius: 8, caretSize: 6,
    displayColors: false
  };

  // ====== LINE CHART (ซ่อม) ======
  const lineCanvas = document.getElementById('lineChart');
  let lineChart;
  if (lineCanvas && typeof Chart !== 'undefined') {
    const labelsInit = @json($repairSeries['labels']);
    const dataInit   = @json($repairSeries['data']);

    // gradient ใต้เส้น โทน teal จาง ๆ
    const lineCtx = lineCanvas.getContext('2d');
    const lineGradient = lineCtx.createLinearGradient(0, 0, 0, 280);
    lineGradient.addColorStop(0, 'rgba(20,184,166,0.25)');
    lineGradient.addColorStop(1, 'rgba(20,184,166,0.02)');

    lineChart = new Chart(lineCtx, {
      type: 'line',
      data: {
        labels: labelsInit,
        datasets: [{
          label: 'จำนวนการแจ้งซ่อม',
          borderColor: MF.accent,
          borderWidth: 3,
          backgroundColor: lineGradient,
          pointBackgroundColor: '#fff',
          pointBorderColor: MF.accent,
          pointBorderWidth: 2.5,
          pointRadius: 4.5,
          pointHoverRadius: 7,
          pointHoverBackgroundColor: MF.accent,
          pointHoverBorderColor: '#fff',
          data: dataInit,
          fill: true,
          lineTension: 0.35,
          cubicInterpolationMode: 'monotone' // กันเส้นโค้งเกินจริง (ลงต่ำกว่า 0 / สูงเกินค่าจริง)
        }]
      },
      options: {
        responsive: true, maintainAspectRatio: false,
        legend: { display: false },
        tooltips: Object.assign({}, mfTooltip, {
          callbacks: { label: (t) => ` แจ้งซ่อม ${Number(t.yLabel).toLocaleString()} รายการ` }
        }),
        scales: {
          xAxes: [{ gridLines: { display:false }, ticks: { padding: 8 } }],
          yAxes: [{
            ticks: { beginAtZero:true, precision:0, padding: 10, maxTicksLimit: 6 },
            gridLines: { color: MF.grid, zeroLineColor: MF.grid, drawBorder: false }
          }]
        }
      }
    });
  }

  // กรองข้อมูลช่วงเดือน (ใช้ relative URL ป้องกัน Mixed Content)
  const repairMsg = document.getElementById('repairFilterMsg');
  const repairTotal = document.getElementById('repairTotal');
  const showRepairMsg = (text) => {
    if (!repairMsg) return;
    repairMsg.textContent = text || '';
    repairMsg.style.display = text ? 'block' : 'none';
  };
  $('#filterBtn').on('click', async () => {
    const sm = +$('#startMonth').val(), sy = +$('#startYear').val();
    const em = +$('#endMonth').val(),   ey = +$('#endYear').val();
    // เช็กฝั่งหน้าจอก่อน (server ก็ตรวจซ้ำ)
    if (sy * 12 + sm > ey * 12 + em) {
      showRepairMsg('เดือนเริ่มต้นต้องไม่อยู่หลังเดือนสิ้นสุด');
      return;
    }
    const params = new URLSearchParams({ start_month: sm, start_year: sy, end_month: em, end_year: ey });
    const btn = document.getElementById('filterBtn');
    btn.disabled = true;
    try {
      const base = @json(route('dashboard.repairs.filter', [], false)); // << relative
      const res  = await fetch(`${base}?${params}`, { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } });
      const json = await res.json().catch(() => ({}));
      if (!res.ok) {
        showRepairMsg(json.message || 'โหลดข้อมูลไม่สำเร็จ ลองใหม่อีกครั้ง');
        return;
      }
      showRepairMsg('');
      if (repairTotal) repairTotal.textContent = Number(json.total || 0).toLocaleString();
      if (lineChart) {
        lineChart.data.labels = json.labels || [];
        lineChart.data.datasets[0].data = json.data || [];
        lineChart.update();
      }
    } catch (e) {
      console.error('กรองสถิติการซ่อมล้มเหลว:', e);
      showRepairMsg('โหลดข้อมูลไม่สำเร็จ ลองใหม่อีกครั้ง');
    } finally {
      btn.disabled = false;
    }
  });

  // ====== DONUT (ปัญหาที่พบบ่อย — 5-6 อันดับแรก + อื่น ๆ) ======
  const donutCanvas = document.getElementById('issueDonut');
  if (donutCanvas && typeof Chart !== 'undefined') {
    // 6 อันดับแรก + รวมที่เหลือเป็น "อื่น ๆ" ให้ donut ครบ 100% ตรงกับตาราง
    @php($issueRowsJs = $repairsByIssue->map(fn ($r) => ['name' => $r->issue_name, 'n' => $r->successful_repairs])->values())
    const issueRows = @json($issueRowsJs);
    const issueTop = issueRows.slice(0, 5 + (issueRows.length === 6 ? 1 : 0));
    const issueRest = issueRows.slice(issueTop.length).reduce((a, r) => a + r.n, 0);
    const issueLabels = issueTop.map(r => r.name).concat(issueRest ? ['อื่น ๆ'] : []);
    const issueData   = issueTop.map(r => r.n).concat(issueRest ? [issueRest] : []);
    if (issueLabels.length) {
      new Chart(donutCanvas.getContext('2d'), {
        type: 'doughnut',
        data: {
          labels: issueLabels,
          datasets: [{
            data: issueData,
            backgroundColor: @json($issueColors),
            borderColor: '#fff',
            borderWidth: 2,
            hoverBorderColor: '#fff'
          }]
        },
        options: {
          responsive: true, maintainAspectRatio: false,
          cutoutPercentage: 70,
          legend: { display: false }, // ตารางด้านล่างทำหน้าที่เป็น legend อยู่แล้ว
          tooltips: Object.assign({}, mfTooltip, {
            callbacks: {
              label: (t, d) => {
                const v = d.datasets[0].data[t.index] || 0;
                const total = d.datasets[0].data.reduce((a, b) => a + b, 0) || 1;
                const pct = (v / total * 100).toFixed(1).replace(/\.0$/, '');
                return ` ${d.labels[t.index]}: ${v.toLocaleString()} ครั้ง (${pct}%)`;
              }
            }
          })
        }
      });
    }
  }

  // ====== BAR CHART (ประเภทสินทรัพย์ ตามกอง + กลุ่ม) — แท่งแนวนอน ชื่ออยู่ซ้าย อ่านง่าย ======
  const gongSelect  = document.getElementById('gongSelect');
  const groupSelect = document.getElementById('groupSelect');
  const barCanvas   = document.getElementById('invTypeBar');
  const barWrap     = document.getElementById('invTypeWrap');
  const barHint     = document.getElementById('invTypeHint');
  const barEmpty    = document.getElementById('invTypeEmpty');
  if (!barCanvas) return;
  const barCtx = barCanvas.getContext('2d');

  // gradient โทน navy-teal เดิมของธีม (แนวนอน: เข้มที่ปลายแท่ง)
  const gradient = barCtx.createLinearGradient(0, 0, 900, 0);
  gradient.addColorStop(0, 'rgba(20,184,166,0.45)');
  gradient.addColorStop(1, 'rgba(12,113,135,0.92)');

  let barFull = [], barKeys = [], barMode = 'groups';

  // ตัวเลขที่ปลายแท่ง
  const valueLabels = {
    afterDatasetsDraw(chart) {
      const ctx = chart.ctx;
      ctx.save();
      ctx.font = '600 12px Sarabun, sans-serif';
      ctx.fillStyle = '#0c4a57';
      ctx.textBaseline = 'middle';
      chart.data.datasets.forEach((ds, i) => {
        chart.getDatasetMeta(i).data.forEach((bar, idx) => {
          const v = ds.data[idx];
          if (v === undefined) return;
          ctx.fillText(Number(v).toLocaleString(), bar._model.x + 6, bar._model.y);
        });
      });
      ctx.restore();
    }
  };

  let invTypeBarChart = new Chart(barCtx, {
    type: 'horizontalBar',
    plugins: [valueLabels],
    data: { labels: [], datasets: [{
      label: 'จำนวนสินทรัพย์',
      data: [], backgroundColor: gradient,
      borderColor: 'transparent', borderWidth: 0,
      maxBarThickness: 28, barPercentage: 0.8, categoryPercentage: 0.8,
      hoverBackgroundColor: 'rgba(12,113,135,1)'
    }]},
    options: {
      responsive: true, maintainAspectRatio: false,
      layout: { padding: { right: 48 } },
      animation: { duration: 700, easing: 'easeOutQuart' },
      legend: { display: false },
      tooltips: Object.assign({}, mfTooltip, {
        callbacks: {
          title: (items) => barFull[items[0].index] || items[0].yLabel,
          label: (t) => ` จำนวน ${Number(t.xLabel).toLocaleString()} รายการ`
        }
      }),
      scales: {
        xAxes: [{ ticks: { beginAtZero: true, precision: 0, maxTicksLimit: 8 },
          gridLines: { color: MF.grid, zeroLineColor: MF.grid, drawBorder: false } }],
        yAxes: [{ gridLines: { display: false },
          ticks: { autoSkip: false, padding: 6, callback: (v) => {
            const max = window.innerWidth < 576 ? 12 : 28; // จอมือถือ: ย่อชื่อ (ชื่อเต็มดูใน tooltip)
            return String(v).length > max ? String(v).slice(0, max - 1) + '…' : v;
          } } }]
      },
      onClick: (evt, els) => {
        if (barMode !== 'groups' || !els.length) return;
        const key = barKeys[els[0]._index];
        if (key === undefined) return;
        groupSelect.value = String(key);
        loadInvTypeCounts();
      },
      onHover: (evt, els) => { barCanvas.style.cursor = (barMode === 'groups' && els.length) ? 'pointer' : 'default'; },
      hover: { animationDuration: 300 }
    }
  });

  async function loadInvTypeCounts() {
    const gong = gongSelect ? gongSelect.value : '';
    if (!gong) return;
    const group = groupSelect ? groupSelect.value : 'all';
    const base = @json(route('dashboard.invTypeCounts', [], false)); // << relative
    const url  = `${base}?gong=${encodeURIComponent(gong)}&group=${encodeURIComponent(group)}`;
    try {
      const res  = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' }});
      const json = await res.json();
      barMode = json.mode || 'groups';
      barFull = json.full || [];
      barKeys = json.keys || [];
      const labels = json.labels || [];
      // ความสูงตามจำนวนแท่ง: ไม่เบียด ไม่โล่ง
      barWrap.style.height = Math.max(180, labels.length * 38 + 60) + 'px';
      const empty = !(json.data || []).some((v) => v > 0);
      barEmpty.style.display = empty ? '' : 'none';
      barWrap.style.display  = empty ? 'none' : '';
      barHint.style.display  = barMode === 'groups' ? '' : 'none';
      invTypeBarChart.data.labels = labels;
      invTypeBarChart.data.datasets[0].data = json.data || [];
      invTypeBarChart.resize();
      invTypeBarChart.update();
    } catch (e) { console.error('โหลดข้อมูล inv_type ล้มเหลว:', e); }
  }

  if (gongSelect) {
    gongSelect.addEventListener('change', loadInvTypeCounts);
    groupSelect?.addEventListener('change', loadInvTypeCounts);
    const firstVal = gongSelect.querySelector('option[value]:not([disabled])')?.value;
    if (firstVal) { gongSelect.value = firstVal; loadInvTypeCounts(); }
  }
});
</script>
@endsection
