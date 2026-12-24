<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Dashboard_v2 Controller ("Foundry Control Tower")
 * Side-by-side next-gen dashboard at /dash-v2 powered by Apache ECharts.
 */
class Dashboard_v2 extends CI_Controller {

    public function __construct()
    {
        parent::__construct();
        if (!$this->session->userdata('cr_logged_in')) {
            if ($this->input->is_ajax_request()) {
                $this->output
                     ->set_status_header(401)
                     ->set_content_type('application/json')
                     ->set_output(json_encode(array('error' => 'Session expired. Please sign in again.')));
                exit;
            }
            redirect('login');
        }
        if ((int) $this->session->userdata('cr_is_admin') !== 1) {
            if ($this->input->is_ajax_request()) {
                $this->output
                     ->set_status_header(403)
                     ->set_content_type('application/json')
                     ->set_output(json_encode(array('error' => 'Access denied. Admin only.')));
                exit;
            }
            redirect('dash');
        }
        $this->load->model('Dashboard_v2_model', 'dash_v2');
    }

    /**
     * Main Control Tower view shell.
     */
    public function index()
    {
        $latestDate = $this->dash_v2->get_latest_active_date();
        $defaultFrom = date('Y-m-01', strtotime($latestDate));
        $defaultTo   = $latestDate;

        $roles = array(
            1 => 'Admin',
            2 => 'Moulding',
            3 => 'Melting',
            4 => 'Despatch',
            5 => 'Purchase',
            6 => 'MachineShop',
        );
        $userRole = (int) $this->session->userdata('cr_is_admin');

        $data = array(
            'js'           => 'dashboard-v2.inc',
            'latest_date'  => $latestDate,
            'default_from' => $defaultFrom,
            'default_to'   => $defaultTo,
            'customers'    => $this->dash_v2->get_customers(),
            'grades'       => $this->dash_v2->get_grades(),
            'user_role'    => $userRole,
            'role_name'    => isset($roles[$userRole]) ? $roles[$userRole] : 'Admin',
            'roles_map'    => $roles,
        );

        $this->load->view('page/dashboard_v2', $data);
    }

    /**
     * Unified JSON API endpoint supplying all Control Tower widgets.
     * Supports GET/POST params: from_date, to_date, customer_id, grade_id, refresh=1.
     */
    public function api_data()
    {
        $latestDate = $this->dash_v2->get_latest_active_date();

        $from = $this->sanitize_date($this->input->get_post('from_date'), date('Y-m-01', strtotime($latestDate)));
        $to   = $this->sanitize_date($this->input->get_post('to_date'), $latestDate);
        if ($from > $to) {
            $tmp = $from; $from = $to; $to = $tmp;
        }

        $customer_id = (int) $this->input->get_post('customer_id');
        $grade_id    = (int) $this->input->get_post('grade_id');
        $forceRefresh = ($this->input->get_post('refresh') === '1');

        // Calculate previous equal-length period for deltas
        $d1 = new DateTime($from);
        $d2 = new DateTime($to);
        $spanDays = (int) $d1->diff($d2)->format('%a') + 1;
        $prevTo   = date('Y-m-d', strtotime($from . ' -1 day'));
        $prevFrom = date('Y-m-d', strtotime($prevTo . ' -' . ($spanDays - 1) . ' days'));

        $this->load->driver('cache', array('adapter' => 'file', 'backup' => 'dummy'));
        $cacheKey = 'dash_v2_' . md5("{$from}|{$to}|{$customer_id}|{$grade_id}");

        $payload = (!$forceRefresh) ? $this->cache->get($cacheKey) : false;

        if ($payload === false) {
            $curr      = $this->dash_v2->get_period_metrics($from, $to, $customer_id, $grade_id);
            $prev      = $this->dash_v2->get_period_metrics($prevFrom, $prevTo, $customer_id, $grade_id);
            $snapshots = $this->dash_v2->get_live_snapshots($customer_id, $grade_id);
            $daily     = $this->dash_v2->get_daily_trend($from, $to, $customer_id, $grade_id);
            $monthly   = $this->dash_v2->get_monthly_12m($to, $customer_id, $grade_id);
            $pareto    = $this->dash_v2->get_rejection_pareto($from, $to, $customer_id, $grade_id);
            $topRejPat = $this->dash_v2->get_top_rejection_patterns($from, $to, $customer_id, $grade_id);
            $gradeMix  = $this->dash_v2->get_grade_mix($from, $to, $customer_id, $grade_id);
            $topCust   = $this->dash_v2->get_top_customers($from, $to, $grade_id);
            $mrm       = $this->dash_v2->get_mrm_targets();
            $alerts    = $this->dash_v2->get_alerts($from, $to, $latestDate);
            $ops       = $this->dash_v2->get_operational_lists();

            $payload = array(
                'meta' => array(
                    'from_date'    => $from,
                    'to_date'      => $to,
                    'prev_from'    => $prevFrom,
                    'prev_to'      => $prevTo,
                    'span_days'    => $spanDays,
                    'latest_date'  => $latestDate,
                    'generated_at' => date('Y-m-d H:i:s'),
                    'cached'       => false,
                ),
                'kpi'          => $curr,
                'kpi_prev'     => $prev,
                'snapshots'    => $snapshots,
                'daily'        => $daily,
                'monthly_12m'  => $monthly,
                'pareto'       => $pareto,
                'top_rej_pat'  => $topRejPat,
                'grade_mix'    => $gradeMix,
                'top_cust'     => $topCust,
                'mrm_targets'  => $mrm,
                'alerts'       => $alerts,
                'ops'          => $ops,
            );

            $this->cache->save($cacheKey, $payload, 300); // 5-minute cache
        } else {
            $payload['meta']['cached'] = true;
        }

        $this->output
             ->set_content_type('application/json')
             ->set_output(json_encode($payload));
    }

    private function sanitize_date($value, $fallback)
    {
        if (empty($value) || !is_string($value)) {
            return $fallback;
        }
        $dt = DateTime::createFromFormat('Y-m-d', $value);
        if ($dt && $dt->format('Y-m-d') === $value) {
            return $value;
        }
        return $fallback;
    }
}
