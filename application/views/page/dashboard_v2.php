<?php include_once(VIEWPATH . '/inc/header.php'); ?>
<link rel="stylesheet" href="<?php echo base_url('asset/css/dashboard-v2.css') . '?v=' . (@filemtime(FCPATH . 'asset/css/dashboard-v2.css') ?: '2'); ?>">

<section class="content v2-wrap" id="dashV2Root"
         data-api="<?php echo site_url('dash-v2/api-data'); ?>"
         data-default-from="<?php echo html_escape($default_from); ?>"
         data-default-to="<?php echo html_escape($default_to); ?>"
         data-latest-date="<?php echo html_escape($latest_date); ?>"
         data-user-role="<?php echo (int) $user_role; ?>">

  <!-- ZONE A: Sticky Command Bar -->
  <div class="v2-command-bar">
    <div class="v2-brand">
      <span class="v2-brand-icon"><i class="fa fa-industry"></i></span>
      <div>
        <h2>Foundry Control Tower <span class="label label-primary" style="font-size:9px;vertical-align:middle;">V2</span></h2>
        <small>
          Role: <strong id="v2RoleBadge"><?php echo html_escape($role_name); ?></strong>
          &middot; Active Data thru <strong><?php echo date('d M Y', strtotime($latest_date)); ?></strong>
        </small>
      </div>
    </div>

    <div class="v2-filters">
      <div class="btn-group v2-presets" role="group" aria-label="Date presets">
        <button type="button" class="btn active" data-preset="active_month">Active Month</button>
        <button type="button" class="btn" data-preset="last_7d">7D</button>
        <button type="button" class="btn" data-preset="last_30d">30D</button>
        <button type="button" class="btn" data-preset="last_90d">90D</button>
        <button type="button" class="btn" data-preset="ytd">FY/YTD</button>
      </div>

      <input type="date" id="v2From" class="form-control" value="<?php echo html_escape($default_from); ?>" title="From Date">
      <input type="date" id="v2To" class="form-control" value="<?php echo html_escape($default_to); ?>" title="To Date">

      <select id="v2Customer" class="form-control" style="max-width:165px;">
        <option value="0">All Customers</option>
        <?php foreach ($customers as $c) { ?>
          <option value="<?php echo (int) $c['customer_id']; ?>"><?php echo html_escape($c['company_name']); ?></option>
        <?php } ?>
      </select>

      <select id="v2Grade" class="form-control" style="max-width:125px;">
        <option value="0">All Grades</option>
        <?php foreach ($grades as $g) { ?>
          <option value="<?php echo (int) $g['grade_id']; ?>"><?php echo html_escape($g['grade_name']); ?></option>
        <?php } ?>
      </select>

      <?php if ((int) $user_role === 1) { ?>
      <select id="v2RoleSwitch" class="form-control" style="max-width:130px;" title="Preview Role View">
        <?php foreach ($roles_map as $rid => $rname) { ?>
          <option value="<?php echo (int) $rid; ?>" <?php echo ($rid === 1) ? 'selected' : ''; ?>>View: <?php echo html_escape($rname); ?></option>
        <?php } ?>
      </select>
      <?php } ?>

      <button type="button" id="v2RefreshBtn" class="btn btn-primary btn-xs" style="height:30px;padding:0 10px;border-radius:6px;" title="Force refresh">
        <i class="fa fa-refresh"></i>
      </button>

      <label class="v2-meta-strip" style="margin:0;cursor:pointer;" title="Auto-refresh every 60s">
        <input type="checkbox" id="v2AutoRefresh" style="margin:0;"> 60s
      </label>

      <span class="v2-meta-strip">
        <i class="fa fa-clock-o"></i> <span id="v2LastUpdated">Loading...</span>
      </span>
    </div>
  </div>

  <!-- ZONE B: Live Exception & Action Ticker -->
  <div class="v2-alerts" id="v2Alerts">
    <span class="v2-alert-pill v2-alert-info"><i class="fa fa-spinner fa-spin"></i> Scanning plant exceptions...</span>
  </div>

  <!-- ZONE C: 6 Smart KPI Pulse Cards -->
  <div class="v2-kpi-grid" id="v2KpiGrid">
    <!-- 1. Liquid Metal & Yield -->
    <div class="v2-kpi-card" data-role="1,3" style="--accent:#d97706;--accent-soft:#fef3c7;">
      <div class="v2-kpi-head">
        <span class="v2-kpi-label">Liquid Metal &amp; Yield</span>
        <span class="v2-kpi-icon"><i class="fa fa-fire"></i></span>
      </div>
      <div class="v2-kpi-value v2-num"><span id="kpiLiqMt">0.000</span><span class="v2-kpi-unit">MT</span></div>
      <div class="v2-kpi-sub v2-num">Poured: <strong id="kpiPouredMt">0.000</strong> MT &middot; Yield: <strong id="kpiYieldPct">0%</strong></div>
      <div class="v2-kpi-foot">
        <span class="v2-delta v2-delta-flat" id="deltaLiq">--</span>
        <div class="v2-spark" id="sparkLiq"></div>
      </div>
      <div class="v2-progress-mini" title="Casting Yield %"><span id="barYield" style="width:0%;"></span></div>
    </div>

    <!-- 2. Moulding Productivity -->
    <div class="v2-kpi-card" data-role="1,2" style="--accent:#2563eb;--accent-soft:#dbeafe;">
      <div class="v2-kpi-head">
        <span class="v2-kpi-label">Moulding Output</span>
        <span class="v2-kpi-icon"><i class="fa fa-cubes"></i></span>
      </div>
      <div class="v2-kpi-value v2-num"><span id="kpiProdBox">0</span><span class="v2-kpi-unit">boxes</span></div>
      <div class="v2-kpi-sub v2-num">Plan: <strong id="kpiPlanBox">0</strong> &middot; Eff: <strong id="kpiEff">0.00</strong> <small>(target 3.75)</small></div>
      <div class="v2-kpi-foot">
        <span class="v2-delta v2-delta-flat" id="deltaMould">--</span>
        <div class="v2-spark" id="sparkMould"></div>
      </div>
      <div class="v2-progress-mini" title="Plan Attainment %"><span id="barAttain" style="width:0%;"></span></div>
    </div>

    <!-- 3. Total Rejection % -->
    <div class="v2-kpi-card" data-role="1,2,3,6" style="--accent:#dc2626;--accent-soft:#fee2e2;">
      <div class="v2-kpi-head">
        <span class="v2-kpi-label">Total Rejection</span>
        <span class="v2-kpi-icon"><i class="fa fa-exclamation-triangle"></i></span>
      </div>
      <div class="v2-kpi-value v2-num"><span id="kpiRejPct">0.00</span><span class="v2-kpi-unit">%</span></div>
      <div class="v2-kpi-sub v2-num">Int: <strong id="kpiIntRej">0.000</strong> &middot; Cust: <strong id="kpiCustRej">0.000</strong> MT</div>
      <div class="v2-kpi-foot">
        <span class="v2-delta v2-delta-flat" id="deltaRej">--</span>
        <div class="v2-spark" id="sparkRej"></div>
      </div>
      <div class="v2-progress-mini" title="Rejection vs 7% ceiling"><span id="barRej" style="width:0%;"></span></div>
    </div>

    <!-- 4. Net Despatch & Backlog -->
    <div class="v2-kpi-card" data-role="1,4" style="--accent:#059669;--accent-soft:#d1fae5;">
      <div class="v2-kpi-head">
        <span class="v2-kpi-label">Customer Despatch</span>
        <span class="v2-kpi-icon"><i class="fa fa-truck"></i></span>
      </div>
      <div class="v2-kpi-value v2-num"><span id="kpiDespMt">0.000</span><span class="v2-kpi-unit">MT</span></div>
      <div class="v2-kpi-sub v2-num">DCs: <strong id="kpiDespDc">0</strong> &middot; Open WO: <strong id="kpiOpenWo">0</strong></div>
      <div class="v2-kpi-foot">
        <span class="v2-delta v2-delta-flat" id="deltaDesp">--</span>
        <div class="v2-spark" id="sparkDesp"></div>
      </div>
      <div class="v2-progress-mini"><span id="barDesp" style="width:0%;"></span></div>
    </div>

    <!-- 5. Machine Shop WIP & Rework -->
    <div class="v2-kpi-card" data-role="1,6" style="--accent:#7c3aed;--accent-soft:#ede9fe;">
      <div class="v2-kpi-head">
        <span class="v2-kpi-label">MS Stock &amp; Rework</span>
        <span class="v2-kpi-icon"><i class="fa fa-cogs"></i></span>
      </div>
      <div class="v2-kpi-value v2-num"><span id="kpiMsStock">0</span><span class="v2-kpi-unit">pcs</span></div>
      <div class="v2-kpi-sub v2-num">Rework Queue: <strong id="kpiReworkQ">0</strong> pcs &middot; Pending SDC: <strong id="kpiSdcQ">0</strong></div>
      <div class="v2-kpi-foot">
        <span class="v2-delta v2-delta-flat" id="kpiBdBadge">BD: 0h</span>
        <a href="<?php echo site_url('ms-stock-report'); ?>" class="text-xs" style="font-size:11px;font-weight:600;">Details &rarr;</a>
      </div>
      <div class="v2-progress-mini"><span style="width:60%;"></span></div>
    </div>

    <!-- 6. Core & Stores Readiness -->
    <div class="v2-kpi-card" data-role="1,2,5" style="--accent:#0284c7;--accent-soft:#e0f2fe;">
      <div class="v2-kpi-head">
        <span class="v2-kpi-label">Core &amp; Stores</span>
        <span class="v2-kpi-icon"><i class="fa fa-archive"></i></span>
      </div>
      <div class="v2-kpi-value v2-num"><span id="kpiPurIn">0</span><span class="v2-kpi-unit">inwards</span></div>
      <div class="v2-kpi-sub v2-num">Core Stock: <strong id="kpiCoreStk">0</strong> &middot; Pend QC: <strong id="kpiPendQc">0</strong></div>
      <div class="v2-kpi-foot">
        <span class="v2-delta v2-delta-flat" id="kpiPatOut">Pat Out: 0</span>
        <a href="<?php echo site_url('stock-report'); ?>" class="text-xs" style="font-size:11px;font-weight:600;">Stock &rarr;</a>
      </div>
      <div class="v2-progress-mini"><span style="width:70%;"></span></div>
    </div>
  </div>

  <!-- ZONE D: End-to-End Foundry Flow Pipeline -->
  <div class="v2-card">
    <div class="v2-card-header">
      <h3 class="v2-card-title"><i class="fa fa-random text-blue"></i> End-to-End Foundry Value Stream</h3>
      <small class="text-muted">Click any stage to drill into its module register</small>
    </div>
    <div class="v2-card-body">
      <div class="v2-pipeline">
        <a class="v2-stage" href="<?php echo site_url('work-order-list'); ?>" style="--accent:#475569;">
          <div class="v2-stage-num">Stage 1</div>
          <div class="v2-stage-name"><i class="fa fa-file-text-o"></i> Open Orders</div>
          <div class="v2-stage-metric v2-num" id="pipeWo">0</div>
          <div class="v2-stage-sub v2-num" id="pipeWoSub">0.00 MT backlog</div>
        </a>
        <a class="v2-stage" href="<?php echo site_url('pattern-in-out-list-v2'); ?>" style="--accent:#0284c7;">
          <div class="v2-stage-num">Stage 2</div>
          <div class="v2-stage-name"><i class="fa fa-puzzle-piece"></i> Pattern &amp; Core</div>
          <div class="v2-stage-metric v2-num" id="pipePat">0</div>
          <div class="v2-stage-sub v2-num" id="pipePatSub">0 core stock</div>
        </a>
        <a class="v2-stage" href="<?php echo site_url('moulding-heatcode-log'); ?>" style="--accent:#2563eb;">
          <div class="v2-stage-num">Stage 3</div>
          <div class="v2-stage-name"><i class="fa fa-cubes"></i> Moulding</div>
          <div class="v2-stage-metric v2-num" id="pipeMould">0%</div>
          <div class="v2-stage-sub v2-num" id="pipeMouldSub">0 / 0 boxes</div>
        </a>
        <a class="v2-stage" href="<?php echo site_url('melting-log'); ?>" style="--accent:#d97706;">
          <div class="v2-stage-num">Stage 4</div>
          <div class="v2-stage-name"><i class="fa fa-fire"></i> Melting</div>
          <div class="v2-stage-metric v2-num" id="pipeMelt">0</div>
          <div class="v2-stage-sub v2-num" id="pipeMeltSub">0.00 MT poured</div>
        </a>
        <a class="v2-stage" href="<?php echo site_url('quality-check'); ?>" style="--accent:#dc2626;">
          <div class="v2-stage-num">Stage 5</div>
          <div class="v2-stage-name"><i class="fa fa-check-square-o"></i> QC Inspection</div>
          <div class="v2-stage-metric v2-num" id="pipeQc">0%</div>
          <div class="v2-stage-sub v2-num" id="pipeQcSub">0.00 MT rejected</div>
        </a>
        <a class="v2-stage" href="<?php echo site_url('ms-despatch-list'); ?>" style="--accent:#7c3aed;">
          <div class="v2-stage-num">Stage 6</div>
          <div class="v2-stage-name"><i class="fa fa-cogs"></i> Machine Shop</div>
          <div class="v2-stage-metric v2-num" id="pipeMs">0</div>
          <div class="v2-stage-sub v2-num" id="pipeMsSub">0 rework pending</div>
        </a>
        <a class="v2-stage" href="<?php echo site_url('customer-despatch'); ?>" style="--accent:#059669;">
          <div class="v2-stage-num">Stage 7</div>
          <div class="v2-stage-name"><i class="fa fa-truck"></i> Despatch</div>
          <div class="v2-stage-metric v2-num" id="pipeDesp">0.00</div>
          <div class="v2-stage-sub v2-num" id="pipeDespSub">0 DCs issued</div>
        </a>
      </div>
    </div>
  </div>

  <!-- ZONE E: 2x2 Interactive Analytics Grid (Apache ECharts) -->
  <div class="row">
    <!-- E1: Production, Despatch & Yield Trend -->
    <div class="col-md-7">
      <div class="v2-card" data-role="1,3,4">
        <div class="v2-card-header">
          <h3 class="v2-card-title"><i class="fa fa-bar-chart text-yellow"></i> Production, Despatch &amp; Yield %</h3>
          <div class="v2-tabs" data-group="prod">
            <button type="button" class="v2-tab-btn active" data-mode="daily">Daily</button>
            <button type="button" class="v2-tab-btn" data-mode="monthly">12M Rolling</button>
          </div>
        </div>
        <div class="v2-card-body">
          <div id="chartProdTrend" class="v2-chart"></div>
        </div>
      </div>
    </div>

    <!-- E2: Rejection Intelligence Suite -->
    <div class="col-md-5">
      <div class="v2-card" data-role="1,2,3,6">
        <div class="v2-card-header">
          <h3 class="v2-card-title"><i class="fa fa-pie-chart text-red"></i> Rejection Intelligence</h3>
          <div class="v2-tabs" data-group="rej">
            <button type="button" class="v2-tab-btn active" data-mode="pareto">Pareto</button>
            <button type="button" class="v2-tab-btn" data-mode="trend12">Int vs Cust</button>
            <button type="button" class="v2-tab-btn" data-mode="patterns">Top Patterns</button>
          </div>
        </div>
        <div class="v2-card-body">
          <div id="chartRejSuite" class="v2-chart"></div>
        </div>
      </div>
    </div>
  </div>

  <div class="row">
    <!-- E3: Moulding Efficiency & Downtime -->
    <div class="col-md-7">
      <div class="v2-card" data-role="1,2">
        <div class="v2-card-header">
          <h3 class="v2-card-title"><i class="fa fa-tachometer text-blue"></i> Moulding Plan vs Actual &amp; Productivity</h3>
          <div class="v2-tabs" data-group="mould">
            <button type="button" class="v2-tab-btn active" data-mode="eff">Boxes &amp; Eff</button>
            <button type="button" class="v2-tab-btn" data-mode="bd">Breakdown Hrs</button>
          </div>
        </div>
        <div class="v2-card-body">
          <div id="chartMouldEff" class="v2-chart"></div>
        </div>
      </div>
    </div>

    <!-- E4: Grade Mix Donut / MRM Scorecard -->
    <div class="col-md-5">
      <div class="v2-card" data-role="1,3">
        <div class="v2-card-header">
          <h3 class="v2-card-title"><i class="fa fa-bullseye text-green"></i> Quality &amp; MRM Benchmarks</h3>
          <div class="v2-tabs" data-group="mix">
            <button type="button" class="v2-tab-btn active" data-mode="grade">Grade Mix</button>
            <button type="button" class="v2-tab-btn" data-mode="mrm">MRM Targets</button>
          </div>
        </div>
        <div class="v2-card-body">
          <div id="chartGradeMix" class="v2-chart"></div>
          <div id="mrmPanel" style="display:none;max-height:295px;overflow-y:auto;"></div>
        </div>
      </div>
    </div>
  </div>

  <!-- ZONE F: Cross-Module Operational Intelligence (3 Columns) -->
  <div class="row">
    <!-- F1: Top Customers -->
    <div class="col-md-4">
      <div class="v2-card" data-role="1,4">
        <div class="v2-card-header">
          <h3 class="v2-card-title"><i class="fa fa-building-o text-green"></i> Top Customers</h3>
          <a href="<?php echo site_url('customer-wise-despatch-summary'); ?>" class="text-muted" style="font-size:11px;">Report &rarr;</a>
        </div>
        <div class="v2-card-body" style="padding:0;">
          <table class="table v2-table">
            <thead>
              <tr><th>Customer</th><th class="text-right">MT</th><th class="text-right">Count</th></tr>
            </thead>
            <tbody id="tblTopCust"><tr><td colspan="3" class="text-center text-muted">Loading...</td></tr></tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- F2: Lab Sand Tests & Pattern Movements -->
    <div class="col-md-4">
      <div class="v2-card" data-role="1,2,3">
        <div class="v2-card-header">
          <h3 class="v2-card-title"><i class="fa fa-flask text-purple"></i> Lab Sand &amp; Patterns</h3>
          <div class="v2-tabs" data-group="lab">
            <button type="button" class="v2-tab-btn active" data-mode="sand">Sand Log</button>
            <button type="button" class="v2-tab-btn" data-mode="pat">Patterns</button>
          </div>
        </div>
        <div class="v2-card-body" style="padding:0;">
          <div id="wrapSandTbl">
            <table class="table v2-table">
              <thead>
                <tr><th>Date</th><th>Shift</th><th class="text-right">MOI</th><th class="text-right">COM</th><th class="text-right">Perm</th></tr>
              </thead>
              <tbody id="tblSand"><tr><td colspan="5" class="text-center text-muted">Loading...</td></tr></tbody>
            </table>
          </div>
          <div id="wrapPatTbl" style="display:none;">
            <table class="table v2-table">
              <thead>
                <tr><th>Date</th><th>Pattern</th><th>Type</th><th class="text-right">Qty</th></tr>
              </thead>
              <tbody id="tblPat"><tr><td colspan="4" class="text-center text-muted">Loading...</td></tr></tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    <!-- F3: Purchase Inwards & Pending Sub-Contractor DCs -->
    <div class="col-md-4">
      <div class="v2-card" data-role="1,4,5,6">
        <div class="v2-card-header">
          <h3 class="v2-card-title"><i class="fa fa-shopping-cart text-aqua"></i> Stores &amp; Sub-Contractors</h3>
          <div class="v2-tabs" data-group="stores">
            <button type="button" class="v2-tab-btn active" data-mode="pur">Inwards</button>
            <button type="button" class="v2-tab-btn" data-mode="sdc">Pend SDC</button>
          </div>
        </div>
        <div class="v2-card-body" style="padding:0;">
          <div id="wrapPurTbl">
            <table class="table v2-table">
              <thead>
                <tr><th>Date</th><th>Item</th><th class="text-right">Qty</th><th>QC</th></tr>
              </thead>
              <tbody id="tblPur"><tr><td colspan="4" class="text-center text-muted">Loading...</td></tr></tbody>
            </table>
          </div>
          <div id="wrapSdcTbl" style="display:none;">
            <table class="table v2-table">
              <thead>
                <tr><th>DC No</th><th>Vendor</th><th>Date</th><th class="text-right">Qty</th></tr>
              </thead>
              <tbody id="tblSdc"><tr><td colspan="4" class="text-center text-muted">Loading...</td></tr></tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="v2-footer-note">
    MJP Casting ERP &middot; Dashboard v2 Control Tower &middot; Powered by Apache ECharts (offline LAN ready)
    &middot; <a href="<?php echo site_url('dash'); ?>">Switch to Legacy Dashboard v1</a>
  </div>
</section>
<?php include_once(VIEWPATH . 'inc/footer.php'); ?>
