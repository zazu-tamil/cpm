<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Scheduled maintenance / CLI jobs extracted from Dashboard::index().
 *
 * Usage (CLI):
 *   php index.php maintenance sync_dashboard_data
 *
 * Usage (HTTP - Admin only or local cron with CLI preferred):
 *   GET /maintenance/sync-dashboard-data
 */
class Maintenance extends CI_Controller {

    public function __construct()
    {
        parent::__construct();
        if (!is_cli() && !$this->session->userdata('cr_logged_in')) {
            show_error('Unauthorized', 403);
        }
        if (!is_cli() && (int) $this->session->userdata('cr_is_admin') !== 1) {
            show_error('Admin access required', 403);
        }
    }

    /**
     * Syncs melting produced_qty from pouring_box * no_of_cavity
     * and auto-closes work orders older than 90 days.
     */
    public function sync_dashboard_data()
    {
        $sqlProduced = "
            UPDATE melting_item_info AS c
            LEFT JOIN work_planning_info AS a ON c.work_planning_id = a.work_planning_id
            LEFT JOIN pattern_info AS b ON b.pattern_id = a.pattern_id
            SET c.produced_qty = (c.pouring_box * b.no_of_cavity)
            WHERE a.status != 'Delete'
              AND b.no_of_cavity IS NOT NULL
              AND ((c.pouring_box * b.no_of_cavity) != c.produced_qty)
        ";
        $this->db->query($sqlProduced);
        $affectedProduced = $this->db->affected_rows();

        $sqlCloseWo = "
            UPDATE work_order_info AS a
            SET a.`status` = 'Close'
            WHERE a.`status` = 'Active'
              AND DATEDIFF(NOW(), a.order_date) >= 90
        ";
        $this->db->query($sqlCloseWo);
        $affectedWo = $this->db->affected_rows();

        $result = array(
            'status'                 => 'ok',
            'executed_at'            => date('Y-m-d H:i:s'),
            'melting_qty_synced'     => $affectedProduced,
            'work_orders_auto_closed'=> $affectedWo,
        );

        if (is_cli()) {
            echo json_encode($result, JSON_PRETTY_PRINT) . PHP_EOL;
        } else {
            $this->output
                 ->set_content_type('application/json')
                 ->set_output(json_encode($result));
        }
    }
}
