<?php include_once(VIEWPATH . '/inc/header.php'); ?>
<section class="content-header">
  <h1>Breakdown Analysis Report <small>Pareto &amp; Department Downtime</small></h1>
  <ol class="breadcrumb">
    <li><a href="#"><i class="fa fa-print"></i> Reports</a></li>
    <li class="active">Breakdown Analysis Report</li>
  </ol>
</section>

<section class="content">
  <div class="box box-info noprint">
    <div class="box-body">
      <form method="post" action="<?php echo site_url('breakdown-analysis-report'); ?>" class="row">
        <div class="form-group col-md-2">
          <label>From Date</label>
          <input type="date" name="srch_from_date" class="form-control" value="<?php echo html_escape($srch_from_date); ?>" required>
        </div>
        <div class="form-group col-md-2">
          <label>To Date</label>
          <input type="date" name="srch_to_date" class="form-control" value="<?php echo html_escape($srch_to_date); ?>" required>
        </div>
        <div class="form-group col-md-3">
          <label>Department</label>
          <select name="srch_department" class="form-control">
            <option value="">All Departments</option>
            <?php foreach ($dept_opt as $dk => $dl) { ?>
              <option value="<?php echo html_escape($dk); ?>" <?php echo ($srch_department === $dk) ? 'selected' : ''; ?>><?php echo html_escape($dl); ?></option>
            <?php } ?>
          </select>
        </div>
        <div class="form-group col-md-3">
          <label>&nbsp;</label><br>
          <button type="submit" class="btn btn-success"><i class="fa fa-search"></i> Show Report</button>
          <button type="button" id="btnBdCsv" class="btn btn-info"><i class="fa fa-download"></i> CSV</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Summary KPI Row -->
  <div class="row">
    <div class="col-md-3 col-xs-6">
      <div class="small-box bg-red">
        <div class="inner">
          <h3><?php echo count($record_list); ?></h3>
          <p>Total Breakdowns</p>
        </div>
        <div class="icon"><i class="fa fa-wrench"></i></div>
      </div>
    </div>
    <div class="col-md-3 col-xs-6">
      <div class="small-box bg-yellow">
        <div class="inner">
          <h3><?php echo floor($grand_mins / 60) . 'h ' . ($grand_mins % 60) . 'm'; ?></h3>
          <p>Total Downtime (<?php echo (int) $grand_mins; ?> mins)</p>
        </div>
        <div class="icon"><i class="fa fa-clock-o"></i></div>
      </div>
    </div>
    <div class="col-md-6">
      <div class="box box-warning" style="margin-bottom:20px;">
        <div class="box-header with-border"><h3 class="box-title"><i class="fa fa-building-o"></i> Department Summary</h3></div>
        <div class="box-body no-padding">
          <table class="table table-condensed table-bordered" style="margin:0;">
            <thead><tr><th>Department</th><th class="text-center">Events</th><th class="text-right">Downtime</th></tr></thead>
            <tbody>
              <?php if (empty($dept_summary)) { ?>
                <tr><td colspan="3" class="text-center text-muted">No breakdowns in selected range.</td></tr>
              <?php } else { foreach ($dept_summary as $ds) {
                $dm = (int) ($ds['total_mins'] ?? 0);
              ?>
                <tr>
                  <td><strong><?php echo html_escape($ds['department']); ?></strong></td>
                  <td class="text-center"><?php echo (int) $ds['cnt']; ?></td>
                  <td class="text-right"><?php echo floor($dm / 60) . 'h ' . ($dm % 60) . 'm'; ?> (<?php echo $dm; ?>m)</td>
                </tr>
              <?php } } ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

  <!-- Pareto Chart -->
  <div class="box box-primary">
    <div class="box-header with-border">
      <h3 class="box-title"><i class="fa fa-bar-chart"></i> Breakdown Pareto Chart (Minutes &amp; Cumulative %)</h3>
    </div>
    <div class="box-body">
      <div id="chartBdPareto" style="width:100%;height:340px;"></div>
    </div>
  </div>

  <!-- Detailed Log Table -->
  <div class="box box-success">
    <div class="box-header with-border">
      <h3 class="box-title"><i class="fa fa-table"></i> Detailed Breakdown Log (<?php echo count($record_list); ?> records)</h3>
    </div>
    <div class="box-body table-responsive no-padding">
      <table class="table table-bordered table-striped" id="tblBdLog">
        <thead>
          <tr>
            <th>#</th>
            <th>Date</th>
            <th>Department</th>
            <th>Breakdown Type</th>
            <th class="text-center">From</th>
            <th class="text-center">To</th>
            <th class="text-right">Duration (Mins)</th>
            <th>Reason / Remarks</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($record_list)) { ?>
            <tr><td colspan="8" class="text-center text-muted">No breakdown records found for the selected period.</td></tr>
          <?php } else {
            $deptColors = array('Melting' => 'warning', 'Moulding' => 'primary', 'Fettling' => 'danger', 'Core Shop' => 'info');
            foreach ($record_list as $i => $r) {
              $dc = isset($deptColors[$r['department']]) ? $deptColors[$r['department']] : 'default';
          ?>
            <tr>
              <td><?php echo ($i + 1); ?></td>
              <td><?php echo date('d-m-Y', strtotime($r['breakdown_date'])); ?></td>
              <td><span class="label label-<?php echo $dc; ?>"><?php echo html_escape($r['department']); ?></span></td>
              <td><strong><?php echo html_escape($r['breakdown_type_name']); ?></strong></td>
              <td class="text-center"><?php echo html_escape(substr((string) $r['time_from'], 0, 5)); ?></td>
              <td class="text-center"><?php echo html_escape(substr((string) $r['time_to'], 0, 5)); ?></td>
              <td class="text-right"><?php echo (int) ($r['duration_mins'] ?? 0); ?></td>
              <td><?php echo html_escape((string) ($r['remarks'] ?? '')); ?></td>
            </tr>
          <?php } } ?>
        </tbody>
      </table>
    </div>
  </div>
</section>

<script src="<?php echo base_url('asset/plugins/echarts/echarts.min.js'); ?>"></script>
<script>
(function() {
  var pareto = <?php echo json_encode($pareto); ?>;
  var el = document.getElementById('chartBdPareto');
  if (el && typeof echarts !== 'undefined') {
    var ch = echarts.init(el);
    ch.setOption({
      tooltip: { trigger: 'axis', axisPointer: { type: 'shadow' } },
      legend: { top: 0 },
      toolbox: { right: 10, feature: { saveAsImage: { title: 'Save PNG', pixelRatio: 2 } } },
      grid: { left: 55, right: 50, top: 38, bottom: 72 },
      xAxis: {
        type: 'category',
        data: pareto.map(function(p) { return p.type_name; }),
        axisLabel: { rotate: 24, fontSize: 10 }
      },
      yAxis: [
        { type: 'value', name: 'Mins' },
        { type: 'value', name: 'Cum %', max: 100, axisLabel: { formatter: '{value}%' }, splitLine: { show: false } }
      ],
      series: [
        { name: 'Downtime (Mins)', type: 'bar', data: pareto.map(function(p) { return p.total_mins; }), itemStyle: { color: '#dc2626', borderRadius: [4, 4, 0, 0] } },
        { name: 'Cumulative %', type: 'line', yAxisIndex: 1, smooth: true, data: pareto.map(function(p) { return p.cum_pct; }), itemStyle: { color: '#1e293b' }, lineStyle: { width: 2 } }
      ]
    });
    window.addEventListener('resize', function() { ch.resize(); });
  }

  var btn = document.getElementById('btnBdCsv');
  if (btn) {
    btn.addEventListener('click', function() {
      var rows = [['Date','Department','Breakdown Type','From','To','Mins','Remarks']];
      <?php foreach ($record_list as $r) { ?>
        rows.push(<?php echo json_encode(array(
          date('d-m-Y', strtotime($r['breakdown_date'])),
          $r['department'],
          $r['breakdown_type_name'],
          substr((string) $r['time_from'], 0, 5),
          substr((string) $r['time_to'], 0, 5),
          (int) ($r['duration_mins'] ?? 0),
          (string) ($r['remarks'] ?? ''),
        )); ?>);
      <?php } ?>
      var csv = rows.map(function(r) { return r.map(function(v) { return '"' + String(v).replace(/"/g, '""') + '"'; }).join(','); }).join('\n');
      var blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
      var url = URL.createObjectURL(blob);
      var a = document.createElement('a');
      a.href = url; a.download = 'Breakdown-Analysis-Report.csv'; a.click();
      URL.revokeObjectURL(url);
    });
  }
})();
</script>
<?php include_once(VIEWPATH . 'inc/footer.php'); ?>
