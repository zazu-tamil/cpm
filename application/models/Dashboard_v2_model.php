<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Dashboard_v2_model
 * Read-only analytical model powering Dashboard v2 ("Foundry Control Tower").
 * Covers all 11 modules of MJP Casting ERP with parameterized queries.
 */
class Dashboard_v2_model extends CI_Model {

    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Returns latest valid date across core transaction tables so the UI
     * never opens to an empty screen when current calendar month has no entries.
     */
    public function get_latest_active_date()
    {
        $sql = "
            SELECT MAX(dt) AS latest_dt FROM (
                SELECT MAX(melting_date) AS dt FROM melting_heat_log_info WHERE status = 'Active' AND melting_date >= '2020-01-01'
                UNION ALL
                SELECT MAX(planning_date) FROM work_planning_info WHERE status != 'Delete' AND planning_date >= '2020-01-01'
                UNION ALL
                SELECT MAX(despatch_date) FROM customer_despatch_info WHERE status != 'Delete' AND despatch_date >= '2020-01-01'
            ) AS x
        ";
        $row = $this->db->query($sql)->row_array();
        return (!empty($row['latest_dt'])) ? $row['latest_dt'] : date('Y-m-d');
    }

    public function get_customers()
    {
        $sql = "SELECT customer_id, company_name FROM customer_info WHERE status = 'Active' ORDER BY company_name ASC";
        return $this->db->query($sql)->result_array();
    }

    public function get_grades()
    {
        $sql = "
            SELECT
                g.grade_id,
                CASE
                    WHEN gm.grade_master_name IS NOT NULL AND gm.grade_master_name != '' AND gm.grade_master_name != g.grade_name
                    THEN CONCAT(gm.grade_master_name, ' → ', g.grade_name)
                    ELSE g.grade_name
                END AS grade_name
            FROM grade_info AS g
            LEFT JOIN grade_master AS gm ON gm.grade_master_id = g.grade_master_id
            WHERE g.status = 'Active'
            ORDER BY gm.grade_master_name ASC, g.grade_name ASC
        ";
        return $this->db->query($sql)->result_array();
    }

    /**
     * Helper to build optional customer/grade filter clauses on pattern_info alias `p`.
     */
    private function build_filter_sql($customer_id, $grade_id, &$params, $cust_col = 'c.customer_id', $grade_col = 'p.grade')
    {
        $sql = '';
        if ($customer_id > 0) {
            $sql .= " AND {$cust_col} = ? ";
            $params[] = (int) $customer_id;
        }
        if ($grade_id > 0) {
            $sql .= " AND {$grade_col} = ? ";
            $params[] = (int) $grade_id;
        }
        return $sql;
    }

    /**
     * Period summary metrics (used for both current period & previous equal period delta).
     */
    public function get_period_metrics($from, $to, $customer_id = 0, $grade_id = 0)
    {
        // 1. Melting: Liquid Metal, Poured Casting, Heat count
        $params = array($from, $to);
        $flt = $this->build_filter_sql($customer_id, $grade_id, $params, 'wp.customer_id', 'p.grade');
        $sql = "
            SELECT
                COUNT(DISTINCT mh.melting_heat_log_id) AS heat_count,
                ROUND(IFNULL(SUM(mi.pouring_box * (wp.planned_box_wt / NULLIF(wp.planned_box, 0))), 0), 3) AS liq_metal_kg,
                ROUND(IFNULL(SUM(CAST(p.casting_weight AS DECIMAL(14,3)) * mi.pouring_box), 0), 3) AS poured_casting_kg
            FROM melting_heat_log_info AS mh
            INNER JOIN melting_item_info AS mi ON mi.melting_heat_log_id = mh.melting_heat_log_id AND mi.status != 'Delete'
            INNER JOIN work_planning_info AS wp ON wp.work_planning_id = mi.work_planning_id AND wp.status != 'Delete'
            INNER JOIN pattern_info AS p ON p.pattern_id = wp.pattern_id
            WHERE mh.status = 'Active'
              AND mh.melting_date BETWEEN ? AND ?
              {$flt}
        ";
        $melt = $this->db->query($sql, $params)->row_array();

        // 2. Moulding: Planned vs Produced boxes, Avg Man-Hr productivity, Breakdown hours
        $params = array($from, $to);
        $flt = $this->build_filter_sql($customer_id, $grade_id, $params, 'wp.customer_id', 'p.grade');
        $sql = "
            SELECT
                ROUND(IFNULL(SUM(wp.planned_box), 0), 2) AS planned_box,
                ROUND(IFNULL(SUM(ml.produced_box), 0), 2) AS produced_box,
                ROUND(IFNULL(AVG(ml.eff), 0), 2) AS avg_eff,
                ROUND(IFNULL(SUM(ml.bd_sec) / 3600, 0), 2) AS breakdown_hrs
            FROM work_planning_info AS wp
            INNER JOIN pattern_info AS p ON p.pattern_id = wp.pattern_id
            LEFT JOIN (
                SELECT
                    q.work_planning_id,
                    SUM(q.produced_box) AS produced_box,
                    SUM(
                        COALESCE(NULLIF(bl.bd_sec, 0), GREATEST(0, IFNULL(TIME_TO_SEC(TIMEDIFF(q.breakdown_to_time, q.breakdown_from_time)), 0)))
                    ) AS bd_sec,
                    AVG(
                        CASE
                            WHEN q.manpower_comsumption > 0
                             AND (
                                 IFNULL(TIME_TO_SEC(TIMEDIFF(q.pattern_prod_to_time, q.pattern_prod_from_time)), 0)
                                 - COALESCE(NULLIF(bl.bd_sec, 0), GREATEST(0, IFNULL(TIME_TO_SEC(TIMEDIFF(q.breakdown_to_time, q.breakdown_from_time)), 0)))
                             ) > 0
                            THEN (
                                q.produced_box / (
                                    (
                                        TIME_TO_SEC(TIMEDIFF(q.pattern_prod_to_time, q.pattern_prod_from_time))
                                        - COALESCE(NULLIF(bl.bd_sec, 0), GREATEST(0, IFNULL(TIME_TO_SEC(TIMEDIFF(q.breakdown_to_time, q.breakdown_from_time)), 0)))
                                    ) * q.manpower_comsumption
                                )
                            ) * 3600
                            ELSE NULL
                        END
                    ) AS eff
                FROM moulding_log_item_info AS q
                LEFT JOIN (
                    SELECT ref_id, SUM(duration_mins) * 60 AS bd_sec
                    FROM breakdown_log_info
                    WHERE department IN ('Moulding', 'Fettling') AND status = 'Active'
                    GROUP BY ref_id
                ) AS bl ON bl.ref_id = q.moulding_log_item_id
                WHERE q.status = 'Active'
                GROUP BY q.work_planning_id
            ) AS ml ON ml.work_planning_id = wp.work_planning_id
            WHERE wp.status != 'Delete'
              AND wp.planning_date BETWEEN ? AND ?
              {$flt}
        ";
        $mould = $this->db->query($sql, $params)->row_array();

        // 3. Internal Rejection
        $params = array($from, $to);
        $flt = $this->build_filter_sql($customer_id, $grade_id, $params, 'wp.customer_id', 'p.grade');
        $sql = "
            SELECT
                ROUND(IFNULL(SUM(qc.rejection_qty), 0), 2) AS int_rej_qty,
                ROUND(IFNULL(SUM(qc.rejection_qty * CAST(p.piece_weight_per_kg AS DECIMAL(14,3))), 0), 3) AS int_rej_kg
            FROM qc_inspection_info AS qc
            INNER JOIN work_planning_info AS wp ON wp.work_planning_id = qc.work_planning_id AND wp.status != 'Delete'
            INNER JOIN pattern_info AS p ON p.pattern_id = wp.pattern_id
            WHERE qc.status = 'Active'
              AND qc.qc_date BETWEEN ? AND ?
              {$flt}
        ";
        $intRej = $this->db->query($sql, $params)->row_array();

        // 4. Customer Rejection
        $params = array($from, $to);
        $flt = $this->build_filter_sql($customer_id, $grade_id, $params, 'cr.customer_id', 'p.grade');
        $sql = "
            SELECT
                ROUND(IFNULL(SUM(cri.qty), 0), 2) AS cust_rej_qty,
                ROUND(IFNULL(SUM(cri.qty * CAST(p.piece_weight_per_kg AS DECIMAL(14,3))), 0), 3) AS cust_rej_kg
            FROM customer_rejection_info AS cr
            INNER JOIN customer_rejection_itm_info AS cri ON cri.customer_rejection_id = cr.customer_rejection_id AND cri.status = 'Active'
            INNER JOIN pattern_info AS p ON p.pattern_id = cri.pattern_id
            WHERE cr.status = 'Active'
              AND cr.rej_date BETWEEN ? AND ?
              {$flt}
        ";
        $custRej = $this->db->query($sql, $params)->row_array();

        // 5. Customer Despatch
        $params = array($from, $to);
        $flt = $this->build_filter_sql($customer_id, $grade_id, $params, 'cd.customer_id', 'p.grade');
        $sql = "
            SELECT
                COUNT(DISTINCT cd.customer_despatch_id) AS dc_count,
                ROUND(IFNULL(SUM(cdi.qty), 0), 2) AS despatch_qty,
                ROUND(IFNULL(SUM(cdi.qty * CAST(p.piece_weight_per_kg AS DECIMAL(14,3))), 0), 3) AS despatch_kg
            FROM customer_despatch_info AS cd
            INNER JOIN customer_despatch_item_info AS cdi ON cdi.customer_despatch_id = cd.customer_despatch_id AND cdi.status != 'Delete'
            INNER JOIN pattern_info AS p ON p.pattern_id = cdi.pattern_id
            WHERE cd.status != 'Delete'
              AND cd.despatch_date BETWEEN ? AND ?
              {$flt}
        ";
        $desp = $this->db->query($sql, $params)->row_array();

        // 6. Purchase Inward (unfiltered by grade; global raw material metric)
        $params = array($from, $to);
        $sql = "
            SELECT
                COUNT(*) AS inward_count,
                ROUND(IFNULL(SUM(accepted_qty), 0), 2) AS accepted_qty,
                ROUND(IFNULL(SUM(supplied_qty), 0), 2) AS supplied_qty,
                ROUND(IFNULL(SUM(rejected_qty), 0), 2) AS rejected_qty
            FROM purchase_inward_info
            WHERE status != 'Delete'
              AND inward_date BETWEEN ? AND ?
        ";
        $pur = $this->db->query($sql, $params)->row_array();

        $liqKg    = (float) $melt['liq_metal_kg'];
        $pouredKg = (float) $melt['poured_casting_kg'];
        $intRejKg = (float) $intRej['int_rej_kg'];
        $custRejKg= (float) $custRej['cust_rej_kg'];
        $totRejKg = $intRejKg + $custRejKg;
        $despKg   = (float) $desp['despatch_kg'];

        return array(
            'heat_count'       => (int) $melt['heat_count'],
            'liq_metal_mt'     => round($liqKg / 1000, 3),
            'poured_mt'        => round($pouredKg / 1000, 3),
            'yield_pct'        => ($liqKg > 0) ? round(($pouredKg / $liqKg) * 100, 2) : 0,
            'planned_box'      => (float) $mould['planned_box'],
            'produced_box'     => (float) $mould['produced_box'],
            'attainment_pct'   => ((float) $mould['planned_box'] > 0) ? round(((float) $mould['produced_box'] / (float) $mould['planned_box']) * 100, 1) : 0,
            'avg_eff'          => (float) $mould['avg_eff'],
            'breakdown_hrs'    => (float) $mould['breakdown_hrs'],
            'int_rej_mt'       => round($intRejKg / 1000, 3),
            'cust_rej_mt'      => round($custRejKg / 1000, 3),
            'tot_rej_mt'       => round($totRejKg / 1000, 3),
            'int_rej_pct'      => ($pouredKg > 0) ? round(($intRejKg / $pouredKg) * 100, 2) : 0,
            'cust_rej_pct'     => ($pouredKg > 0) ? round(($custRejKg / $pouredKg) * 100, 2) : 0,
            'tot_rej_pct'      => ($pouredKg > 0) ? round(($totRejKg / $pouredKg) * 100, 2) : 0,
            'despatch_mt'      => round($despKg / 1000, 3),
            'despatch_dc_cnt'  => (int) $desp['dc_count'],
            'pur_inward_cnt'   => (int) $pur['inward_count'],
            'pur_accepted_qty' => (float) $pur['accepted_qty'],
            'pur_supplied_qty' => (float) $pur['supplied_qty'],
            'pur_rejected_qty' => (float) $pur['rejected_qty'],
        );
    }

    /**
     * Live stock / queue snapshots (point-in-time across modules).
     */
    public function get_live_snapshots($customer_id = 0, $grade_id = 0)
    {
        // Open Work Order Backlog
        $params = array();
        $flt = $this->build_filter_sql($customer_id, $grade_id, $params, 'wo.customer_id', 'p.grade');
        $sql = "
            SELECT
                COUNT(DISTINCT wo.work_order_id) AS open_wo_count,
                ROUND(IFNULL(SUM(woi.total_weight), 0) / 1000, 3) AS open_wo_mt
            FROM work_order_info AS wo
            LEFT JOIN work_order_items_info AS woi ON woi.work_order_id = wo.work_order_id AND woi.status != 'Delete'
            LEFT JOIN pattern_info AS p ON p.pattern_id = woi.pattern_id
            WHERE wo.status = 'Active'
              {$flt}
        ";
        $wo = $this->db->query($sql, $params)->row_array();

        // Active Patterns & Patterns Currently Out
        $pat = $this->db->query("
            SELECT COUNT(*) AS active_patterns FROM pattern_info WHERE status = 'Active'
        ")->row_array();

        $patOut = $this->db->query("
            SELECT
                IFNULL(SUM(CASE WHEN pattern_in_out_type = 'Outward' THEN qty ELSE 0 END), 0) AS out_qty,
                IFNULL(SUM(CASE WHEN pattern_in_out_type = 'Inward' THEN qty ELSE 0 END), 0) AS in_qty
            FROM pattern_in_out_ward_info
            WHERE status != 'Delete'
        ")->row_array();

        // Core Floor Stock
        $core = $this->db->query("
            SELECT
                COUNT(DISTINCT core_item_id) AS core_items,
                ROUND(IFNULL(SUM(stock_qty), 0), 0) AS core_stock_qty
            FROM core_floor_stock_info
        ")->row_array();

        // Machine Shop Floor Stock
        $msStock = $this->db->query("
            SELECT ROUND(IFNULL(SUM(stock_qty), 0), 0) AS ms_stock_qty FROM ms_floor_stock_info
        ")->row_array();

        // Rework Queue (Inward - Outward)
        $rework = $this->db->query("
            SELECT
                IFNULL(SUM(CASE WHEN r.rework_type = 'Inward' THEN ri.qty ELSE 0 END), 0) AS in_qty,
                IFNULL(SUM(CASE WHEN r.rework_type = 'Outward' THEN ri.qty ELSE 0 END), 0) AS out_qty
            FROM ms_rework_info AS r
            INNER JOIN ms_rework_itm_info AS ri ON ri.ms_rework_id = r.ms_rework_id AND ri.status != 'Delete'
            WHERE r.status != 'Delete'
        ")->row_array();

        // Pending Inward QC Testing
        $qcPending = $this->db->query("
            SELECT COUNT(*) AS pending_qc
            FROM purchase_inward_info AS pi
            LEFT JOIN purchase_inward_testing_info AS pit
                ON pit.purchase_inward_id = pi.purchase_inward_id AND pit.status != 'Delete'
            WHERE pi.status != 'Delete'
              AND pit.purchase_inward_testing_id IS NULL
        ")->row_array();

        // Pending Sub-Contractor DCs (no inward_date recorded yet)
        $subCon = $this->db->query("
            SELECT COUNT(*) AS pending_sdc
            FROM sub_contractor_despatch_info
            WHERE status != 'Delete'
              AND (inward_date IS NULL OR inward_date = '0000-00-00')
        ")->row_array();

        return array(
            'open_wo_count'      => (int) $wo['open_wo_count'],
            'open_wo_mt'         => (float) $wo['open_wo_mt'],
            'active_patterns'    => (int) $pat['active_patterns'],
            'patterns_out_net'   => max(0, round((float) $patOut['out_qty'] - (float) $patOut['in_qty'], 0)),
            'core_items'         => (int) $core['core_items'],
            'core_stock_qty'     => (float) $core['core_stock_qty'],
            'ms_stock_qty'       => (float) $msStock['ms_stock_qty'],
            'rework_in_qty'      => (float) $rework['in_qty'],
            'rework_out_qty'     => (float) $rework['out_qty'],
            'rework_pending_qty' => max(0, round((float) $rework['in_qty'] - (float) $rework['out_qty'], 0)),
            'pending_inward_qc'  => (int) $qcPending['pending_qc'],
            'pending_sdc_count'  => (int) $subCon['pending_sdc'],
        );
    }

    /**
     * Daily trend series for the selected range (sparklines + daily combo chart).
     */
    public function get_daily_trend($from, $to, $customer_id = 0, $grade_id = 0)
    {
        $days = array();

        // Melting daily
        $params = array($from, $to);
        $flt = $this->build_filter_sql($customer_id, $grade_id, $params, 'wp.customer_id', 'p.grade');
        $q = $this->db->query("
            SELECT
                mh.melting_date AS dt,
                ROUND(IFNULL(SUM(mi.pouring_box * (wp.planned_box_wt / NULLIF(wp.planned_box, 0))), 0) / 1000, 3) AS liq_mt,
                ROUND(IFNULL(SUM(CAST(p.casting_weight AS DECIMAL(14,3)) * mi.pouring_box), 0) / 1000, 3) AS poured_mt
            FROM melting_heat_log_info AS mh
            INNER JOIN melting_item_info AS mi ON mi.melting_heat_log_id = mh.melting_heat_log_id AND mi.status != 'Delete'
            INNER JOIN work_planning_info AS wp ON wp.work_planning_id = mi.work_planning_id AND wp.status != 'Delete'
            INNER JOIN pattern_info AS p ON p.pattern_id = wp.pattern_id
            WHERE mh.status = 'Active'
              AND mh.melting_date BETWEEN ? AND ?
              {$flt}
            GROUP BY mh.melting_date
            ORDER BY mh.melting_date ASC
        ", $params)->result_array();
        foreach ($q as $r) {
            $days[$r['dt']]['liq_mt']    = (float) $r['liq_mt'];
            $days[$r['dt']]['poured_mt'] = (float) $r['poured_mt'];
        }

        // Despatch daily
        $params = array($from, $to);
        $flt = $this->build_filter_sql($customer_id, $grade_id, $params, 'cd.customer_id', 'p.grade');
        $q = $this->db->query("
            SELECT
                cd.despatch_date AS dt,
                ROUND(IFNULL(SUM(cdi.qty * CAST(p.piece_weight_per_kg AS DECIMAL(14,3))), 0) / 1000, 3) AS desp_mt
            FROM customer_despatch_info AS cd
            INNER JOIN customer_despatch_item_info AS cdi ON cdi.customer_despatch_id = cd.customer_despatch_id AND cdi.status != 'Delete'
            INNER JOIN pattern_info AS p ON p.pattern_id = cdi.pattern_id
            WHERE cd.status != 'Delete'
              AND cd.despatch_date BETWEEN ? AND ?
              {$flt}
            GROUP BY cd.despatch_date
            ORDER BY cd.despatch_date ASC
        ", $params)->result_array();
        foreach ($q as $r) {
            $days[$r['dt']]['desp_mt'] = (float) $r['desp_mt'];
        }

        // Rejection daily (internal)
        $params = array($from, $to);
        $flt = $this->build_filter_sql($customer_id, $grade_id, $params, 'wp.customer_id', 'p.grade');
        $q = $this->db->query("
            SELECT
                qc.qc_date AS dt,
                ROUND(IFNULL(SUM(qc.rejection_qty * CAST(p.piece_weight_per_kg AS DECIMAL(14,3))), 0) / 1000, 3) AS rej_mt
            FROM qc_inspection_info AS qc
            INNER JOIN work_planning_info AS wp ON wp.work_planning_id = qc.work_planning_id AND wp.status != 'Delete'
            INNER JOIN pattern_info AS p ON p.pattern_id = wp.pattern_id
            WHERE qc.status = 'Active'
              AND qc.qc_date BETWEEN ? AND ?
              {$flt}
            GROUP BY qc.qc_date
            ORDER BY qc.qc_date ASC
        ", $params)->result_array();
        foreach ($q as $r) {
            $days[$r['dt']]['rej_mt'] = (float) $r['rej_mt'];
        }

        // Moulding daily
        $params = array($from, $to);
        $flt = $this->build_filter_sql($customer_id, $grade_id, $params, 'wp.customer_id', 'p.grade');
        $q = $this->db->query("
            SELECT
                wp.planning_date AS dt,
                ROUND(IFNULL(SUM(wp.planned_box), 0), 0) AS planned_box,
                ROUND(IFNULL(SUM(ml.produced_box), 0), 0) AS produced_box,
                ROUND(IFNULL(AVG(ml.eff), 0), 2) AS eff,
                ROUND(IFNULL(SUM(ml.bd_sec) / 3600, 0), 2) AS bd_hrs
            FROM work_planning_info AS wp
            INNER JOIN pattern_info AS p ON p.pattern_id = wp.pattern_id
            LEFT JOIN (
                SELECT
                    q.work_planning_id,
                    SUM(q.produced_box) AS produced_box,
                    SUM(COALESCE(NULLIF(bl.bd_sec, 0), GREATEST(0, IFNULL(TIME_TO_SEC(TIMEDIFF(q.breakdown_to_time, q.breakdown_from_time)), 0)))) AS bd_sec,
                    AVG(
                        CASE
                            WHEN q.manpower_comsumption > 0
                             AND (IFNULL(TIME_TO_SEC(TIMEDIFF(q.pattern_prod_to_time, q.pattern_prod_from_time)), 0)
                                 - COALESCE(NULLIF(bl.bd_sec, 0), GREATEST(0, IFNULL(TIME_TO_SEC(TIMEDIFF(q.breakdown_to_time, q.breakdown_from_time)), 0)))) > 0
                            THEN (q.produced_box / ((TIME_TO_SEC(TIMEDIFF(q.pattern_prod_to_time, q.pattern_prod_from_time))
                                 - COALESCE(NULLIF(bl.bd_sec, 0), GREATEST(0, IFNULL(TIME_TO_SEC(TIMEDIFF(q.breakdown_to_time, q.breakdown_from_time)), 0)))) * q.manpower_comsumption)) * 3600
                            ELSE NULL
                        END
                    ) AS eff
                FROM moulding_log_item_info AS q
                LEFT JOIN (
                    SELECT ref_id, SUM(duration_mins) * 60 AS bd_sec
                    FROM breakdown_log_info
                    WHERE department IN ('Moulding', 'Fettling') AND status = 'Active'
                    GROUP BY ref_id
                ) AS bl ON bl.ref_id = q.moulding_log_item_id
                WHERE q.status = 'Active'
                GROUP BY q.work_planning_id
            ) AS ml ON ml.work_planning_id = wp.work_planning_id
            WHERE wp.status != 'Delete'
              AND wp.planning_date BETWEEN ? AND ?
              {$flt}
            GROUP BY wp.planning_date
            ORDER BY wp.planning_date ASC
        ", $params)->result_array();
        foreach ($q as $r) {
            $days[$r['dt']]['planned_box']  = (float) $r['planned_box'];
            $days[$r['dt']]['produced_box'] = (float) $r['produced_box'];
            $days[$r['dt']]['eff']          = (float) $r['eff'];
            $days[$r['dt']]['bd_hrs']       = (float) $r['bd_hrs'];
        }

        ksort($days);
        $out = array();
        foreach ($days as $dt => $v) {
            $liq    = isset($v['liq_mt']) ? $v['liq_mt'] : 0;
            $poured = isset($v['poured_mt']) ? $v['poured_mt'] : 0;
            $out[] = array(
                'date'         => $dt,
                'label'        => date('d M', strtotime($dt)),
                'liq_mt'       => $liq,
                'poured_mt'    => $poured,
                'desp_mt'      => isset($v['desp_mt']) ? $v['desp_mt'] : 0,
                'rej_mt'       => isset($v['rej_mt']) ? $v['rej_mt'] : 0,
                'yield_pct'    => ($liq > 0) ? round(($poured / $liq) * 100, 1) : 0,
                'planned_box'  => isset($v['planned_box']) ? $v['planned_box'] : 0,
                'produced_box' => isset($v['produced_box']) ? $v['produced_box'] : 0,
                'eff'          => isset($v['eff']) ? $v['eff'] : 0,
                'bd_hrs'       => isset($v['bd_hrs']) ? $v['bd_hrs'] : 0,
            );
        }
        return $out;
    }

    /**
     * Rolling 12-month production, despatch, yield & rejection (no hardcoded 2024-04-01 cutoff).
     */
    public function get_monthly_12m($end_date, $customer_id = 0, $grade_id = 0)
    {
        $start_date = date('Y-m-01', strtotime($end_date . ' -11 months'));
        $months = array();

        // Production
        $params = array($start_date, $end_date);
        $flt = $this->build_filter_sql($customer_id, $grade_id, $params, 'wp.customer_id', 'p.grade');
        $q = $this->db->query("
            SELECT
                DATE_FORMAT(mh.melting_date, '%Y-%m') AS ym,
                ROUND(IFNULL(SUM(mi.pouring_box * (wp.planned_box_wt / NULLIF(wp.planned_box, 0))), 0) / 1000, 2) AS liq_mt,
                ROUND(IFNULL(SUM(CAST(p.casting_weight AS DECIMAL(14,3)) * mi.pouring_box), 0) / 1000, 2) AS poured_mt
            FROM melting_heat_log_info AS mh
            INNER JOIN melting_item_info AS mi ON mi.melting_heat_log_id = mh.melting_heat_log_id AND mi.status != 'Delete'
            INNER JOIN work_planning_info AS wp ON wp.work_planning_id = mi.work_planning_id AND wp.status != 'Delete'
            INNER JOIN pattern_info AS p ON p.pattern_id = wp.pattern_id
            WHERE mh.status = 'Active'
              AND mh.melting_date BETWEEN ? AND ?
              {$flt}
            GROUP BY ym
        ", $params)->result_array();
        foreach ($q as $r) {
            $months[$r['ym']]['liq_mt']    = (float) $r['liq_mt'];
            $months[$r['ym']]['poured_mt'] = (float) $r['poured_mt'];
        }

        // Despatch
        $params = array($start_date, $end_date);
        $flt = $this->build_filter_sql($customer_id, $grade_id, $params, 'cd.customer_id', 'p.grade');
        $q = $this->db->query("
            SELECT
                DATE_FORMAT(cd.despatch_date, '%Y-%m') AS ym,
                ROUND(IFNULL(SUM(cdi.qty * CAST(p.piece_weight_per_kg AS DECIMAL(14,3))), 0) / 1000, 2) AS desp_mt
            FROM customer_despatch_info AS cd
            INNER JOIN customer_despatch_item_info AS cdi ON cdi.customer_despatch_id = cd.customer_despatch_id AND cdi.status != 'Delete'
            INNER JOIN pattern_info AS p ON p.pattern_id = cdi.pattern_id
            WHERE cd.status != 'Delete'
              AND cd.despatch_date BETWEEN ? AND ?
              {$flt}
            GROUP BY ym
        ", $params)->result_array();
        foreach ($q as $r) {
            $months[$r['ym']]['desp_mt'] = (float) $r['desp_mt'];
        }

        // Internal Rejection
        $params = array($start_date, $end_date);
        $flt = $this->build_filter_sql($customer_id, $grade_id, $params, 'wp.customer_id', 'p.grade');
        $q = $this->db->query("
            SELECT
                DATE_FORMAT(qc.qc_date, '%Y-%m') AS ym,
                ROUND(IFNULL(SUM(qc.rejection_qty * CAST(p.piece_weight_per_kg AS DECIMAL(14,3))), 0) / 1000, 3) AS int_rej_mt
            FROM qc_inspection_info AS qc
            INNER JOIN work_planning_info AS wp ON wp.work_planning_id = qc.work_planning_id AND wp.status != 'Delete'
            INNER JOIN pattern_info AS p ON p.pattern_id = wp.pattern_id
            WHERE qc.status = 'Active'
              AND qc.qc_date BETWEEN ? AND ?
              {$flt}
            GROUP BY ym
        ", $params)->result_array();
        foreach ($q as $r) {
            $months[$r['ym']]['int_rej_mt'] = (float) $r['int_rej_mt'];
        }

        // Customer Rejection
        $params = array($start_date, $end_date);
        $flt = $this->build_filter_sql($customer_id, $grade_id, $params, 'cr.customer_id', 'p.grade');
        $q = $this->db->query("
            SELECT
                DATE_FORMAT(cr.rej_date, '%Y-%m') AS ym,
                ROUND(IFNULL(SUM(cri.qty * CAST(p.piece_weight_per_kg AS DECIMAL(14,3))), 0) / 1000, 3) AS cust_rej_mt
            FROM customer_rejection_info AS cr
            INNER JOIN customer_rejection_itm_info AS cri ON cri.customer_rejection_id = cr.customer_rejection_id AND cri.status = 'Active'
            INNER JOIN pattern_info AS p ON p.pattern_id = cri.pattern_id
            WHERE cr.status = 'Active'
              AND cr.rej_date BETWEEN ? AND ?
              {$flt}
            GROUP BY ym
        ", $params)->result_array();
        foreach ($q as $r) {
            $months[$r['ym']]['cust_rej_mt'] = (float) $r['cust_rej_mt'];
        }

        $out = array();
        for ($i = 11; $i >= 0; $i--) {
            $ym = date('Y-m', strtotime($end_date . " -{$i} months"));
            $v = isset($months[$ym]) ? $months[$ym] : array();
            $liq = isset($v['liq_mt']) ? $v['liq_mt'] : 0;
            $poured = isset($v['poured_mt']) ? $v['poured_mt'] : 0;
            $out[] = array(
                'ym'          => $ym,
                'label'       => date('M y', strtotime($ym . '-01')),
                'liq_mt'      => $liq,
                'poured_mt'   => $poured,
                'desp_mt'     => isset($v['desp_mt']) ? $v['desp_mt'] : 0,
                'int_rej_mt'  => isset($v['int_rej_mt']) ? $v['int_rej_mt'] : 0,
                'cust_rej_mt' => isset($v['cust_rej_mt']) ? $v['cust_rej_mt'] : 0,
                'yield_pct'   => ($liq > 0) ? round(($poured / $liq) * 100, 1) : 0,
            );
        }
        return $out;
    }

    /**
     * Rejection Pareto by defect type (top 10 + cumulative %).
     */
    public function get_rejection_pareto($from, $to, $customer_id = 0, $grade_id = 0)
    {
        $params = array($from, $to);
        $flt = $this->build_filter_sql($customer_id, $grade_id, $params, 'wp.customer_id', 'p.grade');
        $rows = $this->db->query("
            SELECT
                COALESCE(rt.rejection_type_name, 'Unspecified') AS defect_name,
                COALESCE(qc.rejection_group, 'Other') AS grp_name,
                ROUND(IFNULL(SUM(qc.rejection_qty), 0), 0) AS rej_qty,
                ROUND(IFNULL(SUM(qc.rejection_qty * CAST(p.piece_weight_per_kg AS DECIMAL(14,3))), 0) / 1000, 3) AS rej_mt
            FROM qc_inspection_info AS qc
            INNER JOIN work_planning_info AS wp ON wp.work_planning_id = qc.work_planning_id AND wp.status != 'Delete'
            INNER JOIN pattern_info AS p ON p.pattern_id = wp.pattern_id
            LEFT JOIN rejection_type_info AS rt ON rt.rejection_type_id = qc.rejection_type_id
            WHERE qc.status = 'Active'
              AND qc.qc_date BETWEEN ? AND ?
              {$flt}
            GROUP BY qc.rejection_type_id, rt.rejection_type_name, qc.rejection_group
            ORDER BY rej_mt DESC
            LIMIT 10
        ", $params)->result_array();

        $total = 0;
        foreach ($rows as $r) {
            $total += (float) $r['rej_mt'];
        }
        $cum = 0;
        foreach ($rows as &$r) {
            $cum += (float) $r['rej_mt'];
            $r['rej_mt']  = (float) $r['rej_mt'];
            $r['rej_qty'] = (float) $r['rej_qty'];
            $r['cum_pct'] = ($total > 0) ? round(($cum / $total) * 100, 1) : 0;
        }
        return $rows;
    }

    /**
     * Top 10 worst patterns by internal rejection weight.
     */
    public function get_top_rejection_patterns($from, $to, $customer_id = 0, $grade_id = 0)
    {
        $params = array($from, $to);
        $flt = $this->build_filter_sql($customer_id, $grade_id, $params, 'wp.customer_id', 'p.grade');
        return $this->db->query("
            SELECT
                p.pattern_item,
                c.company_name AS customer_name,
                ROUND(IFNULL(SUM(qc.rejection_qty), 0), 0) AS rej_qty,
                ROUND(IFNULL(SUM(qc.rejection_qty * CAST(p.piece_weight_per_kg AS DECIMAL(14,3))), 0) / 1000, 3) AS rej_mt
            FROM qc_inspection_info AS qc
            INNER JOIN work_planning_info AS wp ON wp.work_planning_id = qc.work_planning_id AND wp.status != 'Delete'
            INNER JOIN pattern_info AS p ON p.pattern_id = wp.pattern_id
            LEFT JOIN customer_info AS c ON c.customer_id = wp.customer_id
            WHERE qc.status = 'Active'
              AND qc.qc_date BETWEEN ? AND ?
              {$flt}
            GROUP BY wp.pattern_id, p.pattern_item, c.company_name
            ORDER BY rej_mt DESC
            LIMIT 10
        ", $params)->result_array();
    }

    /**
     * Metal Grade mix across melting heats (Donut chart).
     */
    public function get_grade_mix($from, $to, $customer_id = 0, $grade_id = 0)
    {
        $params = array($from, $to);
        $flt = $this->build_filter_sql($customer_id, $grade_id, $params, 'wp.customer_id', 'p.grade');
        return $this->db->query("
            SELECT
                COALESCE(g.grade_name, 'Unassigned') AS name,
                ROUND(IFNULL(SUM(CAST(p.casting_weight AS DECIMAL(14,3)) * mi.pouring_box), 0) / 1000, 3) AS value
            FROM melting_heat_log_info AS mh
            INNER JOIN melting_item_info AS mi ON mi.melting_heat_log_id = mh.melting_heat_log_id AND mi.status != 'Delete'
            INNER JOIN work_planning_info AS wp ON wp.work_planning_id = mi.work_planning_id AND wp.status != 'Delete'
            INNER JOIN pattern_info AS p ON p.pattern_id = wp.pattern_id
            LEFT JOIN grade_info AS g ON g.grade_id = p.grade
            WHERE mh.status = 'Active'
              AND mh.melting_date BETWEEN ? AND ?
              {$flt}
            GROUP BY g.grade_name
            HAVING value > 0
            ORDER BY value DESC
            LIMIT 8
        ", $params)->result_array();
    }

    /**
     * Top 10 customers by despatch MT with customer rejection MT for quality ratio.
     */
    public function get_top_customers($from, $to, $grade_id = 0)
    {
        $params = array($from, $to);
        $flt = '';
        if ($grade_id > 0) {
            $flt .= " AND p.grade = ? ";
            $params[] = (int) $grade_id;
        }
        $despRows = $this->db->query("
            SELECT
                c.customer_id,
                c.company_name,
                COUNT(DISTINCT cd.customer_despatch_id) AS dc_cnt,
                ROUND(IFNULL(SUM(cdi.qty * CAST(p.piece_weight_per_kg AS DECIMAL(14,3))), 0) / 1000, 3) AS desp_mt
            FROM customer_despatch_info AS cd
            INNER JOIN customer_despatch_item_info AS cdi ON cdi.customer_despatch_id = cd.customer_despatch_id AND cdi.status != 'Delete'
            INNER JOIN pattern_info AS p ON p.pattern_id = cdi.pattern_id
            INNER JOIN customer_info AS c ON c.customer_id = cd.customer_id
            WHERE cd.status != 'Delete'
              AND cd.despatch_date BETWEEN ? AND ?
              {$flt}
            GROUP BY c.customer_id, c.company_name
            ORDER BY desp_mt DESC
            LIMIT 10
        ", $params)->result_array();

        // Fallback: if selected range has zero despatches, show top customers by poured production
        if (empty($despRows)) {
            $params = array($from, $to);
            $flt = '';
            if ($grade_id > 0) {
                $flt .= " AND p.grade = ? ";
                $params[] = (int) $grade_id;
            }
            $despRows = $this->db->query("
                SELECT
                    c.customer_id,
                    c.company_name,
                    COUNT(DISTINCT mh.melting_heat_log_id) AS dc_cnt,
                    ROUND(IFNULL(SUM(CAST(p.casting_weight AS DECIMAL(14,3)) * mi.pouring_box), 0) / 1000, 3) AS desp_mt
                FROM melting_heat_log_info AS mh
                INNER JOIN melting_item_info AS mi ON mi.melting_heat_log_id = mh.melting_heat_log_id AND mi.status != 'Delete'
                INNER JOIN work_planning_info AS wp ON wp.work_planning_id = mi.work_planning_id AND wp.status != 'Delete'
                INNER JOIN pattern_info AS p ON p.pattern_id = wp.pattern_id
                INNER JOIN customer_info AS c ON c.customer_id = wp.customer_id
                WHERE mh.status = 'Active'
                  AND mh.melting_date BETWEEN ? AND ?
                  {$flt}
                GROUP BY c.customer_id, c.company_name
                ORDER BY desp_mt DESC
                LIMIT 10
            ", $params)->result_array();
            foreach ($despRows as &$r) {
                $r['metric_label'] = 'Produced';
            }
        } else {
            foreach ($despRows as &$r) {
                $r['metric_label'] = 'Despatched';
            }
        }
        return $despRows;
    }

    /**
     * Latest MRM Targets parsed cleanly (strips inline HTML from DB names).
     */
    public function get_mrm_targets()
    {
        $maxRow = $this->db->query("SELECT MAX(to_date) AS mx FROM mrm_target_info WHERE status = 'Active'")->row_array();
        if (empty($maxRow['mx'])) {
            return array();
        }
        $rows = $this->db->query("
            SELECT mrm_target_name, mrm_target_value, frm_date, to_date
            FROM mrm_target_info
            WHERE status = 'Active' AND to_date = ?
            ORDER BY sno ASC
        ", array($maxRow['mx']))->result_array();

        $clean = array();
        foreach ($rows as $r) {
            $name = trim(preg_replace('/\s+/', ' ', strip_tags($r['mrm_target_name'])));
            $valRaw = trim($r['mrm_target_value']);
            preg_match('/[\d.]+/', $valRaw, $m);
            $numVal = isset($m[0]) ? (float) $m[0] : 0;
            $clean[] = array(
                'name'     => $name,
                'raw'      => $valRaw,
                'value'    => $numVal,
                'frm_date' => $r['frm_date'],
                'to_date'  => $r['to_date'],
            );
        }
        return $clean;
    }

    /**
     * Live exception alerts across ERP modules.
     */
    public function get_alerts($from, $to, $latest_date)
    {
        $alerts = array();

        // 1. Overdue / Aging Work Orders (>= 60 days from latest date)
        $wo = $this->db->query("
            SELECT COUNT(*) AS cnt FROM work_order_info
            WHERE status = 'Active' AND DATEDIFF(?, order_date) >= 60
        ", array($latest_date))->row_array();
        if ((int) $wo['cnt'] > 0) {
            $alerts[] = array(
                'level' => 'danger',
                'icon'  => 'fa-file-text-o',
                'text'  => $wo['cnt'] . ' Open Work Order(s) aged 60+ days',
                'url'   => site_url('work-order-list'),
            );
        }

        // 2. High-rejection heatcodes (> 5% rejection qty vs produced qty)
        $heats = $this->db->query("
            SELECT COUNT(*) AS cnt FROM (
                SELECT
                    mh.melting_heat_log_id,
                    SUM(mi.produced_qty) AS prod_qty,
                    IFNULL(rj.rej_qty, 0) AS rej_qty
                FROM melting_heat_log_info AS mh
                INNER JOIN melting_item_info AS mi ON mi.melting_heat_log_id = mh.melting_heat_log_id AND mi.status != 'Delete'
                LEFT JOIN (
                    SELECT melting_heat_log_id, SUM(rejection_qty) AS rej_qty
                    FROM qc_inspection_info
                    WHERE status = 'Active' AND qc_date BETWEEN ? AND ?
                    GROUP BY melting_heat_log_id
                ) AS rj ON rj.melting_heat_log_id = mh.melting_heat_log_id
                WHERE mh.status = 'Active' AND mh.melting_date BETWEEN ? AND ?
                GROUP BY mh.melting_heat_log_id
                HAVING prod_qty > 0 AND (rej_qty / prod_qty) > 0.05
            ) AS x
        ", array($from, $to, $from, $to))->row_array();
        if ((int) $heats['cnt'] > 0) {
            $alerts[] = array(
                'level' => 'danger',
                'icon'  => 'fa-fire',
                'text'  => $heats['cnt'] . ' Heat(s) exceeded 5% rejection',
                'url'   => site_url('heatcode-wise-rejection-report'),
            );
        }

        // 3. Moulding productivity below 3.75 target
        $mouldLow = $this->db->query("
            SELECT COUNT(*) AS cnt FROM (
                SELECT
                    wp.planning_date,
                    AVG(q.produced_box / ((TIME_TO_SEC(TIMEDIFF(q.pattern_prod_to_time, q.pattern_prod_from_time)) - COALESCE(NULLIF(bl.bd_sec, 0), GREATEST(0, IFNULL(TIME_TO_SEC(TIMEDIFF(q.breakdown_to_time, q.breakdown_from_time)), 0)))) * q.manpower_comsumption) * 3600) AS eff
                FROM moulding_log_item_info AS q
                INNER JOIN work_planning_info AS wp ON wp.work_planning_id = q.work_planning_id AND wp.status != 'Delete'
                LEFT JOIN (
                    SELECT ref_id, SUM(duration_mins) * 60 AS bd_sec
                    FROM breakdown_log_info
                    WHERE department IN ('Moulding', 'Fettling') AND status = 'Active'
                    GROUP BY ref_id
                ) AS bl ON bl.ref_id = q.moulding_log_item_id
                WHERE q.status = 'Active'
                  AND wp.planning_date BETWEEN ? AND ?
                  AND q.manpower_comsumption > 0
                  AND (TIME_TO_SEC(TIMEDIFF(q.pattern_prod_to_time, q.pattern_prod_from_time)) - COALESCE(NULLIF(bl.bd_sec, 0), GREATEST(0, IFNULL(TIME_TO_SEC(TIMEDIFF(q.breakdown_to_time, q.breakdown_from_time)), 0)))) > 0
                GROUP BY wp.planning_date
                HAVING eff < 3.75
            ) AS x
        ", array($from, $to))->row_array();
        if ((int) $mouldLow['cnt'] > 0) {
            $alerts[] = array(
                'level' => 'warning',
                'icon'  => 'fa-tachometer',
                'text'  => $mouldLow['cnt'] . ' Moulding day(s) below 3.75 productivity',
                'url'   => site_url('date-wise-production-report'),
            );
        }

        // 4. Pending Incoming Material QC tests
        $inQc = $this->db->query("
            SELECT COUNT(*) AS cnt
            FROM purchase_inward_info AS pi
            LEFT JOIN purchase_inward_testing_info AS pit ON pit.purchase_inward_id = pi.purchase_inward_id AND pit.status != 'Delete'
            WHERE pi.status != 'Delete' AND pit.purchase_inward_testing_id IS NULL
        ")->row_array();
        if ((int) $inQc['cnt'] > 0) {
            $alerts[] = array(
                'level' => 'warning',
                'icon'  => 'fa-flask',
                'text'  => $inQc['cnt'] . ' Purchase inward(s) pending QC test',
                'url'   => site_url('inward-testing-entry'),
            );
        }

        // 5. Pending Sub-Contractor DCs
        $sdc = $this->db->query("
            SELECT COUNT(*) AS cnt FROM sub_contractor_despatch_info
            WHERE status != 'Delete' AND (inward_date IS NULL OR inward_date = '0000-00-00')
        ")->row_array();
        if ((int) $sdc['cnt'] > 0) {
            $alerts[] = array(
                'level' => 'info',
                'icon'  => 'fa-truck',
                'text'  => $sdc['cnt'] . ' Sub-Contractor DC(s) awaiting inward',
                'url'   => site_url('sub-contractor-despatch'),
            );
        }

        if (empty($alerts)) {
            $alerts[] = array(
                'level' => 'success',
                'icon'  => 'fa-check-circle',
                'text'  => 'All monitored KPIs within thresholds for selected range',
                'url'   => site_url('mis-report'),
            );
        }

        return $alerts;
    }

    /**
     * Cross-module operational feed tables (Lab, Patterns, Purchase, Sub-Con).
     */
    public function get_operational_lists()
    {
        $sand = $this->db->query("
            SELECT
                sr.planning_date, sr.shift, sr.test_time,
                sr.moi, sr.com, sr.permeability, sr.green_comp_strength, sr.active_clay, sr.temp
            FROM system_sand_register_info AS sr
            WHERE sr.planning_date >= '2020-01-01'
            ORDER BY sr.planning_date DESC, sr.system_sand_register_id DESC
            LIMIT 6
        ")->result_array();

        $patterns = $this->db->query("
            SELECT
                pio.pattern_in_out_date, pio.pattern_in_out_type, pio.dc_no, pio.qty,
                p.pattern_item, c.company_name AS customer_name
            FROM pattern_in_out_ward_info AS pio
            LEFT JOIN pattern_info AS p ON p.pattern_id = pio.pattern_id
            LEFT JOIN customer_info AS c ON c.customer_id = pio.customer_id
            WHERE pio.status != 'Delete'
            ORDER BY pio.pattern_in_out_date DESC, pio.pattern_in_out_id DESC
            LIMIT 6
        ")->result_array();

        $purchases = $this->db->query("
            SELECT
                pi.inward_date, pi.supplier_name, pi.supplied_qty, pi.accepted_qty, pi.rejected_qty,
                COALESCE(itm.item_name, CONCAT('Item #', pi.item_id)) AS item_name,
                CASE WHEN pit.purchase_inward_testing_id IS NULL THEN 'Pending QC' ELSE 'Tested' END AS qc_status
            FROM purchase_inward_info AS pi
            LEFT JOIN pur_item_info AS itm ON itm.pur_item_id = pi.item_id
            LEFT JOIN purchase_inward_testing_info AS pit ON pit.purchase_inward_id = pi.purchase_inward_id AND pit.status != 'Delete'
            WHERE pi.status != 'Delete'
            ORDER BY pi.inward_date DESC, pi.purchase_inward_id DESC
            LIMIT 6
        ")->result_array();

        $subcon = $this->db->query("
            SELECT
                sd.dc_no, sd.despatch_date,
                COALESCE(sc.company_name, 'Sub-Contractor') AS vendor_name,
                COUNT(sdi.sub_contractor_despatch_item_id) AS item_cnt,
                ROUND(IFNULL(SUM(sdi.qty), 0), 0) AS total_qty
            FROM sub_contractor_despatch_info AS sd
            LEFT JOIN sub_contractor_info AS sc ON sc.sub_contractor_id = sd.sub_contractor_id
            LEFT JOIN sub_contractor_despatch_item_info AS sdi ON sdi.sub_contractor_despatch_id = sd.sub_contractor_despatch_id AND sdi.status != 'Delete'
            WHERE sd.status != 'Delete'
              AND (sd.inward_date IS NULL OR sd.inward_date = '0000-00-00')
            GROUP BY sd.sub_contractor_despatch_id, sd.dc_no, sd.despatch_date, sc.company_name
            ORDER BY sd.despatch_date ASC
            LIMIT 6
        ")->result_array();

        return array(
            'sand_tests'     => $sand,
            'pattern_moves'  => $patterns,
            'recent_inwards' => $purchases,
            'pending_subcon' => $subcon,
        );
    }
}
