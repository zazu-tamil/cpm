<script src="<?php echo base_url('asset/plugins/echarts/echarts.min.js'); ?>"></script>
<script>
(function ($) {
  'use strict';

  var $root = $('#mrmV2Root');
  var API_URL = $root.data('api');
  var LATEST_DATE = String($root.data('latest-date'));
  var CHART_TYPE = 'bar';
  var LAST_DATA = null;
  var heroChart = null;
  var gaugeChart = null;

  function esc(s) {
    return String(s === null || s === undefined ? '' : s)
      .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
  }

  function fmt(v, dec) {
    var n = parseFloat(v);
    if (isNaN(n)) n = 0;
    return n.toLocaleString('en-IN', { minimumFractionDigits: dec, maximumFractionDigits: dec });
  }

  function shiftDate(ymd, deltaDays) {
    var p = ymd.split('-');
    var d = new Date(Date.UTC(+p[0], +p[1] - 1, +p[2]));
    d.setUTCDate(d.getUTCDate() + deltaDays);
    return d.toISOString().slice(0, 10);
  }

  function getMode() {
    return $('input[name="mrm_mode"]:checked').val() || 'month';
  }

  function renderOverview(d) {
    $('#mrmSingleWrap').hide();
    var $grid = $('#mrmOverviewGrid').empty();
    $('#mrmOverviewWrap').show();

    (d.cards || []).forEach(function (c) {
      var badge = c.target > 0
        ? (c.on_track ? '<span class="v2-badge v2-badge-ok">On Track</span>' : '<span class="v2-badge v2-badge-err">Off Track</span>')
        : '<span class="v2-badge v2-badge-info">No Target</span>';
      $grid.append(
        '<div class="mrm-ov-card" data-id="' + c.id + '">' +
        '<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;">' +
        '<span style="font-size:11px;font-weight:700;color:#64748b;text-transform:uppercase;">' + esc(c.name) + '</span>' + badge +
        '</div>' +
        '<div class="v2-num" style="font-size:22px;font-weight:800;color:#1e293b;">' + fmt(c.actual, 2) + '</div>' +
        '<div class="text-muted v2-num" style="font-size:11px;margin-top:4px;">Target: <strong>' + esc(c.target_raw) + '</strong>' +
        (c.lower_is_better ? ' &middot; <em>lower is better</em>' : '') + '</div>' +
        '</div>'
      );
    });
  }

  function renderHero(d) {
    if (!heroChart) heroChart = echarts.init(document.getElementById('mrmHeroChart'));
    var s = d.series || [];
    var labels = s.map(function (r) { return r.label; });
    var actuals = s.map(function (r) {
      return {
        value: r.actual,
        itemStyle: {
          color: r.on_track ? '#059669' : '#dc2626',
          borderRadius: [4, 4, 0, 0]
        }
      };
    });
    var targets = s.map(function (r) { return r.target; });
    var variances = s.map(function (r) {
      var good = d.lower_is_better ? (r.variance <= 0) : (r.variance >= 0);
      return { value: r.variance, itemStyle: { color: good ? '#059669' : '#dc2626' } };
    });

    var series = [];
    if (CHART_TYPE === 'bar') {
      series.push({ name: 'Actual', type: 'bar', data: actuals, barMaxWidth: 38 });
      if (d.target_meta.value > 0) {
        series.push({ name: 'Target', type: 'line', data: targets, smooth: false, symbol: 'circle', symbolSize: 5, lineStyle: { color: '#0f172a', width: 2, type: 'dashed' }, itemStyle: { color: '#0f172a' } });
      }
    } else if (CHART_TYPE === 'area') {
      series.push({
        name: 'Actual', type: 'line', smooth: true,
        data: s.map(function (r) { return r.actual; }),
        lineStyle: { color: '#2563eb', width: 2.5 },
        itemStyle: { color: '#2563eb' },
        areaStyle: { color: new echarts.graphic.LinearGradient(0, 0, 0, 1, [{ offset: 0, color: 'rgba(37,99,235,0.28)' }, { offset: 1, color: 'rgba(37,99,235,0.02)' }]) }
      });
      if (d.target_meta.value > 0) {
        series.push({ name: 'Target', type: 'line', data: targets, symbol: 'none', lineStyle: { color: '#dc2626', width: 2, type: 'dashed' } });
      }
    } else {
      series.push({ name: 'Variance (Actual − Target)', type: 'bar', data: variances, barMaxWidth: 38 });
    }

    heroChart.setOption({
      tooltip: { trigger: 'axis', axisPointer: { type: 'shadow' } },
      legend: { top: 0, textStyle: { fontSize: 11 } },
      toolbox: { right: 10, feature: { saveAsImage: { title: 'Save PNG', pixelRatio: 2 } } },
      grid: { left: 56, right: 24, top: 40, bottom: 56 },
      dataZoom: [
        { type: 'inside', start: 0, end: 100 },
        { type: 'slider', height: 18, bottom: 10 }
      ],
      xAxis: { type: 'category', data: labels, axisLabel: { fontSize: 10, color: '#64748b' } },
      yAxis: { type: 'value', axisLabel: { fontSize: 10, color: '#64748b' }, splitLine: { lineStyle: { color: '#f1f5f9' } } },
      series: series
    }, true);
    heroChart.resize();
  }

  function renderGauge(d) {
    if (!gaugeChart) gaugeChart = echarts.init(document.getElementById('mrmGaugeChart'));
    var pct = Math.min(150, Math.max(0, parseFloat(d.summary.attain_pct) || 0));
    var color = d.summary.on_track ? '#059669' : '#dc2626';
    gaugeChart.setOption({
      series: [{
        type: 'gauge',
        startAngle: 200,
        endAngle: -20,
        min: 0,
        max: 120,
        progress: { show: true, width: 16, itemStyle: { color: color } },
        axisLine: { lineStyle: { width: 16, color: [[1, '#e2e8f0']] } },
        axisTick: { show: false },
        splitLine: { length: 10, lineStyle: { width: 2, color: '#94a3b8' } },
        axisLabel: { distance: 20, fontSize: 10, color: '#64748b' },
        pointer: { show: true, length: '55%', itemStyle: { color: '#1e293b' } },
        detail: { valueAnimation: true, fontSize: 24, fontWeight: 800, color: color, formatter: '{value}%', offsetCenter: [0, '58%'] },
        title: { offsetCenter: [0, '82%'], fontSize: 11, color: '#64748b' },
        data: [{ value: parseFloat(pct.toFixed(1)), name: 'Target Attainment' }]
      }]
    }, true);
    gaugeChart.resize();
  }

  function renderSingle(d) {
    $('#mrmOverviewWrap').hide();
    $('#mrmSingleWrap').show();

    var dec = (d.type_id === 1) ? 0 : 2;
    $('#mrmMetricLabel').text(d.type_name + (d.include_cust_rej ? ' (incl. Customer Rej)' : ''));
    $('#mrmChartTitle').text(d.type_name + ' — ' + (d.mode === 'date' ? 'Date Wise' : 'Month Wise'));
    $('#mrmActual').text(fmt(d.summary.actual, dec));
    $('#mrmTarget').text(fmt(d.summary.target, dec));
    $('#mrmTargetRaw').text('Master Target: ' + d.target_meta.raw + (d.target_meta.to_date ? ' (thru ' + d.target_meta.to_date + ')' : ''));

    var vSign = d.summary.variance > 0 ? '+' : '';
    $('#mrmVariance').text(vSign + fmt(d.summary.variance, dec));
    $('#mrmVarHint').text(d.lower_is_better ? 'Lower than target is favourable' : 'Higher than target is favourable');

    var $sc = $('#mrmStatusCard');
    if (d.summary.target <= 0) {
      $sc.css({ '--accent': '#64748b', '--accent-soft': '#f1f5f9' });
      $('#mrmStatusText').text('No Target').css('color', '#475569');
    } else if (d.summary.on_track) {
      $sc.css({ '--accent': '#059669', '--accent-soft': '#d1fae5' });
      $('#mrmStatusText').text('On Track').css('color', '#059669');
    } else {
      $sc.css({ '--accent': '#dc2626', '--accent-soft': '#fee2e2' });
      $('#mrmStatusText').text('Off Track').css('color', '#dc2626');
    }
    $('#mrmHitRate').text(d.summary.on_track_cnt + ' / ' + d.summary.total_periods + ' periods met target');

    $('#mrmBestVal').text(d.best ? fmt(d.best.actual, dec) : '--');
    $('#mrmBestLabel').text(d.best ? d.best.label + ' (Target: ' + fmt(d.best.target, dec) + ')' : 'No data');
    $('#mrmWorstVal').text(d.worst ? fmt(d.worst.actual, dec) : '--');
    $('#mrmWorstLabel').text(d.worst ? d.worst.label + ' (Target: ' + fmt(d.worst.target, dec) + ')' : 'No data');
    $('#mrmDirectionNote').html('<i class="fa fa-info-circle"></i> ' + (d.lower_is_better ? 'For this KPI, <strong>lower values</strong> indicate better performance (green bars).' : 'For this KPI, <strong>higher values</strong> indicate better performance (green bars).'));

    renderHero(d);
    renderGauge(d);

    var $tb = $('#mrmTableBody').empty();
    var rows = d.series || [];
    $('#mrmRowCount').text(rows.length + ' period(s)');
    if (!rows.length) {
      $tb.html('<tr><td colspan="7" class="text-center text-muted">No records found for the selected range.</td></tr>');
      return;
    }
    rows.forEach(function (r, idx) {
      var badge = r.target > 0
        ? (r.on_track ? '<span class="v2-badge v2-badge-ok">Met</span>' : '<span class="v2-badge v2-badge-err">Missed</span>')
        : '<span class="v2-badge v2-badge-info">—</span>';
      var varTxt = (r.variance > 0 ? '+' : '') + fmt(r.variance, dec);
      $tb.append(
        '<tr>' +
        '<td>' + (idx + 1) + '</td>' +
        '<td><strong>' + esc(r.label) + '</strong></td>' +
        '<td class="text-right v2-num">' + fmt(r.actual, dec) + '</td>' +
        '<td class="text-right v2-num">' + fmt(r.target, dec) + '</td>' +
        '<td class="text-right v2-num">' + varTxt + '</td>' +
        '<td class="text-right v2-num">' + fmt(r.attain, 1) + '%</td>' +
        '<td class="text-center">' + badge + '</td>' +
        '</tr>'
      );
    });
  }

  function loadReport() {
    $root.addClass('v2-loading');
    $.ajax({
      url: API_URL,
      type: 'GET',
      dataType: 'json',
      data: {
        from_date: $('#mrmFrom').val(),
        to_date: $('#mrmTo').val(),
        type_id: $('#mrmType').val(),
        mode: getMode(),
        include_cust_rej: $('#mrmIncCust').is(':checked') ? 1 : 0
      }
    }).done(function (res) {
      LAST_DATA = res;
      if (res.overview) renderOverview(res);
      else renderSingle(res);
    }).fail(function (xhr) {
      var msg = (xhr.responseJSON && xhr.responseJSON.error) ? xhr.responseJSON.error : 'Unable to load MRM report data.';
      $('#mrmTableBody').html('<tr><td colspan="7" class="text-center text-red">' + esc(msg) + '</td></tr>');
    }).always(function () {
      $root.removeClass('v2-loading');
    });
  }

  $('#mrmModeWrap label').on('click', function () {
    $('#mrmModeWrap label').removeClass('active');
    $(this).addClass('active');
    $(this).find('input').prop('checked', true);
    loadReport();
  });

  $('.v2-presets .btn').on('click', function () {
    $('.v2-presets .btn').removeClass('active');
    $(this).addClass('active');
    var p = $(this).data('preset');
    var to = LATEST_DATE;
    var from = to.slice(0, 8) + '01';
    if (p === '7d')  from = shiftDate(to, -6);
    if (p === '30d') from = shiftDate(to, -29);
    if (p === '90d') from = shiftDate(to, -89);
    if (p === '6m')  from = shiftDate(to, -180).slice(0, 8) + '01';
    if (p === 'ytd') {
      var yr = parseInt(to.slice(0, 4), 10);
      var mo = parseInt(to.slice(5, 7), 10);
      from = (mo >= 4 ? yr : yr - 1) + '-04-01';
    }
    $('#mrmFrom').val(from);
    $('#mrmTo').val(to);
    loadReport();
  });

  $('#mrmLoadBtn, #mrmType, #mrmIncCust').on('click change', function (e) {
    if (e.type === 'click' && this.id !== 'mrmLoadBtn') return;
    loadReport();
  });

  $('#mrmChartTabs .v2-tab-btn').on('click', function () {
    $(this).siblings().removeClass('active');
    $(this).addClass('active');
    CHART_TYPE = $(this).data('ctype');
    if (LAST_DATA && !LAST_DATA.overview) renderHero(LAST_DATA);
  });

  $(document).on('click', '.mrm-ov-card', function () {
    $('#mrmType').val($(this).data('id'));
    loadReport();
  });

  $('#mrmCsvBtn').on('click', function () {
    if (!LAST_DATA || LAST_DATA.overview || !(LAST_DATA.series || []).length) return;
    var lines = ['Period,Actual,Target,Variance,Attainment %,Status'];
    LAST_DATA.series.forEach(function (r) {
      lines.push([r.label, r.actual, r.target, r.variance, r.attain, r.on_track ? 'Met' : 'Missed'].join(','));
    });
    var blob = new Blob([lines.join('\n')], { type: 'text/csv;charset=utf-8;' });
    var url = URL.createObjectURL(blob);
    var a = document.createElement('a');
    a.href = url;
    a.download = 'MRM-Report-v2.csv';
    a.click();
    URL.revokeObjectURL(url);
  });

  $(window).on('resize', function () {
    if (heroChart) heroChart.resize();
    if (gaugeChart) gaugeChart.resize();
  });

  loadReport();
})(jQuery);
</script>
