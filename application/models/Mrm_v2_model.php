<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Mrm_v2_model
 * Parameterized analytical queries for all 12 active MRM target types.
 * Supports Date Wise ('date') and Month Wise ('month') granularity,
 * plus optional inclusion of Customer Rejection.
 */
class Mrm_v2_model extends CI_Model {

    // KPIs where LOWER actual vs target is better (RAG colors inverted)
    private $lower_is_better_ids = array(7, 8, 9, 10, 11, 12);

    // Cumulative volume KPIs (divide monthly target by days in month for Date Wise mode)
    private $cumulative_ids = array(1, 2, 3, 4, 7, 13);

    public function __construct()
    {
        parent::__construct();
    }

    public function get_latest_active_date()
    {
        $row = $this->db->query("
            SELECT MAX(dt) AS latest_dt FROM (
                SELECT MAX(melting_date) AS dt FROM melting_heat_log_info WHERE status = 'Active' AND melting_date >= '2020-01-01'
                UNION ALL
                SELECT MAX(planning_date) FROM work_planning_info WHERE status != 'Delete' AND planning_date >= '2020-01-01'
                UNION ALL
                SELECT MAX(despatch_date) FROM customer_despatch_info WHERE status != 'Delete' AND despatch_date >= '2020-01-01'
            ) AS x
        ")->row_array();
        return !empty($row['latest_dt']) ? $row['latest_dt'] : date('Y-m-d');
    }

    public function get_mrm_types()
    {
        $rows = $this->db->query("
            SELECT mrm_target_type_id, sno, mrm_target_type_name
            FROM mrm_target_type_info
            WHERE status = 'Active'
            ORDER BY sno ASC
        ")->result_array();

        $clean = array();
        foreach ($rows as $r) {
            $id = (int) $r['mrm_target_type_id'];
            $label = trim(preg_replace('/\s+/', ' ', strip_tags((string) $r['mrm_target_type_name'])));
            $clean[] = array(
                'id'               => $id,
                'sno'              => (int) $r['sno'],
                'name'             => $label,
                'raw_name'         => $r['mrm_target_type_name'],
                'lower_is_better'  => in_array($id, $this->lower_is_better_ids, true),
                'is_cumulative'    => in_array($id, $this->cumulative_ids, true),
            );
        }
        return $clean;
    }

    public function get_target_for_type($type_id, $raw_name)
    {
        $cleanTarget = strtolower(trim(preg_replace('/\s+/', ' ', strip_tags((string) $raw_name))));
        $rows = $this->db->query("
            SELECT mrm_target_name, mrm_target_value, frm_date, to_date
            FROM mrm_target_info
            WHERE status = 'Active'
            ORDER BY to_date DESC, sno ASC
        ")->result_array();

        foreach ($rows as $r) {
            $nm = strtolower(trim(preg_replace('/\s+/', ' ', strip_tags((string) $r['mrm_target_name']))));
            if ($nm === $cleanTarget) {
                $raw = trim((string) $r['mrm_target_value']);
                preg_match('/[\d.]+/', $raw, $m);
                return array(
                    'value'    => isset($m[0]) ? (float) $m[0] : 0,
                    'raw'      => $raw,
                    'frm_date' => $r['frm_date'],
                    'to_date'  => $r['to_date'],
                );
            }
        }
        return array('value' => 0, 'raw' => 'Not Set', 'frm_date' => '', 'to_date' => '');
    }

    /**
     * Fetches bucketed raw base metrics for a date range so every KPI formula
     * is computed consistently with zero duplicate SQL logic.
     */
    public function get_base_series($from, $to, $mode = 'month')
    {
        $isDaily = ($mode === 'date');
        $buckets = array();

        // Helper for bucket expression
        $bMelt   = $isDaily ? "mh.melting_date" : "DATE_FORMAT(mh.melting_date, '%Y-%m')";
        $bPlan   = $isDaily ? "wp.planning_date" : "DATE_FORMAT(wp.planning_date, '%Y-%m')";
        $bQc     = $isDaily ? "qc.qc_date" : "DATE_FORMAT(qc.qc_date, '%Y-%m')";
        $bCustR  = $isDaily ? "cr.rej_date" : "DATE_FORMAT(cr.rej_date, '%Y-%m')";
        $bDesp   = $isDaily ? "cd.despatch_date" : "DATE_FORMAT(cd.despatch_date, '%Y-%m')";

        // 1. Moulding Boxes Produced
        $q = $this->db->query("
            SELECT {$bPlan} AS bkey, ROUND(IFNULL(SUM(ml.produced_box), 0), 2) AS boxes
            FROM work_planning_info AS wp
            INNER JOIN moulding_log_item_info AS ml ON ml.work_planning_id = wp.work_planning_id AND ml.status = 'Active'
            WHERE wp.status != 'Delete' AND wp.planning_date BETWEEN ? AND ? AND wp.planning_date >= '2020-01-01'
            GROUP BY bkey
        ", array($from, $to))->result_array();
        foreach ($q as $r) {
            $buckets[$r['bkey']]['boxes'] = (float) $r['boxes'];
        }

        // 2. Melting: Liquid Metal (Tons) & Poured Casting (Tons)
        $q = $this->db->query("
            SELECT
                {$bMelt} AS bkey,
                ROUND(IFNULL(SUM(mi.pouring_box * (wp.planned_box_wt / NULLIF(wp.planned_box, 0))), 0) / 1000, 3) AS liq_mt,
                ROUND(IFNULL(SUM(CAST(p.casting_weight AS DECIMAL(14,3)) * mi.pouring_box), 0) / 1000, 3) AS poured_mt
            FROM melting_heat_log_info AS mh
            INNER JOIN melting_item_info AS mi ON mi.melting_heat_log_id = mh.melting_heat_log_id AND mi.status != 'Delete'
            INNER JOIN work_planning_info AS wp ON wp.work_planning_id = mi.work_planning_id AND wp.status != 'Delete'
            INNER JOIN pattern_info AS p ON p.pattern_id = wp.pattern_id
            WHERE mh.status = 'Active' AND mh.melting_date BETWEEN ? AND ? AND mh.melting_date >= '2020-01-01'
            GROUP BY bkey
        ", array($from, $to))->result_array();
        foreach ($q as $r) {
            $buckets[$r['bkey']]['liq_mt']    = (float) $r['liq_mt'];
            $buckets[$r['bkey']]['poured_mt'] = (float) $r['poured_mt'];
        }

        // 3. Melting Power Units (end_units - start_units)
        $q = $this->db->query("
            SELECT
                {$bMelt} AS bkey,
                ROUND(IFNULL(SUM(
                    CASE
                        WHEN CAST(mh.end_units AS DECIMAL(14,2)) > CAST(mh.start_units AS DECIMAL(14,2))
                        THEN CAST(mh.end_units AS DECIMAL(14,2)) - CAST(mh.start_units AS DECIMAL(14,2))
                        ELSE 0
                    END
                ), 0), 2) AS power_units
            FROM melting_heat_log_info AS mh
            WHERE mh.status = 'Active' AND mh.melting_date BETWEEN ? AND ? AND mh.melting_date >= '2020-01-01'
            GROUP BY bkey
        ", array($from, $to))->result_array();
        foreach ($q as $r) {
            $buckets[$r['bkey']]['power_units'] = (float) $r['power_units'];
        }

        // 4. Internal Rejection by Dept (Tons)
        $q = $this->db->query("
            SELECT
                {$bQc} AS bkey,
                ROUND(IFNULL(SUM(qc.rejection_qty * CAST(p.piece_weight_per_kg AS DECIMAL(14,3))), 0) / 1000, 3) AS int_rej_mt,
                ROUND(IFNULL(SUM(CASE WHEN qc.rejection_group = 'Moulding' THEN qc.rejection_qty * CAST(p.piece_weight_per_kg AS DECIMAL(14,3)) ELSE 0 END), 0) / 1000, 3) AS mould_rej_mt,
                ROUND(IFNULL(SUM(CASE WHEN qc.rejection_group = 'Melting' THEN qc.rejection_qty * CAST(p.piece_weight_per_kg AS DECIMAL(14,3)) ELSE 0 END), 0) / 1000, 3) AS melt_rej_mt,
                ROUND(IFNULL(SUM(CASE WHEN qc.rejection_group = 'Fettling' THEN qc.rejection_qty * CAST(p.piece_weight_per_kg AS DECIMAL(14,3)) ELSE 0 END), 0) / 1000, 3) AS fettle_rej_mt
            FROM qc_inspection_info AS qc
            INNER JOIN work_planning_info AS wp ON wp.work_planning_id = qc.work_planning_id AND wp.status != 'Delete'
            INNER JOIN pattern_info AS p ON p.pattern_id = wp.pattern_id
            WHERE qc.status = 'Active' AND qc.qc_date BETWEEN ? AND ? AND qc.qc_date >= '2020-01-01'
            GROUP BY bkey
        ", array($from, $to))->result_array();
        foreach ($q as $r) {
            $buckets[$r['bkey']]['int_rej_mt']    = (float) $r['int_rej_mt'];
            $buckets[$r['bkey']]['mould_rej_mt']  = (float) $r['mould_rej_mt'];
            $buckets[$r['bkey']]['melt_rej_mt']   = (float) $r['melt_rej_mt'];
            $buckets[$r['bkey']]['fettle_rej_mt'] = (float) $r['fettle_rej_mt'];
        }

        // 5. Customer Rejection (Tons)
        $q = $this->db->query("
            SELECT
                {$bCustR} AS bkey,
                ROUND(IFNULL(SUM(cri.qty * CAST(p.piece_weight_per_kg AS DECIMAL(14,3))), 0) / 1000, 3) AS cust_rej_mt
            FROM customer_rejection_info AS cr
            INNER JOIN customer_rejection_itm_info AS cri ON cri.customer_rejection_id = cr.customer_rejection_id AND cri.status = 'Active'
            INNER JOIN pattern_info AS p ON p.pattern_id = cri.pattern_id
            WHERE cr.status = 'Active' AND cr.rej_date BETWEEN ? AND ? AND cr.rej_date >= '2020-01-01'
            GROUP BY bkey
        ", array($from, $to))->result_array();
        foreach ($q as $r) {
            $buckets[$r['bkey']]['cust_rej_mt'] = (float) $r['cust_rej_mt'];
        }

        // 6. Despatch (Tons)
        $q = $this->db->query("
            SELECT
                {$bDesp} AS bkey,
                ROUND(IFNULL(SUM(cdi.qty * CAST(p.piece_weight_per_kg AS DECIMAL(14,3))), 0) / 1000, 3) AS desp_mt
            FROM customer_despatch_info AS cd
            INNER JOIN customer_despatch_item_info AS cdi ON cdi.customer_despatch_id = cd.customer_despatch_id AND cdi.status != 'Delete'
            INNER JOIN pattern_info AS p ON p.pattern_id = cdi.pattern_id
            WHERE cd.status != 'Delete' AND cd.despatch_date BETWEEN ? AND ? AND cd.despatch_date >= '2020-01-01'
            GROUP BY bkey
        ", array($from, $to))->result_array();
        foreach ($q as $r) {
            $buckets[$r['bkey']]['desp_mt'] = (float) $r['desp_mt'];
        }

        ksort($buckets);
        return $buckets;
    }

    /**
     * Computes KPI value for a single bucket row.
     */
    public function compute_kpi_value($type_id, $b, $include_cust_rej = false)
    {
        $boxes      = (float) ($b['boxes'] ?? 0);
        $liq        = (float) ($b['liq_mt'] ?? 0);
        $poured     = (float) ($b['poured_mt'] ?? 0);
        $power      = (float) ($b['power_units'] ?? 0);
        $intRej     = (float) ($b['int_rej_mt'] ?? 0);
        $custRej    = (float) ($b['cust_rej_mt'] ?? 0);
        $rejTot     = $intRej + ($include_cust_rej ? $custRej : 0);
        $mouldRej   = (float) ($b['mould_rej_mt'] ?? 0);
        $meltRej    = (float) ($b['melt_rej_mt'] ?? 0);
        $fettleRej  = (float) ($b['fettle_rej_mt'] ?? 0);
        $desp       = (float) ($b['desp_mt'] ?? 0);

        switch ((int) $type_id) {
            case 1:  return round($boxes, 0);
            case 2:  return round($liq, 3);
            case 3:  return round($poured, 3);
            case 4:  return round(max(0, $poured - $rejTot), 3);
            case 5:  return ($liq > 0) ? round(($poured / $liq) * 100, 2) : 0;
            case 7:  return round($rejTot, 3);
            case 8:  return ($poured > 0) ? round(($rejTot / $poured) * 100, 2) : 0;
            case 9:  return ($poured > 0) ? round(($mouldRej / $poured) * 100, 2) : 0;
            case 10: return ($poured > 0) ? round(($meltRej / $poured) * 100, 2) : 0;
            case 11: return ($poured > 0) ? round(($fettleRej / $poured) * 100, 2) : 0;
            case 12: return ($liq > 0) ? round($power / $liq, 1) : 0;
            case 13: return round($desp, 3);
            default: return 0;
        }
    }

    /**
     * Full payload for a single KPI or All KPIs Overview.
     */
    public function build_report($from, $to, $type_id, $mode = 'month', $include_cust_rej = false)
    {
        $types = $this->get_mrm_types();
        $buckets = $this->get_base_series($from, $to, $mode);
        $isDaily = ($mode === 'date');

        // Totals across full range for accurate percentage/ratio summaries
        $totals = array(
            'boxes' => 0, 'liq_mt' => 0, 'poured_mt' => 0, 'power_units' => 0,
            'int_rej_mt' => 0, 'mould_rej_mt' => 0, 'melt_rej_mt' => 0, 'fettle_rej_mt' => 0,
            'cust_rej_mt' => 0, 'desp_mt' => 0,
        );
        foreach ($buckets as $b) {
            foreach ($totals as $k => $v) {
                $totals[$k] += (float) ($b[$k] ?? 0);
            }
        }

        // All KPIs Overview mode
        if ((int) $type_id === 0) {
            $cards = array();
            foreach ($types as $t) {
                $targetInfo = $this->get_target_for_type($t['id'], $t['raw_name']);
                $actual = $this->compute_kpi_value($t['id'], $totals, $include_cust_rej);
                $tgt = (float) $targetInfo['value'];
                $onTrack = ($tgt > 0)
                    ? ($t['lower_is_better'] ? ($actual <= $tgt) : ($actual >= $tgt))
                    : true;
                $cards[] = array(
                    'id'              => $t['id'],
                    'name'            => $t['name'],
                    'actual'          => $actual,
                    'target'          => $tgt,
                    'target_raw'      => $targetInfo['raw'],
                    'lower_is_better' => $t['lower_is_better'],
                    'on_track'        => $onTrack,
                );
            }
            return array(
                'mode'             => $mode,
                'type_id'          => 0,
                'overview'         => true,
                'include_cust_rej' => $include_cust_rej,
                'cards'            => $cards,
            );
        }

        // Find selected type metadata
        $meta = null;
        foreach ($types as $t) {
            if ($t['id'] === (int) $type_id) {
                $meta = $t;
                break;
            }
        }
        if ($meta === null && !empty($types)) {
            $meta = $types[0];
            $type_id = $meta['id'];
        }

        $targetInfo = $this->get_target_for_type($meta['id'], $meta['raw_name']);
        $monthlyTarget = (float) $targetInfo['value'];
        $lowerBetter = $meta['lower_is_better'];
        $isCum = $meta['is_cumulative'];

        $series = array();
        $best = null;
        $worst = null;
        $onTrackCnt = 0;

        foreach ($buckets as $bkey => $b) {
            $val = $this->compute_kpi_value($meta['id'], $b, $include_cust_rej);
            $label = $isDaily ? date('d M y', strtotime($bkey)) : date('M Y', strtotime($bkey . '-01'));
            $tgt = $monthlyTarget;
            if ($isDaily && $isCum && $monthlyTarget > 0) {
                $daysInMo = (int) date('t', strtotime($bkey));
                $tgt = round($monthlyTarget / max(1, $daysInMo), 2);
            }
            $variance = round($val - $tgt, 3);
            $attain = ($tgt > 0) ? round(($lowerBetter ? ($tgt / max($val, 0.0001)) : ($val / $tgt)) * 100, 1) : 0;
            $ok = ($tgt <= 0) ? true : ($lowerBetter ? ($val <= $tgt) : ($val >= $tgt));
            if ($ok) $onTrackCnt++;

            $row = array(
                'key'      => $bkey,
                'label'    => $label,
                'actual'   => $val,
                'target'   => $tgt,
                'variance' => $variance,
                'attain'   => $attain,
                'on_track' => $ok,
            );
            $series[] = $row;

            if ($val > 0 || $best === null) {
                if ($best === null || ($lowerBetter ? ($val < $best['actual']) : ($val > $best['actual']))) {
                    $best = $row;
                }
                if ($worst === null || ($lowerBetter ? ($val > $worst['actual']) : ($val < $worst['actual']))) {
                    $worst = $row;
                }
            }
        }

        // Summary KPI
        $summaryActual = $this->compute_kpi_value($meta['id'], $totals, $include_cust_rej);
        $summaryTarget = $monthlyTarget;
        if ($isCum && $monthlyTarget > 0) {
            $d1 = new DateTime($from);
            $d2 = new DateTime($to);
            $days = (int) $d1->diff($d2)->format('%a') + 1;
            $summaryTarget = $isDaily
                ? round(($monthlyTarget / 30) * $days, 2)
                : round($monthlyTarget * max(1, count($buckets)), 2);
        }
        $summaryVar = round($summaryActual - $summaryTarget, 3);
        $summaryOk = ($summaryTarget <= 0) ? true : ($lowerBetter ? ($summaryActual <= $summaryTarget) : ($summaryActual >= $summaryTarget));
        $summaryAttain = ($summaryTarget > 0)
            ? round(($lowerBetter ? ($summaryTarget / max($summaryActual, 0.0001)) : ($summaryActual / $summaryTarget)) * 100, 1)
            : 0;

        return array(
            'overview'         => false,
            'mode'             => $mode,
            'type_id'          => $meta['id'],
            'type_name'        => $meta['name'],
            'lower_is_better'  => $lowerBetter,
            'is_cumulative'    => $isCum,
            'include_cust_rej' => $include_cust_rej,
            'target_meta'      => $targetInfo,
            'summary' => array(
                'actual'        => $summaryActual,
                'target'        => $summaryTarget,
                'variance'      => $summaryVar,
                'attain_pct'    => $summaryAttain,
                'on_track'      => $summaryOk,
                'on_track_cnt'  => $onTrackCnt,
                'total_periods' => count($series),
            ),
            'best'   => $best,
            'worst'  => $worst,
            'series' => $series,
        );
    }
}
