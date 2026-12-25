<?php include_once(VIEWPATH . '/inc/header.php'); ?>
<link rel="stylesheet" href="<?php echo base_url('asset/css/dashboard-v2.css'); ?>">
<style>
  .mrm-filter-grid { display: flex; flex-wrap: wrap; align-items: flex-end; gap: 10px; }
  .mrm-filter-grid .fg { display: flex; flex-direction: column; gap: 3px; }
  .mrm-filter-grid label { font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase; margin: 0; }
  .mrm-filter-grid .form-control { width: auto; height: 32px; font-size: 12px; border-radius: 6px; padding: 4px 8px; }
  .mrm-filter-grid input[type="date"].form-control { width: 136px; }
  .mrm-radio-pill { display: inline-flex; background: #f1f5f9; border: 1px solid #cbd5e1; border-radius: 7px; padding: 2px; gap: 2px; height: 32px; align-items: center; }
  .mrm-radio-pill label { margin: 0; padding: 4px 11px; font-size: 11.5px; font-weight: 600; color: #475569; border-radius: 5px; cursor: pointer; text-transform: none; }
  .mrm-radio-pill input { display: none; }
  .mrm-radio-pill input:checked + span { color: #2563eb; font-weight: 700; }
  .mrm-radio-pill label.active { background: #fff; color: #2563eb; box-shadow: 0 1px 3px rgba(15,23,42,.12); }
  .mrm-kpi-4 { display: grid; grid-template-columns: repeat(4, minmax(0,1fr)); gap: 12px; margin-bottom: 14px; }
  @media (max-width: 991px) { .mrm-kpi-4 { grid-template-columns: repeat(2, minmax(0,1fr)); } }
  .mrm-hero-chart { width: 100%; height: 370px; }
  .mrm-gauge { width: 100%; height: 260px; }
  .mrm-overview-grid { display: grid; grid-template-columns: repeat(4, minmax(0,1fr)); gap: 12px; }
  @media (max-width: 1200px) { .mrm-overview-grid { grid-template-columns: repeat(3, minmax(0,1fr)); } }
  @media (max-width: 767px) { .mrm-overview-grid { grid-template-columns: repeat(1, minmax(0,1fr)); } }
  .mrm-ov-card { background: #fff; border: 1px solid #e5e9f0; border-radius: 10px; padding: 13px; cursor: pointer; transition: transform .15s, box-shadow .15s; }
  .mrm-ov-card:hover { transform: translateY(-2px); box-shadow: 0 6px 14px rgba(15,23,42,.08); }
  .mrm-bw-card { border-radius: 8px; padding: 12px 14px; margin-bottom: 10px; border: 1px solid #e5e9f0; }
  .mrm-bw-best { background: #ecfdf5; border-color: #a7f3d0; }
  .mrm-bw-worst { background: #fef2f2; border-color: #fecaca; }
</style>

<section class="content v2-wrap" id="mrmV2Root"
         data-api="<?php echo site_url('mrm-report-v2/data'); ?>"
         data-latest-date="<?php echo html_escape($latest_date); ?>">

  <!-- ZONE A: Filter Command Bar -->
  <div class="v2-card">
    <div class="v2-card-header">
      <div class="v2-brand">
        <span class="v2-brand-icon" style="background:linear-gradient(135deg,#0f766e,#059669);"><i class="fa fa-line-chart"></i></span>
        <div>
          <h2>MRM Analytics Report <span class="label label-success" style="font-size:9px;vertical-align:middle;">V2</span></h2>
          <small>Admin-Only Executive Target vs Actual Suite &middot; Data thru <strong><?php echo date('d M Y', strtotime($latest_date)); ?></strong></small>
        </div>
      </div>
      <div class="btn-group v2-presets" role="group">
        <button type="button" class="btn" data-preset="7d">7D</button>
        <button type="button" class="btn" data-preset="30d">30D</button>
        <button type="button" class="btn" data-preset="90d">90D</button>
        <button type="button" class="btn active" data-preset="6m">6M</button>
        <button type="button" class="btn" data-preset="ytd">FY/YTD</button>
      </div>
    </div>
    <div class="v2-card-body">
      <div class="mrm-filter-grid">
        <div class="fg">
          <label for="mrmFrom">From Date</label>
          <input type="date" id="mrmFrom" class="form-control" value="<?php echo html_escape($default_from); ?>">
        </div>
        <div class="fg">
          <label for="mrmTo">To Date</label>
          <input type="date" id="mrmTo" class="form-control" value="<?php echo html_escape($default_to); ?>">
        </div>
        <div class="fg">
          <label for="mrmType">MRM Target Type</label>
          <select id="mrmType" class="form-control" style="min-width:250px;">
            <option value="0">&#9733; All KPIs Overview (Scorecard)</option>
            <?php foreach ($mrm_types as $t) { ?>
              <option value="<?php echo (int) $t['id']; ?>" <?php echo ((int) $t['id'] === (int) $default_type_id) ? 'selected' : ''; ?>>
                <?php echo html_escape($t['name']); ?>
              </option>
            <?php } ?>
          </select>
        </div>
        <div class="fg">
          <label>View Mode</label>
          <div class="mrm-radio-pill" id="mrmModeWrap">
            <label data-mode="date"><input type="radio" name="mrm_mode" value="date"><span>Date Wise</span></label>
            <label data-mode="month" class="active"><input type="radio" name="mrm_mode" value="month" checked><span>Month Wise</span></label>
          </div>
        </div>
        <div class="fg" style="padding-bottom:5px;">
          <label style="cursor:pointer;text-transform:none;font-size:12px;color:#334155;">
            <input type="checkbox" id="mrmIncCust" value="1" style="vertical-align:middle;margin-top:-2px;"> Include Customer Rejection
          </label>
        </div>
        <div class="fg" style="flex-direction:row;gap:6px;">
          <button type="button" id="mrmLoadBtn" class="btn btn-primary btn-sm" style="height:32px;border-radius:6px;font-weight:600;">
            <i class="fa fa-search"></i> Show Report
          </button>
          <button type="button" id="mrmCsvBtn" class="btn btn-success btn-sm" style="height:32px;border-radius:6px;font-weight:600;" title="Export Table CSV">
            <i class="fa fa-download"></i> CSV
          </button>
        </div>
      </div>
    </div>
  </div>

  <!-- OVERVIEW MODE (All 12 KPIs) -->
  <div id="mrmOverviewWrap" style="display:none;">
    <div class="mrm-overview-grid" id="mrmOverviewGrid"></div>
    <p class="text-muted text-center" style="margin-top:10px;font-size:11px;">Click any KPI card to drill into its interactive chart &amp; breakdown table.</p>
  </div>

  <!-- SINGLE KPI MODE -->
  <div id="mrmSingleWrap">
    <!-- ZONE B: 4 Smart Summary Cards -->
    <div class="mrm-kpi-4">
      <div class="v2-kpi-card" style="--accent:#2563eb;--accent-soft:#dbeafe;">
        <div class="v2-kpi-head"><span class="v2-kpi-label">Actual Performance</span><span class="v2-kpi-icon"><i class="fa fa-bar-chart"></i></span></div>
        <div class="v2-kpi-value v2-num" id="mrmActual">0</div>
        <div class="v2-kpi-sub" id="mrmMetricLabel">--</div>
      </div>
      <div class="v2-kpi-card" style="--accent:#64748b;--accent-soft:#f1f5f9;">
        <div class="v2-kpi-head"><span class="v2-kpi-label">MRM Target</span><span class="v2-kpi-icon"><i class="fa fa-bullseye"></i></span></div>
        <div class="v2-kpi-value v2-num" id="mrmTarget">0</div>
        <div class="v2-kpi-sub" id="mrmTargetRaw">--</div>
      </div>
      <div class="v2-kpi-card" style="--accent:#d97706;--accent-soft:#fef3c7;">
        <div class="v2-kpi-head"><span class="v2-kpi-label">Variance vs Target</span><span class="v2-kpi-icon"><i class="fa fa-exchange"></i></span></div>
        <div class="v2-kpi-value v2-num" id="mrmVariance">0</div>
        <div class="v2-kpi-sub" id="mrmVarHint">--</div>
      </div>
      <div class="v2-kpi-card" id="mrmStatusCard" style="--accent:#059669;--accent-soft:#d1fae5;">
        <div class="v2-kpi-head"><span class="v2-kpi-label">RAG Status</span><span class="v2-kpi-icon"><i class="fa fa-flag"></i></span></div>
        <div class="v2-kpi-value" id="mrmStatusText" style="font-size:20px;">--</div>
        <div class="v2-kpi-sub v2-num" id="mrmHitRate">--</div>
      </div>
    </div>

    <!-- ZONE C: Hero Interactive Chart -->
    <div class="v2-card">
      <div class="v2-card-header">
        <h3 class="v2-card-title"><i class="fa fa-area-chart text-blue"></i> <span id="mrmChartTitle">Actual vs Target</span></h3>
        <div class="v2-tabs" id="mrmChartTabs">
          <button type="button" class="v2-tab-btn active" data-ctype="bar">Bar + Target</button>
          <button type="button" class="v2-tab-btn" data-ctype="area">Area Trend</button>
          <button type="button" class="v2-tab-btn" data-ctype="variance">Variance (±)</button>
        </div>
      </div>
      <div class="v2-card-body">
        <div id="mrmHeroChart" class="mrm-hero-chart"></div>
      </div>
    </div>

    <!-- ZONE D: Gauge & Best/Worst Insights -->
    <div class="row">
      <div class="col-md-5">
        <div class="v2-card">
          <div class="v2-card-header">
            <h3 class="v2-card-title"><i class="fa fa-tachometer text-green"></i> Target Attainment Gauge</h3>
          </div>
          <div class="v2-card-body">
            <div id="mrmGaugeChart" class="mrm-gauge"></div>
          </div>
        </div>
      </div>
      <div class="col-md-7">
        <div class="v2-card">
          <div class="v2-card-header">
            <h3 class="v2-card-title"><i class="fa fa-trophy text-yellow"></i> Period Highlights (Best vs Worst)</h3>
          </div>
          <div class="v2-card-body">
            <div class="mrm-bw-card mrm-bw-best">
              <div class="text-muted" style="font-size:11px;font-weight:700;text-transform:uppercase;"><i class="fa fa-arrow-up text-green"></i> Best Performing Period</div>
              <div style="font-size:20px;font-weight:800;color:#065f46;" id="mrmBestVal">--</div>
              <div style="font-size:12px;color:#047857;" id="mrmBestLabel">--</div>
            </div>
            <div class="mrm-bw-card mrm-bw-worst">
              <div class="text-muted" style="font-size:11px;font-weight:700;text-transform:uppercase;"><i class="fa fa-arrow-down text-red"></i> Lowest / Attention Period</div>
              <div style="font-size:20px;font-weight:800;color:#991b1b;" id="mrmWorstVal">--</div>
              <div style="font-size:12px;color:#b91c1c;" id="mrmWorstLabel">--</div>
            </div>
            <div class="text-muted" style="font-size:11.5px;" id="mrmDirectionNote"></div>
          </div>
        </div>
      </div>
    </div>

    <!-- ZONE E: Breakdown Table -->
    <div class="v2-card">
      <div class="v2-card-header">
        <h3 class="v2-card-title"><i class="fa fa-table text-blue"></i> Period Breakdown</h3>
        <small class="text-muted" id="mrmRowCount">0 periods</small>
      </div>
      <div class="v2-card-body table-responsive" style="padding:0;">
        <table class="table v2-table" id="mrmDataTable">
          <thead>
            <tr>
              <th>#</th>
              <th>Period</th>
              <th class="text-right">Actual</th>
              <th class="text-right">Target</th>
              <th class="text-right">Variance</th>
              <th class="text-right">Attainment %</th>
              <th class="text-center">Status</th>
            </tr>
          </thead>
          <tbody id="mrmTableBody">
            <tr><td colspan="7" class="text-center text-muted">Loading...</td></tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</section>
<?php include_once(VIEWPATH . 'inc/footer.php'); ?>
