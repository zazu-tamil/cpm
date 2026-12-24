<script src="<?php echo base_url('asset/plugins/echarts/echarts.min.js'); ?>"></script>
<script>
(function ($) {
  'use strict';

  var $root = $('#dashV2Root');
  var API_URL = $root.data('api');
  var LATEST_DATE = String($root.data('latest-date'));
  var CURRENT_DATA = null;
  var AUTO_TIMER = null;

  var MODE = {
    prod: 'daily',
    rej: 'pareto',
    mould: 'eff',
    mix: 'grade',
    lab: 'sand',
    stores: 'pur'
  };

  var CHARTS = {
    prod: null,
    rej: null,
    mould: null,
    grade: null,
    sparkLiq: null,
    sparkMould: null,
    sparkRej: null,
    sparkDesp: null
  };

  function esc(str) {
    return String(str === null || str === undefined ? '' : str)
      .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
  }

  function fmtNum(n, dec) {
    var v = parseFloat(n);
    if (isNaN(v)) v = 0;
    return v.toLocaleString('en-IN', {
      minimumFractionDigits: dec || 0,
      maximumFractionDigits: dec || 0
    });
  }

  function shiftDate(ymd, deltaDays) {
    var p = ymd.split('-');
    var d = new Date(Date.UTC(+p[0], +p[1] - 1, +p[2]));
    d.setUTCDate(d.getUTCDate() + deltaDays);
    return d.toISOString().slice(0, 10);
  }

  function renderDelta($el, curr, prev, inverseGood) {
    var c = parseFloat(curr) || 0;
    var p = parseFloat(prev) || 0;
    if (p === 0 && c === 0) {
      $el.attr('class', 'v2-delta v2-delta-flat').text('— 0%');
      return;
    }
    if (p === 0) {
      $el.attr('class', 'v2-delta ' + (inverseGood ? 'v2-delta-down' : 'v2-delta-up')).text('New');
      return;
    }
    var pct = ((c - p) / Math.abs(p)) * 100;
    var arrow = pct > 0 ? '▲' : (pct < 0 ? '▼' : '—');
    var isGood = inverseGood ? (pct <= 0) : (pct >= 0);
    var cls = Math.abs(pct) < 0.05 ? 'v2-delta-flat' : (isGood ? 'v2-delta-up' : 'v2-delta-down');
    $el.attr('class', 'v2-delta ' + cls).text(arrow + ' ' + Math.abs(pct).toFixed(1) + '%');
  }

  function initChart(key, elId) {
    var el = document.getElementById(elId);
    if (!el) return null;
    if (!CHARTS[key]) {
      CHARTS[key] = echarts.init(el);
    }
    return CHARTS[key];
  }

  function renderSpark(key, elId, seriesData, color) {
    var ch = initChart(key, elId);
    if (!ch) return;
    ch.setOption({
      grid: { left: 2, right: 2, top: 3, bottom: 3 },
      xAxis: { type: 'category', show: false, data: seriesData.map(function (_, i) { return i; }) },
      yAxis: { type: 'value', show: false },
      tooltip: { show: false },
      series: [{
        type: 'line',
        data: seriesData.length ? seriesData : [0, 0],
        smooth: true,
        symbol: 'none',
        lineStyle: { color: color, width: 2 },
        areaStyle: { color: color, opacity: 0.14 }
      }]
    }, true);
  }

  function renderAlerts(alerts) {
    var $box = $('#v2Alerts').empty();
    (alerts || []).forEach(function (a) {
      $box.append(
        '<a class="v2-alert-pill v2-alert-' + esc(a.level) + '" href="' + esc(a.url) + '">' +
        '<i class="fa ' + esc(a.icon) + '"></i> ' + esc(a.text) + '</a>'
      );
    });
  }

  function renderKpis(d) {
    var k = d.kpi, p = d.kpi_prev, s = d.snapshots;
    var daily = d.daily || [];
    var tail = daily.slice(-14);

    $('#kpiLiqMt').text(fmtNum(k.liq_metal_mt, 3));
    $('#kpiPouredMt').text(fmtNum(k.poured_mt, 3));
    $('#kpiYieldPct').text(fmtNum(k.yield_pct, 1) + '%');
    $('#barYield').css('width', Math.min(100, k.yield_pct) + '%');
    renderDelta($('#deltaLiq'), k.liq_metal_mt, p.liq_metal_mt, false);
    renderSpark('sparkLiq', 'sparkLiq', tail.map(function (r) { return r.liq_mt; }), '#d97706');

    $('#kpiProdBox').text(fmtNum(k.produced_box, 0));
    $('#kpiPlanBox').text(fmtNum(k.planned_box, 0));
    $('#kpiEff').text(fmtNum(k.avg_eff, 2));
    $('#barAttain').css('width', Math.min(100, k.attainment_pct) + '%');
    renderDelta($('#deltaMould'), k.produced_box, p.produced_box, false);
    renderSpark('sparkMould', 'sparkMould', tail.map(function (r) { return r.produced_box; }), '#2563eb');

    $('#kpiRejPct').text(fmtNum(k.tot_rej_pct, 2));
    $('#kpiIntRej').text(fmtNum(k.int_rej_mt, 3));
    $('#kpiCustRej').text(fmtNum(k.cust_rej_mt, 3));
    $('#barRej').css('width', Math.min(100, (k.tot_rej_pct / 7) * 100) + '%');
    renderDelta($('#deltaRej'), k.tot_rej_pct, p.tot_rej_pct, true);
    renderSpark('sparkRej', 'sparkRej', tail.map(function (r) { return r.rej_mt; }), '#dc2626');

    $('#kpiDespMt').text(fmtNum(k.despatch_mt, 3));
    $('#kpiDespDc').text(fmtNum(k.despatch_dc_cnt, 0));
    $('#kpiOpenWo').text(fmtNum(s.open_wo_count, 0));
    var despRatio = k.poured_mt > 0 ? Math.min(100, (k.despatch_mt / k.poured_mt) * 100) : 0;
    $('#barDesp').css('width', despRatio + '%');
    renderDelta($('#deltaDesp'), k.despatch_mt, p.despatch_mt, false);
    renderSpark('sparkDesp', 'sparkDesp', tail.map(function (r) { return r.desp_mt; }), '#059669');

    $('#kpiMsStock').text(fmtNum(s.ms_stock_qty, 0));
    $('#kpiReworkQ').text(fmtNum(s.rework_pending_qty, 0));
    $('#kpiSdcQ').text(fmtNum(s.pending_sdc_count, 0));
    $('#kpiBdBadge').text('BD: ' + fmtNum(k.breakdown_hrs, 1) + 'h');

    $('#kpiPurIn').text(fmtNum(k.pur_inward_cnt, 0));
    $('#kpiCoreStk').text(fmtNum(s.core_stock_qty, 0));
    $('#kpiPendQc').text(fmtNum(s.pending_inward_qc, 0));
    $('#kpiPatOut').text('Pat Out: ' + fmtNum(s.patterns_out_net, 0));

    // Pipeline stages
    $('#pipeWo').text(fmtNum(s.open_wo_count, 0));
    $('#pipeWoSub').text(fmtNum(s.open_wo_mt, 2) + ' MT backlog');
    $('#pipePat').text(fmtNum(s.active_patterns, 0));
    $('#pipePatSub').text(fmtNum(s.core_stock_qty, 0) + ' core pcs');
    $('#pipeMould').text(fmtNum(k.attainment_pct, 1) + '%');
    $('#pipeMouldSub').text(fmtNum(k.produced_box, 0) + ' / ' + fmtNum(k.planned_box, 0) + ' boxes');
    $('#pipeMelt').text(fmtNum(k.heat_count, 0) + ' heats');
    $('#pipeMeltSub').text(fmtNum(k.poured_mt, 2) + ' MT poured');
    $('#pipeQc').text(fmtNum(k.tot_rej_pct, 2) + '%');
    $('#pipeQcSub').text(fmtNum(k.tot_rej_mt, 2) + ' MT rejected');
    $('#pipeMs').text(fmtNum(s.ms_stock_qty, 0));
    $('#pipeMsSub').text(fmtNum(s.rework_pending_qty, 0) + ' rework queue');
    $('#pipeDesp').text(fmtNum(k.despatch_mt, 2) + ' MT');
    $('#pipeDespSub').text(fmtNum(k.despatch_dc_cnt, 0) + ' DCs issued');
  }

  function renderProdChart(d) {
    var ch = initChart('prod', 'chartProdTrend');
    if (!ch) return;
    var rows = MODE.prod === 'monthly' ? (d.monthly_12m || []) : (d.daily || []);
    ch.setOption({
      tooltip: { trigger: 'axis', axisPointer: { type: 'shadow' } },
      legend: { top: 0, textStyle: { fontSize: 11 } },
      grid: { left: 46, right: 48, top: 36, bottom: 28 },
      xAxis: { type: 'category', data: rows.map(function (r) { return r.label; }), axisLabel: { fontSize: 10, color: '#64748b' } },
      yAxis: [
        { type: 'value', name: 'MT', nameTextStyle: { fontSize: 10 }, axisLabel: { fontSize: 10, color: '#64748b' }, splitLine: { lineStyle: { color: '#f1f5f9' } } },
        { type: 'value', name: 'Yield %', max: 100, nameTextStyle: { fontSize: 10 }, axisLabel: { fontSize: 10, formatter: '{value}%', color: '#64748b' }, splitLine: { show: false } }
      ],
      series: [
        { name: 'Liquid Metal', type: 'bar', data: rows.map(function (r) { return r.liq_mt; }), itemStyle: { color: '#f59e0b', borderRadius: [3, 3, 0, 0] } },
        { name: 'Poured Casting', type: 'bar', data: rows.map(function (r) { return r.poured_mt; }), itemStyle: { color: '#2563eb', borderRadius: [3, 3, 0, 0] } },
        { name: 'Despatch', type: 'bar', data: rows.map(function (r) { return r.desp_mt; }), itemStyle: { color: '#059669', borderRadius: [3, 3, 0, 0] } },
        { name: 'Yield %', type: 'line', yAxisIndex: 1, smooth: true, data: rows.map(function (r) { return r.yield_pct; }), itemStyle: { color: '#0f172a' }, lineStyle: { width: 2, type: 'dashed' } }
      ]
    }, true);
  }

  function renderRejChart(d) {
    var ch = initChart('rej', 'chartRejSuite');
    if (!ch) return;

    if (MODE.rej === 'pareto') {
      var rows = d.pareto || [];
      ch.setOption({
        tooltip: { trigger: 'axis', axisPointer: { type: 'shadow' } },
        legend: { top: 0, textStyle: { fontSize: 11 } },
        grid: { left: 44, right: 44, top: 34, bottom: 54 },
        xAxis: {
          type: 'category',
          data: rows.map(function (r) { return r.defect_name.length > 12 ? r.defect_name.slice(0, 12) + '…' : r.defect_name; }),
          axisLabel: { rotate: 28, fontSize: 10, color: '#64748b' }
        },
        yAxis: [
          { type: 'value', name: 'MT', nameTextStyle: { fontSize: 10 }, axisLabel: { fontSize: 10 }, splitLine: { lineStyle: { color: '#f1f5f9' } } },
          { type: 'value', name: 'Cum %', max: 100, nameTextStyle: { fontSize: 10 }, axisLabel: { fontSize: 10, formatter: '{value}%' }, splitLine: { show: false } }
        ],
        series: [
          { name: 'Rejection MT', type: 'bar', data: rows.map(function (r) { return r.rej_mt; }), itemStyle: { color: '#dc2626', borderRadius: [3, 3, 0, 0] } },
          { name: 'Cumulative %', type: 'line', yAxisIndex: 1, smooth: true, data: rows.map(function (r) { return r.cum_pct; }), itemStyle: { color: '#1e293b' }, lineStyle: { width: 2 } }
        ]
      }, true);
    } else if (MODE.rej === 'trend12') {
      var m = d.monthly_12m || [];
      ch.setOption({
        tooltip: { trigger: 'axis', axisPointer: { type: 'shadow' } },
        legend: { top: 0, textStyle: { fontSize: 11 } },
        grid: { left: 44, right: 16, top: 34, bottom: 28 },
        xAxis: { type: 'category', data: m.map(function (r) { return r.label; }), axisLabel: { fontSize: 10 } },
        yAxis: { type: 'value', name: 'MT', axisLabel: { fontSize: 10 }, splitLine: { lineStyle: { color: '#f1f5f9' } } },
        series: [
          { name: 'Internal Rej', type: 'bar', stack: 'tot', data: m.map(function (r) { return r.int_rej_mt; }), itemStyle: { color: '#dc2626' } },
          { name: 'Customer Rej', type: 'bar', stack: 'tot', data: m.map(function (r) { return r.cust_rej_mt; }), itemStyle: { color: '#f97316', borderRadius: [3, 3, 0, 0] } }
        ]
      }, true);
    } else {
      var p = (d.top_rej_pat || []).slice().reverse();
      ch.setOption({
        tooltip: { trigger: 'axis', axisPointer: { type: 'shadow' } },
        grid: { left: 115, right: 24, top: 14, bottom: 24 },
        xAxis: { type: 'value', name: 'MT', axisLabel: { fontSize: 10 }, splitLine: { lineStyle: { color: '#f1f5f9' } } },
        yAxis: {
          type: 'category',
          data: p.map(function (r) { return r.pattern_item.length > 16 ? r.pattern_item.slice(0, 16) + '…' : r.pattern_item; }),
          axisLabel: { fontSize: 10, color: '#334155' }
        },
        series: [{
          name: 'Rejection MT',
          type: 'bar',
          data: p.map(function (r) { return parseFloat(r.rej_mt); }),
          itemStyle: { color: '#b91c1c', borderRadius: [0, 3, 3, 0] }
        }]
      }, true);
    }
  }

  function renderMouldChart(d) {
    var ch = initChart('mould', 'chartMouldEff');
    if (!ch) return;
    var rows = d.daily || [];
    if (MODE.mould === 'eff') {
      ch.setOption({
        tooltip: { trigger: 'axis', axisPointer: { type: 'shadow' } },
        legend: { top: 0, textStyle: { fontSize: 11 } },
        grid: { left: 46, right: 44, top: 36, bottom: 28 },
        xAxis: { type: 'category', data: rows.map(function (r) { return r.label; }), axisLabel: { fontSize: 10 } },
        yAxis: [
          { type: 'value', name: 'Boxes', axisLabel: { fontSize: 10 }, splitLine: { lineStyle: { color: '#f1f5f9' } } },
          { type: 'value', name: 'Eff', axisLabel: { fontSize: 10 }, splitLine: { show: false } }
        ],
        series: [
          { name: 'Planned Box', type: 'bar', data: rows.map(function (r) { return r.planned_box; }), itemStyle: { color: '#cbd5e1', borderRadius: [3, 3, 0, 0] } },
          { name: 'Produced Box', type: 'bar', data: rows.map(function (r) { return r.produced_box; }), itemStyle: { color: '#2563eb', borderRadius: [3, 3, 0, 0] } },
          {
            name: 'Productivity',
            type: 'line',
            yAxisIndex: 1,
            smooth: true,
            data: rows.map(function (r) { return r.eff; }),
            itemStyle: { color: '#059669' },
            lineStyle: { width: 2 },
            markLine: {
              symbol: 'none',
              lineStyle: { color: '#dc2626', type: 'dashed', width: 1.5 },
              label: { formatter: 'Target 3.75', fontSize: 10, color: '#dc2626' },
              data: [{ yAxis: 3.75 }]
            }
          }
        ]
      }, true);
    } else {
      ch.setOption({
        tooltip: { trigger: 'axis', axisPointer: { type: 'shadow' } },
        grid: { left: 44, right: 18, top: 28, bottom: 28 },
        xAxis: { type: 'category', data: rows.map(function (r) { return r.label; }), axisLabel: { fontSize: 10 } },
        yAxis: { type: 'value', name: 'Hours', axisLabel: { fontSize: 10 }, splitLine: { lineStyle: { color: '#f1f5f9' } } },
        series: [{
          name: 'Breakdown Hrs',
          type: 'bar',
          data: rows.map(function (r) { return r.bd_hrs; }),
          itemStyle: { color: '#d97706', borderRadius: [3, 3, 0, 0] }
        }]
      }, true);
    }
  }

  function renderMixPanel(d) {
    if (MODE.mix === 'grade') {
      $('#chartGradeMix').show();
      $('#mrmPanel').hide();
      var ch = initChart('grade', 'chartGradeMix');
      if (!ch) return;
      var gm = d.grade_mix || [];
      ch.setOption({
        tooltip: { trigger: 'item', formatter: '{b}: {c} MT ({d}%)' },
        legend: { bottom: 0, textStyle: { fontSize: 10 }, type: 'scroll' },
        color: ['#2563eb', '#d97706', '#059669', '#7c3aed', '#dc2626', '#0284c7', '#475569', '#f97316'],
        series: [{
          name: 'Metal Grade',
          type: 'pie',
          radius: ['42%', '70%'],
          center: ['50%', '44%'],
          label: { show: false },
          itemStyle: { borderColor: '#fff', borderWidth: 2 },
          data: gm.length ? gm : [{ name: 'No Data', value: 0 }]
        }]
      }, true);
      ch.resize();
    } else {
      $('#chartGradeMix').hide();
      var $mrm = $('#mrmPanel').show().empty();
      var list = d.mrm_targets || [];
      if (!list.length) {
        $mrm.html('<div class="text-center text-muted" style="padding:30px;">No active MRM targets configured.</div>');
        return;
      }
      $mrm.append('<div class="text-muted" style="font-size:11px;margin-bottom:6px;">Active Target Window: <strong>' + esc(list[0].frm_date) + '</strong> to <strong>' + esc(list[0].to_date) + '</strong></div>');
      list.forEach(function (t) {
        $mrm.append(
          '<div class="v2-mrm-row">' +
          '<div class="v2-mrm-top"><span>' + esc(t.name) + '</span><strong class="v2-num">' + esc(t.raw || '—') + '</strong></div>' +
          '</div>'
        );
      });
    }
  }

  function renderTables(d) {
    // Top Customers
    var $c = $('#tblTopCust').empty();
    if (!(d.top_cust || []).length) {
      $c.html('<tr><td colspan="3" class="text-center text-muted">No data for selected range</td></tr>');
    } else {
      d.top_cust.forEach(function (r) {
        $c.append(
          '<tr>' +
          '<td>' + esc(r.company_name) + ' <span class="v2-badge v2-badge-info">' + esc(r.metric_label) + '</span></td>' +
          '<td class="text-right v2-num"><strong>' + fmtNum(r.desp_mt, 2) + '</strong></td>' +
          '<td class="text-right v2-num">' + fmtNum(r.dc_cnt, 0) + '</td>' +
          '</tr>'
        );
      });
    }

    var ops = d.ops || {};
    // Sand Tests
    var $s = $('#tblSand').empty();
    (ops.sand_tests || []).forEach(function (r) {
      $s.append(
        '<tr>' +
        '<td class="v2-num">' + esc(r.planning_date) + '</td>' +
        '<td>' + esc(r.shift) + '</td>' +
        '<td class="text-right v2-num">' + esc(r.moi) + '</td>' +
        '<td class="text-right v2-num">' + esc(r.com) + '</td>' +
        '<td class="text-right v2-num">' + esc(r.permeability) + '</td>' +
        '</tr>'
      );
    });
    if (!(ops.sand_tests || []).length) {
      $s.html('<tr><td colspan="5" class="text-center text-muted">No sand tests found</td></tr>');
    }

    // Pattern movements
    var $p = $('#tblPat').empty();
    (ops.pattern_moves || []).forEach(function (r) {
      var cls = r.pattern_in_out_type === 'Outward' ? 'v2-badge-warn' : 'v2-badge-ok';
      $p.append(
        '<tr>' +
        '<td class="v2-num">' + esc(r.pattern_in_out_date) + '</td>' +
        '<td>' + esc(r.pattern_item || 'Pattern') + '</td>' +
        '<td><span class="v2-badge ' + cls + '">' + esc(r.pattern_in_out_type) + '</span></td>' +
        '<td class="text-right v2-num">' + fmtNum(r.qty, 0) + '</td>' +
        '</tr>'
      );
    });

    // Purchase inwards
    var $pur = $('#tblPur').empty();
    (ops.recent_inwards || []).forEach(function (r) {
      var cls = r.qc_status === 'Tested' ? 'v2-badge-ok' : 'v2-badge-warn';
      $pur.append(
        '<tr>' +
        '<td class="v2-num">' + esc(r.inward_date) + '</td>' +
        '<td>' + esc(r.item_name) + '</td>' +
        '<td class="text-right v2-num">' + fmtNum(r.supplied_qty, 0) + '</td>' +
        '<td><span class="v2-badge ' + cls + '">' + esc(r.qc_status) + '</span></td>' +
        '</tr>'
      );
    });

    // Pending Sub-Contractor DCs
    var $sdc = $('#tblSdc').empty();
    (ops.pending_subcon || []).forEach(function (r) {
      $sdc.append(
        '<tr>' +
        '<td class="v2-num"><strong>#' + esc(r.dc_no) + '</strong></td>' +
        '<td>' + esc(r.vendor_name) + '</td>' +
        '<td class="v2-num">' + esc(r.despatch_date) + '</td>' +
        '<td class="text-right v2-num">' + fmtNum(r.total_qty, 0) + '</td>' +
        '</tr>'
      );
    });
    if (!(ops.pending_subcon || []).length) {
      $sdc.html('<tr><td colspan="4" class="text-center text-muted">No pending DCs</td></tr>');
    }
  }

  function applyRoleHighlight(roleId) {
    var rid = String(roleId);
    $('[data-role]').removeClass('v2-role-highlight');
    if (rid === '1') return;
    $('[data-role]').each(function () {
      var list = String($(this).data('role')).split(',');
      if (list.indexOf(rid) !== -1) {
        $(this).addClass('v2-role-highlight');
      }
    });
  }

  function loadData(forceRefresh) {
    $root.addClass('v2-loading');
    $.ajax({
      url: API_URL,
      type: 'GET',
      dataType: 'json',
      data: {
        from_date: $('#v2From').val(),
        to_date: $('#v2To').val(),
        customer_id: $('#v2Customer').val(),
        grade_id: $('#v2Grade').val(),
        refresh: forceRefresh ? 1 : 0
      }
    }).done(function (res) {
      CURRENT_DATA = res;
      renderAlerts(res.alerts);
      renderKpis(res);
      renderProdChart(res);
      renderRejChart(res);
      renderMouldChart(res);
      renderMixPanel(res);
      renderTables(res);
      var tag = res.meta.cached ? ' (cached)' : '';
      $('#v2LastUpdated').text(res.meta.generated_at.slice(11, 19) + tag);
    }).fail(function (xhr) {
      var msg = (xhr.responseJSON && xhr.responseJSON.error) ? xhr.responseJSON.error : 'Unable to load dashboard data.';
      $('#v2Alerts').html('<span class="v2-alert-pill v2-alert-danger"><i class="fa fa-warning"></i> ' + esc(msg) + '</span>');
    }).always(function () {
      $root.removeClass('v2-loading');
    });
  }

  // Preset buttons
  $('.v2-presets .btn').on('click', function () {
    $('.v2-presets .btn').removeClass('active');
    $(this).addClass('active');
    var preset = $(this).data('preset');
    var to = LATEST_DATE;
    var from = to.slice(0, 8) + '01';
    if (preset === 'last_7d')  from = shiftDate(to, -6);
    if (preset === 'last_30d') from = shiftDate(to, -29);
    if (preset === 'last_90d') from = shiftDate(to, -89);
    if (preset === 'ytd') {
      var yr = parseInt(to.slice(0, 4), 10);
      var mo = parseInt(to.slice(5, 7), 10);
      from = (mo >= 4 ? yr : yr - 1) + '-04-01';
    }
    $('#v2From').val(from);
    $('#v2To').val(to);
    loadData(false);
  });

  $('#v2From, #v2To, #v2Customer, #v2Grade').on('change', function () {
    loadData(false);
  });

  $('#v2RefreshBtn').on('click', function () { loadData(true); });

  $('#v2RoleSwitch').on('change', function () {
    var val = $(this).val();
    $('#v2RoleBadge').text($(this).find('option:selected').text().replace('View: ', ''));
    applyRoleHighlight(val);
  });

  $('#v2AutoRefresh').on('change', function () {
    if (AUTO_TIMER) { clearInterval(AUTO_TIMER); AUTO_TIMER = null; }
    if (this.checked) {
      AUTO_TIMER = setInterval(function () { loadData(true); }, 60000);
    }
  });

  // Tab switchers
  $('.v2-tabs .v2-tab-btn').on('click', function () {
    var $btn = $(this);
    var group = $btn.closest('.v2-tabs').data('group');
    var mode = $btn.data('mode');
    $btn.siblings().removeClass('active');
    $btn.addClass('active');
    MODE[group] = mode;

    if (group === 'lab') {
      $('#wrapSandTbl').toggle(mode === 'sand');
      $('#wrapPatTbl').toggle(mode === 'pat');
    } else if (group === 'stores') {
      $('#wrapPurTbl').toggle(mode === 'pur');
      $('#wrapSdcTbl').toggle(mode === 'sdc');
    } else if (CURRENT_DATA) {
      if (group === 'prod') renderProdChart(CURRENT_DATA);
      if (group === 'rej') renderRejChart(CURRENT_DATA);
      if (group === 'mould') renderMouldChart(CURRENT_DATA);
      if (group === 'mix') renderMixPanel(CURRENT_DATA);
    }
  });

  $(window).on('resize', function () {
    Object.keys(CHARTS).forEach(function (k) {
      if (CHARTS[k]) CHARTS[k].resize();
    });
  });

  applyRoleHighlight($root.data('user-role'));
  loadData(false);
})(jQuery);
</script>
