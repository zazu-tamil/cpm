<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Purchase extends CI_Controller {

 
	public function index()
	{
		 
	}
    
     public function purchase_item_list()
	{
	    if(!$this->session->userdata('cr_logged_in'))  redirect();
       
        $data['js'] = 'purchase_item.inc';  
        
        if($this->input->post('mode') == 'Add')
        {
            $ins = array(
                    'item_name' => $this->input->post('item_name'),
                    'status' => $this->input->post('status')  ,                          
            );
            
            $this->db->insert('pur_item_info', $ins); 
            redirect('purchase-item-list');
        }
        
        if($this->input->post('mode') == 'Edit')
        {
            $upd = array(
                    'item_name' => $this->input->post('item_name'),
                    'status' => $this->input->post('status')  ,                  
            );
            
            $this->db->where('pur_item_id', $this->input->post('pur_item_id'));
            $this->db->update('pur_item_info', $upd); 
                            
            redirect('purchase-item-list/' . $this->uri->segment(2, 0)); 
        } 
         
        
        $this->load->library('pagination');
        
        
        $this->db->where('status != ', 'Delete'); 
        $this->db->from('pur_item_info');         
        $data['total_records'] = $cnt  = $this->db->count_all_results();  
        
        $data['sno'] = $this->uri->segment(2, 0);		
        	
        $config['base_url'] = trim(site_url('purchase-item-list/'), '/'. $this->uri->segment(2, 0));
        $config['total_rows'] = $cnt;
        $config['per_page'] = 50;
        $config['uri_segment'] = 2;
        //$config['num_links'] = 2; 
        $config['attributes'] = array('class' => 'page-link');
        $config['full_tag_open'] = '<ul class="pagination pagination-sm no-margin pull-right">';
        $config['full_tag_close'] = '</ul>';
        $config['num_tag_open'] = '<li class="page-item">';
        $config['num_tag_close'] = '</li>';
        $config['cur_tag_open'] = '<li class="page-item active"><a href="#" class="page-link">';
        $config['cur_tag_close'] = '<span class="sr-only">(current)</span></a></li>';
        $config['prev_tag_open'] = '<li class="page-item">';
        $config['prev_tag_close'] = '</li>';
        $config['next_tag_open'] = '<li class="page-item">';
        $config['next_tag_close'] = '</li>';
        $config['first_tag_open'] = '<li class="page-item">';
        $config['first_tag_close'] = '</li>';
        $config['last_tag_open'] = '<li class="page-item">';
        $config['last_tag_close'] = '</li>';
        $config['prev_link'] =  "Prev";
        $config['next_link'] =  "Next";
        $this->pagination->initialize($config);   
        
        $sql = "
                select 
                a.*
                from pur_item_info as a 
                where status != 'Delete'
                order by a.status asc ,a.item_name asc 
                limit ". $this->uri->segment(2, 0) .",". $config['per_page'] ."                
        ";
        
       
        
        $query = $this->db->query($sql);
       
        $data['record_list'] = array();
        foreach ($query->result_array() as $row)
        {
            $data['record_list'][] = $row;     
        }
        
        $data['pagination'] = $this->pagination->create_links();
        
        $this->load->view('page/purchase/purchase-item-list',$data); 
	} 
    
    public function material_inward_list()
	{
	    if(!$this->session->userdata('cr_logged_in'))  redirect(); 
        	    
        $data['js'] = 'material-inward.inc';  
        
        if($this->input->post('mode') == 'Add')
        {
            $ins = array(
                'inward_date' => $this->input->post('inward_date'),
                'po_no' => $this->input->post('po_no'),
                'po_date' => $this->input->post('po_date'),
                'item_id' => $this->input->post('item_id'),
                'supplier_name' => $this->input->post('supplier_name'), 
                'inv_no' => $this->input->post('inv_no'), 
                'expected_date' => $this->input->post('expected_date'), 
                'supplied_date' => $this->input->post('supplied_date'), 
                'ordered_qty' => $this->input->post('ordered_qty'), 
                'supplied_qty' => $this->input->post('supplied_qty'), 
                'accepted_qty' => $this->input->post('accepted_qty'), 
                'rejected_qty' => $this->input->post('rejected_qty'), 
                'rework_qty' => $this->input->post('rework_qty'), 
                'rework_qty' => $this->input->post('rework_qty'), 
                'rate_per_kg' => $this->input->post('rate_per_kg'), 
                'remarks' => $this->input->post('remarks'),    
                'status' => $this->input->post('status'),    
                'created_by' => $this->session->userdata('cr_user_id'),                          
                'created_datetime' => date('Y-m-d H:i:s')                         
            );
            
            $this->db->insert('purchase_inward_info', $ins); 
            redirect('material-inward');
        }
        
        if($this->input->post('mode') == 'Edit')
        {
            $upd = array(
                'inward_date' => $this->input->post('inward_date'),
                'po_no' => $this->input->post('po_no'),
                'po_date' => $this->input->post('po_date'),
                'item_id' => $this->input->post('item_id'),
                'supplier_name' => $this->input->post('supplier_name'), 
                'inv_no' => $this->input->post('inv_no'), 
                'expected_date' => $this->input->post('expected_date'), 
                'supplied_date' => $this->input->post('supplied_date'), 
                'ordered_qty' => $this->input->post('ordered_qty'), 
                'supplied_qty' => $this->input->post('supplied_qty'), 
                'accepted_qty' => $this->input->post('accepted_qty'), 
                'rejected_qty' => $this->input->post('rejected_qty'), 
                'rework_qty' => $this->input->post('rework_qty'), 
                'rework_qty' => $this->input->post('rework_qty'), 
                'rate_per_kg' => $this->input->post('rate_per_kg'), 
                'remarks' => $this->input->post('remarks'),  
                'status' => $this->input->post('status'), 
                'updated_by' => $this->session->userdata('cr_user_id'),                          
                'updated_datetime' => date('Y-m-d H:i:s')                  
            );
            
           // print_r($upd);
            
            $this->db->where('purchase_inward_id', $this->input->post('purchase_inward_id'));
            $this->db->update('purchase_inward_info', $upd); 
                            
            redirect('material-inward/' . $this->uri->segment(2, 0));  
        } 
        
        
         $data['user_level_opt'] = array(
                                        '1' => 'Admin',
                                        '2' => 'Moulding',
                                        '3' => 'Melting',
                                        '4' => 'Despatch',
                                        ); 

       /* 
        
       if(isset($_POST['srch_state'])) {
           $data['srch_state'] = $srch_state = $this->input->post('srch_state');
           $data['srch_area'] = $srch_area = $this->input->post('srch_area');
           $this->session->set_userdata('srch_state', $this->input->post('srch_state'));
           $this->session->set_userdata('srch_area', $this->input->post('srch_area'));
       }
       elseif($this->session->userdata('srch_state')){
           $data['srch_state'] = $srch_state = $this->session->userdata('srch_state') ;
           $data['srch_area'] = $srch_area = $this->session->userdata('srch_area') ;
       }
       
       if(!empty($srch_state)){
        $where = " a.state_name = '" . $srch_state . "'";
        $where .= " and (a.area_name like '%" . $srch_area . "%' or a.pincode like '%". $srch_area ."%' or a.district_name like '%". $srch_area ."%') ";
         
       } else {
        $where = " a.state_name = 'Tamil Nadu' ";
        $this->session->set_userdata('srch_state', 'Tamil Nadu');
        $data['srch_state'] = $srch_state =  'Tamil Nadu';
        $data['srch_area'] = $srch_area =  '';
       }
         */
        
        $this->load->library('pagination');
        
        $this->db->where('status != ', 'Delete'); 
        $this->db->from('purchase_inward_info as a');
        $data['total_records'] = $cnt  = $this->db->count_all_results();
        
        $data['sno'] = $this->uri->segment(2, 0);		
        	
        $config['base_url'] = trim(site_url('material-inward/'), '/'. $this->uri->segment(2, 0));
        $config['total_rows'] = $cnt;
        $config['per_page'] = 50;
        $config['uri_segment'] = 2;
        //$config['num_links'] = 2; 
        $config['attributes'] = array('class' => 'page-link');
        $config['full_tag_open'] = '<ul class="pagination pagination-sm no-margin pull-right">';
        $config['full_tag_close'] = '</ul>';
        $config['num_tag_open'] = '<li class="page-item">';
        $config['num_tag_close'] = '</li>';
        $config['cur_tag_open'] = '<li class="page-item active"><a href="#" class="page-link">';
        $config['cur_tag_close'] = '<span class="sr-only">(current)</span></a></li>';
        $config['prev_tag_open'] = '<li class="page-item">';
        $config['prev_tag_close'] = '</li>';
        $config['next_tag_open'] = '<li class="page-item">';
        $config['next_tag_close'] = '</li>';
        $config['first_tag_open'] = '<li class="page-item">';
        $config['first_tag_close'] = '</li>';
        $config['last_tag_open'] = '<li class="page-item">';
        $config['last_tag_close'] = '</li>'; 
        $config['prev_link'] =  "Prev";
        $config['next_link'] =  "Next";
        $this->pagination->initialize($config);   
        
        $sql = "
                select 
                a.*,
                b.item_name,
                b.itm_static
                from purchase_inward_info as a 
                left join pur_item_info as b on b.pur_item_id = a.item_id
                where a.status != 'Delete'  
                order by  a.inward_date desc, a.purchase_inward_id  desc 
                limit ". $this->uri->segment(2, 0) .",". $config['per_page'] ."                
        ";
        
        $data['record_list'] = array();
        
        $query = $this->db->query($sql);
       
        foreach ($query->result_array() as $row)
        {
            $data['record_list'][] = $row;     
        }
        
        $sql = "
                select 
                a.pur_item_id,                
                a.item_name             
                from pur_item_info as a  
                where status = 'Active' 
                order by a.item_name asc                 
        "; 
        
        $query = $this->db->query($sql);
        
        $data['itm_opt'] = array();
       
        foreach ($query->result_array() as $row)
        {
            $data['itm_opt'][$row['pur_item_id']] = $row['item_name'];     
        }
        
        $data['pagination'] = $this->pagination->create_links();
        
        $this->load->view('page/purchase/material-inward',$data); 
	} 
    
    
    public function inward_register()
	{
	    if(!$this->session->userdata('cr_logged_in'))  redirect();
        
        /*if($this->session->userdata('m_is_admin') != USER_ADMIN) 
        {
            echo "<h3 style='color:red;'>Permission Denied</h3>"; exit;
        } */
        	    
        $data['js'] = 'reports.inc'; 
        $data['submit_flg'] = false;
        
        if(isset($_POST['srch_from_date'])) {
           $data['srch_from_date'] = $srch_from_date = $this->input->post('srch_from_date'); 
           $data['srch_to_date'] = $srch_to_date = $this->input->post('srch_to_date'); 
            
       } else {
        $data['srch_from_date'] = $srch_from_date = '';
        $data['srch_to_date'] = $srch_to_date = ''; 
       }
       if(isset($_POST['srch_item_id'])) {
       $data['srch_item_id'] = $srch_item_id = $this->input->post('srch_item_id');
       } else {
        $data['srch_item_id'] = $srch_item_id = '';
       }
       
       
       $where = " 1=1 ";
      // $where1 = " 1=1 ";
       
       if(!empty($srch_from_date) && !empty($srch_to_date) ){
        $where .= " and a.inward_date between '" . $srch_from_date . "' and  '". $srch_to_date ."'";  
        //$where1 .= " and a.inward_date between '" . $srch_from_date . "' and  '". $srch_to_date ."'";  
        $data['submit_flg'] = true; 
       } 
       
       if(!empty($srch_item_id)){
        $where .= " and a.item_id = '" . $srch_item_id . "'";  
        //$where1 .= " and a.item_id = '" . $srch_item_id . "'";  
        $data['submit_flg'] = true; 
       } 
       
         
        
        if($data['submit_flg']) { 
            
        /*    
        
        $sql = "
            select * from 
            (
               (
                    select  
                    a.inward_date,
                    a.po_no,
                    a.po_date,
                    a.item_id,
                    a.supplier_name,
                    a.inv_no,
                    a.expected_date,
                    a.supplied_date,
                    a.ordered_qty,
                    a.supplied_qty,
                    a.accepted_qty,
                    a.rejected_qty,
                    a.rework_qty,
                    a.rate_per_kg,
                    a.remarks, 
                    b.item_name as item,
                    DATEDIFF(a.inward_date , a.supplied_date) as diff
                    from purchase_inward_info as a
                    left join pur_item_info as b on b.pur_item_id = a.item_id
                    where a.`status` = 'Active' and b.status = 'Active' and
                    $where      
                    order by a.inward_date asc , b.item_name asc   
                ) union all (
                
                   select
                    z.rej_date as inward_date,
                    '' as po_no,
                    '' as po_date,
                    3 as item_id,
                    z.customer as supplier_name,
                    '' as inv_no,
                    z.rej_date as expected_date,
                    z.rej_date as supplied_date,
                    sum(z.rej_inward_qty) as ordered_qty,
                    sum(z.rej_inward_qty) as supplied_qty,
                    sum(z.rej_inward_qty) as accepted_qty,
                    0 as rejected_qty,
                    0 as rework_qty,
                    0 as rate_per_kg,
                    '' as remarks, 
                    'C.I Scrap' as item,
                    DATEDIFF(z.rej_date , z.rej_date) as diff 
                    from
                    (
                      (
                           select 
                           a.rej_date,
                           b.pattern_id,
                           w.company_name as customer ,
                           round((sum(b.qty) * c.piece_weight_per_kg),2) as rej_inward_qty
                           from customer_rejection_info as a
                           left join customer_rejection_itm_info as b on b.customer_rejection_id = a.customer_rejection_id
                           left join pattern_info as c on c.pattern_id = b.pattern_id
                           left join customer_info as w on w.customer_id = c.customer_id
                           where a.`status` = 'Active' and b.`status` = 'Active'
                           and a.rej_date between '" . $srch_from_date . "' and  '". $srch_to_date ."'
                           group by a.rej_date , b.pattern_id
                           order by a.rej_date , b.pattern_id
                      ) union all (
                           select  
                           a.qc_date as rej_date,
                           b.pattern_id,
                           w.company_name as customer ,
                           round((sum(a.rejection_qty) * c.piece_weight_per_kg),2) as  rej_inward_qty 
                           from qc_inspection_info as a
                           left join work_planning_info as b on b.work_planning_id = a.work_planning_id
                           left join pattern_info as c on c.pattern_id =b.pattern_id
                           left join customer_info as w on w.customer_id = c.customer_id
                           where a.`status`='Active' and b.`status` = 'Planned'
                           and a.qc_date between '" . $srch_from_date . "' and  '". $srch_to_date ."'
                           group by a.qc_date , b.pattern_id
                           order by a.qc_date , b.pattern_id
                      )
                    ) as z
                     
                    group by z.rej_date
                    order by z.rej_date asc  
                )                        
             ) as y 
             order by y.inward_date asc             
        ";
        
        */
        
        $data['record_list'] = array();
        
        $sql = "    select  
                    a.inward_date,
                    a.po_no,
                    a.po_date,
                    a.item_id,
                    a.supplier_name,
                    a.inv_no,
                    a.expected_date,
                    a.supplied_date,
                    a.ordered_qty,
                    a.supplied_qty,
                    a.accepted_qty,
                    a.rejected_qty,
                    a.rework_qty,
                    a.rate_per_kg,
                    a.remarks, 
                    b.item_name as item,
                    DATEDIFF(a.inward_date , a.supplied_date) as diff
                    from purchase_inward_info as a
                    left join pur_item_info as b on b.pur_item_id = a.item_id
                    where a.`status` = 'Active' and b.status = 'Active' and
                    $where      
                    order by a.inward_date asc , b.item_name asc             
                ";
        
        
        $query = $this->db->query($sql); 
        
       
        foreach ($query->result_array() as $row)
        {
            $data['record_list'][$row['inward_date']][] = $row;     
        }
        
        
        $sql = "
            select
            z.rej_date as inward_date,
            '' as po_no,
            '' as po_date,
            3 as item_id,
            z.customer as supplier_name,
            '' as inv_no,
            z.rej_date as expected_date,
            z.rej_date as supplied_date,
            sum(z.rej_inward_qty) as ordered_qty,
            sum(z.rej_inward_qty) as supplied_qty,
            sum(z.rej_inward_qty) as accepted_qty,
            0 as rejected_qty,
            0 as rework_qty,
            0 as rate_per_kg,
            '' as remarks, 
            'C.I Scrap' as item,
            DATEDIFF(z.rej_date , z.rej_date) as diff 
            from
            (
              (
                   select 
                   a.rej_date,
                   b.pattern_id,
                   w.company_name as customer ,
                   round((sum(b.qty) * c.piece_weight_per_kg),2) as rej_inward_qty
                   from customer_rejection_info as a
                   left join customer_rejection_itm_info as b on b.customer_rejection_id = a.customer_rejection_id
                   left join pattern_info as c on c.pattern_id = b.pattern_id
                   left join customer_info as w on w.customer_id = c.customer_id
                   where a.`status` = 'Active' and b.`status` = 'Active'
                   and a.rej_date between '" . $srch_from_date . "' and  '". $srch_to_date ."'
                   group by a.rej_date ,c.customer_id, b.pattern_id
                   order by a.rej_date , c.customer_id ,b.pattern_id
              ) 
            ) as z
             
            group by z.rej_date , z.customer
            order by z.rej_date , z.customer asc  
        ";
        
        /*
        union all (
                   select  
                   a.qc_date as rej_date,
                   b.pattern_id,
                   w.company_name as customer ,
                   round((sum(a.rejection_qty) * c.piece_weight_per_kg),2) as  rej_inward_qty 
                   from qc_inspection_info as a
                   left join work_planning_info as b on b.work_planning_id = a.work_planning_id
                   left join pattern_info as c on c.pattern_id =b.pattern_id
                   left join customer_info as w on w.customer_id = c.customer_id
                   where a.`status`='Active' and b.`status` = 'Planned'
                   and a.qc_date between '" . $srch_from_date . "' and  '". $srch_to_date ."'
                   group by a.qc_date ,  c.customer_id , b.pattern_id
                   order by a.qc_date ,  c.customer_id , b.pattern_id
              )
        */
        
        
        
        $query = $this->db->query($sql);
        
        //$data['record_list'] = array();
       
        foreach ($query->result_array() as $row)
        {
            $data['record_list'][$row['inward_date']][] = $row;     
        }
        
        ksort($data['record_list']);
        
        $sql ="select 
                a.iso_label_ctnt,
                a.iso_label_ctnt_footer
                from iso_label_info as a
                where a.`status` = 'Active'
                and a.label_for = 'IRPD'
                and a.ason_date <= '". date('Y-m-d') ."'
                order by a.ason_date desc
                limit 1
                ";
                
         $query = $this->db->query($sql); 
         
         $data['iso_label'] = array();
       
        foreach ($query->result_array() as $row)
        {
            $data['iso_label'] = $row;     
        }
         
        
        }
        
        $sql = "
                select 
                a.pur_item_id,                
                a.item_name             
                from pur_item_info as a  
                where status = 'Active' 
                order by a.item_name asc                 
        "; 
        
        $query = $this->db->query($sql);
        
        $data['itm_opt'] = array();
       
        foreach ($query->result_array() as $row)
        {
            $data['itm_opt'][$row['pur_item_id']] = $row['item_name'];     
        } 
        
        $this->load->view('page/purchase/inward_register',$data); 
	}  
    
    
    public function inward_testing_register()
	{
	    if(!$this->session->userdata('cr_logged_in'))  redirect();
        
        /*if($this->session->userdata('m_is_admin') != USER_ADMIN) 
        {
            echo "<h3 style='color:red;'>Permission Denied</h3>"; exit;
        } */
        	    
        $data['js'] = 'reports.inc'; 
        $data['submit_flg'] = false;
        
        if(isset($_POST['srch_from_date'])) {
           $data['srch_from_date'] = $srch_from_date = $this->input->post('srch_from_date'); 
           $data['srch_to_date'] = $srch_to_date = $this->input->post('srch_to_date'); 
            
       } else {
        $data['srch_from_date'] = $srch_from_date = '';
        $data['srch_to_date'] = $srch_to_date = ''; 
       }
       if(isset($_POST['srch_item_id'])) {
       $data['srch_item_id'] = $srch_item_id = $this->input->post('srch_item_id');
       } else {
        $data['srch_item_id'] = $srch_item_id = '';
       }
       
       
       $where = " and 1=1 ";
       
       if(!empty($srch_from_date) && !empty($srch_to_date) ){
        $where .= " and a.inward_date between '" . $srch_from_date . "' and  '". $srch_to_date ."'";  
        $data['submit_flg'] = true; 
       } 
       
       if(!empty($srch_item_id)){
        $where .= " and a.item_id = '" . $srch_item_id . "'";  
        $data['submit_flg'] = true; 
       } 
       
         
        
        if($data['submit_flg']) { 
        
        
        $sql = "
            select 
                a.*,
                a.purchase_inward_id as pid,
                b.item_name as item,
                c.*
                from purchase_inward_info as a 
                left join pur_item_info as b on b.pur_item_id = a.item_id
                left join purchase_inward_testing_info as c on c.purchase_inward_id = a.purchase_inward_id and c.status != 'Delete'  
                where a.status != 'Delete'  
                $where  
                order by  a.inward_date asc, a.purchase_inward_id  asc  
        
        ";
        
        
        $query = $this->db->query($sql);
        
        $data['record_list'] = array();
       
        foreach ($query->result_array() as $row)
        {
            $data['record_list'][] = $row;     
        }
        
        
        $sql ="select 
                a.iso_label_ctnt,
                a.iso_label_ctnt_footer
                from iso_label_info as a
                where a.`status` = 'Active'
                and a.label_for = 'IMTR'
                and a.ason_date <= '". date('Y-m-d') ."'
                order by a.ason_date desc
                limit 1
                ";
                
         $query = $this->db->query($sql); 
         
         $data['iso_label'] = array();
       
        foreach ($query->result_array() as $row)
        {
            $data['iso_label'] = $row;     
        }
         
        
        }
        
        $sql = "
                select 
                a.pur_item_id,                
                a.item_name             
                from pur_item_info as a  
                where status = 'Active' 
                order by a.item_name asc                 
        "; 
        
        $query = $this->db->query($sql);
        
        $data['itm_opt'] = array();
       
        foreach ($query->result_array() as $row)
        {
            $data['itm_opt'][$row['pur_item_id']] = $row['item_name'];     
        } 
        
        $this->load->view('page/purchase/inward_testing_register',$data); 
	}  
    
    public function material_issue()
	{
	    if(!$this->session->userdata('cr_logged_in'))  redirect();
        
        /*if($this->session->userdata('m_is_admin') != USER_ADMIN) 
        {
            echo "<h3 style='color:red;'>Permission Denied</h3>"; exit;
        } */
        	    
        $data['js'] = 'reports.inc'; 
        $data['submit_flg'] = false;
        
        if(isset($_POST['srch_from_date'])) {
           $data['srch_from_date'] = $srch_from_date = $this->input->post('srch_from_date'); 
           $data['srch_to_date'] = $srch_to_date = $this->input->post('srch_to_date'); 
            
       } else {
        $data['srch_from_date'] = $srch_from_date = '';
        $data['srch_to_date'] = $srch_to_date = ''; 
       }
       
       
       
       if(!empty($srch_from_date) && !empty($srch_to_date) ){
        $where = " and a.moulding_date between '" . $srch_from_date . "' and  '". $srch_to_date ."'";  
        $where_mlt = " and a.melting_date between '" . $srch_from_date . "' and  '". $srch_to_date ."'";  
        $data['submit_flg'] = true; 
       } 
       
         
        
        if($data['submit_flg']) { 
        
         
        
        $sql = "
                select 
                a.moulding_date as issue_date, 
                sum(a.bentonite) as bentonite,
                sum(a.bentokol) as bentokol  
                from moulding_material_log as a
                where a.`status` = 'Active' 
                $where
                group by a.moulding_date  
                order by a.moulding_date asc
        
        ";
        
        
        $query = $this->db->query($sql);
        
        $data['molding_item_list'] = array();
       
        foreach ($query->result_array() as $row)
        {
            foreach($row as $fld => $val){
             if($fld != 'issue_date')
                $data['molding_item_list'][$row['issue_date']][] = array( 'item' => $fld , 'qty' => $val);    
            }   
        }
        
        
       $sql_melt = "
            select 
            a.melting_date,
            sum(if(a.boring = '',0, a.boring)) as boring,
            sum(if(a.ms = '',0, a.ms)) as ms, 
           
            sum(if(a.CI_scrap = '',0, a.CI_scrap)) as CI_scrap,  
            sum(if(a.pig_iron = '',0, a.pig_iron)) as pig_iron,  
            sum(if(a.spillage = '',0, a.spillage)) as spillage,  
            sum(if(a.C = '',0, a.C)) as C,   
            round(sum(if(a.SI = '',0, a.SI)),2) as SI,   
            round(sum(if(a.Mn = '',0, a.Mn)),2) as Mn,  
            sum(if(a.S = '',0, a.S)) as S, 
            sum(if(a.Cu = '',0, a.Cu)) as Cu,  
            sum(if(a.Cr = '',0, a.Cr)) as Cr, 
            sum(if(a.graphite_coke = '',0, a.graphite_coke)) as graphite_coke, 
            sum(if(a.fe_si_mg = '',0, a.fe_si_mg)) as fe_si_mg,  
            sum(if(a.fe_sulphur = '',0, a.fe_sulphur)) as fe_sulphur,  
            sum(if(a.inoculant = '',0, a.inoculant)) as inoculant,  
            sum(if(a.pyrometer_tip = '',0, a.pyrometer_tip)) as pyrometer_tip
            from melting_heat_log_info as a
            where a.`status` = 'Active'
            $where_mlt
            group by a.melting_date
            order by a.melting_date asc
        ";
        
        // sum(if(a.foundry_return = '',0, a.foundry_return)) as foundry_return, 
        
        $query = $this->db->query($sql_melt);
        
       $data['melting_item_list'] = array();
       
        foreach ($query->result_array() as $row)
        {   
            foreach($row as $fld => $val){
             if($fld != 'melting_date' && $val != 0)
                $data['melting_item_list'][$row['melting_date']][] = array( 'item' => $fld , 'qty' => $val);    
            } 
        }
        
         
        
        $sql ="select 
                a.iso_label_ctnt,
                a.iso_label_ctnt_footer
                from iso_label_info as a
                where a.`status` = 'Active'
                and a.label_for = 'MIS'
                and a.ason_date <= '". date('Y-m-d') ."'
                order by a.ason_date desc
                limit 1
                ";
                
         $query = $this->db->query($sql); 
         
         $data['iso_label'] = array();
       
        foreach ($query->result_array() as $row)
        {
            $data['iso_label'] = $row;     
        }  
        
        $sql ="select 
                a.item_name,
                a.itm_static
                from pur_item_info as a
                where a.`status` = 'Active' 
                order by a.item_name asc 
                ";
                
         $query = $this->db->query($sql); 
         
         $data['item_label'] = array();
       
        foreach ($query->result_array() as $row)
        {
            $data['item_label'][$row['itm_static']] = $row['item_name'];     
        }  
        
        
        
        }
        
        $this->load->view('page/purchase/material_issue',$data); 
	} 
    
    public function material_request()
	{
	    if(!$this->session->userdata('cr_logged_in'))  redirect();
        
        /*if($this->session->userdata('m_is_admin') != USER_ADMIN) 
        {
            echo "<h3 style='color:red;'>Permission Denied</h3>"; exit;
        } */
        	    
        $data['js'] = 'reports.inc'; 
        $data['submit_flg'] = false;
        
        if(isset($_POST['srch_from_date'])) {
           $data['srch_from_date'] = $srch_from_date = $this->input->post('srch_from_date'); 
           $data['srch_to_date'] = $srch_to_date = $this->input->post('srch_to_date'); 
            
       } else {
        $data['srch_from_date'] = $srch_from_date = '';
        $data['srch_to_date'] = $srch_to_date = ''; 
       }
       
       
       
       if(!empty($srch_from_date) && !empty($srch_to_date) ){
        $where = " and a.moulding_date between '" . $srch_from_date . "' and  '". $srch_to_date ."'";  
        $where_mlt = " and a.melting_date between '" . $srch_from_date . "' and  '". $srch_to_date ."'";  
        $data['submit_flg'] = true; 
       } 
       
         
        
        if($data['submit_flg']) { 
        
         
        
        $sql = "
                select 
                a.moulding_date as issue_date, 
                sum(a.bentonite) as bentonite,
                sum(a.bentokol) as bentokol  
                from moulding_material_log as a
                where a.`status` = 'Active' 
                $where
                group by a.moulding_date  
                order by a.moulding_date asc
        
        ";
        
        
        $query = $this->db->query($sql);
        
        $data['molding_item_list'] = array();
       
        foreach ($query->result_array() as $row)
        {
            foreach($row as $fld => $val){
             if($fld != 'issue_date')
                $data['molding_item_list'][$row['issue_date']][] = array( 'item' => $fld , 'qty' => $val);    
            }   
        }
        
        
       $sql_melt = "
            select 
            a.melting_date,
            sum(if(a.boring = '',0, a.boring)) as boring,
            sum(if(a.ms = '',0, a.ms)) as ms, 
           
            sum(if(a.CI_scrap = '',0, a.CI_scrap)) as CI_scrap,  
            sum(if(a.pig_iron = '',0, a.pig_iron)) as pig_iron,  
            sum(if(a.spillage = '',0, a.spillage)) as spillage,  
            sum(if(a.C = '',0, a.C)) as C,   
            round(sum(if(a.SI = '',0, a.SI)),2) as SI,   
            round(sum(if(a.Mn = '',0, a.Mn)),2) as Mn,  
            sum(if(a.S = '',0, a.S)) as S, 
            sum(if(a.Cu = '',0, a.Cu)) as Cu,  
            sum(if(a.Cr = '',0, a.Cr)) as Cr, 
            sum(if(a.graphite_coke = '',0, a.graphite_coke)) as graphite_coke, 
            sum(if(a.fe_si_mg = '',0, a.fe_si_mg)) as fe_si_mg,  
            sum(if(a.fe_sulphur = '',0, a.fe_sulphur)) as fe_sulphur,  
            sum(if(a.inoculant = '',0, a.inoculant)) as inoculant,  
            sum(if(a.pyrometer_tip = '',0, a.pyrometer_tip)) as pyrometer_tip
            from melting_heat_log_info as a
            where a.`status` = 'Active'
            $where_mlt
            group by a.melting_date
            order by a.melting_date asc
        ";
        
        // sum(if(a.foundry_return = '',0, a.foundry_return)) as foundry_return, 
        
        $query = $this->db->query($sql_melt);
        
       $data['melting_item_list'] = array();
       
        foreach ($query->result_array() as $row)
        {   
            foreach($row as $fld => $val){
             if($fld != 'melting_date' && $val != 0)
                $data['melting_item_list'][$row['melting_date']][] = array( 'item' => $fld , 'qty' => $val);    
            } 
        }
        
         
        
        $sql ="select 
                a.iso_label_ctnt,
                a.iso_label_ctnt_footer
                from iso_label_info as a
                where a.`status` = 'Active'
                and a.label_for = 'MIS'
                and a.ason_date <= '". date('Y-m-d') ."'
                order by a.ason_date desc
                limit 1
                ";
                
         $query = $this->db->query($sql); 
         
         $data['iso_label'] = array();
       
        foreach ($query->result_array() as $row)
        {
            $data['iso_label'] = $row;     
        }  
        
        $sql ="select 
                a.item_name,
                a.itm_static
                from pur_item_info as a
                where a.`status` = 'Active' 
                order by a.item_name asc 
                ";
                
         $query = $this->db->query($sql); 
         
         $data['item_label'] = array();
       
        foreach ($query->result_array() as $row)
        {
            $data['item_label'][$row['itm_static']] = $row['item_name'];     
        }  
        
        
        
        }
        
        $this->load->view('page/purchase/material_request',$data); 
	} 
    
    
    public function opening_stock_item_list()
	{
	    if(!$this->session->userdata('cr_logged_in'))  redirect(); 
        	    
        $data['js'] = 'pur-stock.inc';  
        
        if($this->input->post('mode') == 'Add')
        {
            $ins = array(
                    'stock_date' => $this->input->post('stock_date'),
                    'item_id' => $this->input->post('item_id'),  
                    'stock_qty' => $this->input->post('stock_qty'), 
                    'created_by' => $this->session->userdata('cr_user_id'),                          
                    'created_datetime' => date('Y-m-d H:i:s')                           
            );
            
            $this->db->insert('op_pur_itm_stock_info', $ins); 
            redirect('opening-stock-item-list');
        }
        
        if($this->input->post('mode') == 'Edit')
        {
            $upd = array(
                    'stock_date' => $this->input->post('stock_date'),
                    'item_id' => $this->input->post('item_id'),  
                    'stock_qty' => $this->input->post('stock_qty'), 
                    'updated_by' => $this->session->userdata('cr_user_id'),                          
                    'updated_datetime' => date('Y-m-d H:i:s')                 
            );
            
            $this->db->where('op_pur_itm_stock_id', $this->input->post('op_pur_itm_stock_id'));
            $this->db->update('op_pur_itm_stock_info', $upd); 
                            
            redirect('opening-stock-item-list/' . $this->uri->segment(2, 0)); 
        }  
         
         
        
       $this->load->library('pagination');
        
       if(isset($_POST['srch_customer'])) {
           $data['srch_item'] = $srch_item = $this->input->post('srch_item'); 
           $this->session->set_userdata('srch_item', $this->input->post('srch_item'));
            
       }
       elseif($this->session->userdata('srch_item')){
           $data['srch_item'] = $srch_item = $this->session->userdata('srch_item') ; 
       }else {
           $data['srch_item'] = $srch_item = '';
       }
       
       
       
       
       $where = '1=1';

       if(!empty($srch_item)){
         $where .= " and a.item_id = '". $srch_item ."'";
       } 
         
        $this->db->where($where); 
        $this->db->from('op_pur_itm_stock_info as a');         
        $data['total_records'] = $cnt  = $this->db->count_all_results();  
        
        $data['sno'] = $this->uri->segment(2, 0);		
        	
        $config['base_url'] = trim(site_url('opening-stock-item/'), '/'. $this->uri->segment(2, 0));
        $config['total_rows'] = $cnt;
        $config['per_page'] = 20;
        $config['uri_segment'] = 2;
        //$config['num_links'] = 2; 
        $config['attributes'] = array('class' => 'page-link');
        $config['full_tag_open'] = '<ul class="pagination pagination-sm no-margin pull-right">';
        $config['full_tag_close'] = '</ul>';
        $config['num_tag_open'] = '<li class="page-item">';
        $config['num_tag_close'] = '</li>';
        $config['cur_tag_open'] = '<li class="page-item active"><a href="#" class="page-link">';
        $config['cur_tag_close'] = '<span class="sr-only">(current)</span></a></li>';
        $config['prev_tag_open'] = '<li class="page-item">';
        $config['prev_tag_close'] = '</li>';
        $config['next_tag_open'] = '<li class="page-item">';
        $config['next_tag_close'] = '</li>';
        $config['first_tag_open'] = '<li class="page-item">';
        $config['first_tag_close'] = '</li>';
        $config['last_tag_open'] = '<li class="page-item">';
        $config['last_tag_close'] = '</li>';
        $config['prev_link'] =  "Prev";
        $config['next_link'] =  "Next";
        $this->pagination->initialize($config);   
        
        $sql = "
                select  
                a.*,
                b.*
                from op_pur_itm_stock_info as a
                left join pur_item_info as b on b.pur_item_id = a.item_id 
                where ". $where ."
                order by  a.stock_date desc , b.item_name asc
                limit ". $this->uri->segment(2, 0) .",". $config['per_page'] ."                
        ";
        
        //a.status = 'Booked'  
        
        $query = $this->db->query($sql);
        
        $data['record_list'] = array();
       
        foreach ($query->result_array() as $row)
        {
            $data['record_list'][] = $row;     
        }
        
        $sql = "
                select 
                a.pur_item_id,                
                a.item_name             
                from pur_item_info as a  
                where status = 'Active' 
                order by a.item_name asc                 
        "; 
        
        $query = $this->db->query($sql);
        
        $data['item_opt'] = array();
       
        foreach ($query->result_array() as $row)
        {
            $data['item_opt'][$row['pur_item_id']] = $row['item_name'];     
        }
         
        
        $data['pagination'] = $this->pagination->create_links();
        
        $this->load->view('page/purchase/opening_stock_item_list',$data); 
	}  
    
    
    public function adj_stock_item_list()
	{
	    if(!$this->session->userdata('cr_logged_in'))  redirect(); 
        	    
        $data['js'] = 'adj-pur-stock.inc';  
        
        if($this->input->post('mode') == 'Add')
        {
            $ins = array(
                    'adj_date' => $this->input->post('adj_date'),
                    'item_id' => $this->input->post('item_id'),  
                    'adj_qty' => $this->input->post('adj_qty'), 
                    'created_by' => $this->session->userdata('cr_user_id'),                          
                    'created_datetime' => date('Y-m-d H:i:s')                           
            );
            
            $this->db->insert('adj_pur_itm_stock_info', $ins); 
            redirect('adj-stock-item-list');
        }
        
        if($this->input->post('mode') == 'Edit')
        {
            $upd = array(
                    'adj_date' => $this->input->post('adj_date'),
                    'item_id' => $this->input->post('item_id'),  
                    'adj_qty' => $this->input->post('adj_qty'), 
                    'updated_by' => $this->session->userdata('cr_user_id'),                          
                    'updated_datetime' => date('Y-m-d H:i:s')                 
            );
            
            $this->db->where('adj_pur_itm_stock_id', $this->input->post('adj_pur_itm_stock_id'));
            $this->db->update('adj_pur_itm_stock_info', $upd); 
                            
            redirect('adj-stock-item-list/' . $this->uri->segment(2, 0)); 
        }  
         
         
        
       $this->load->library('pagination');
        
       if(isset($_POST['srch_customer'])) {
           $data['srch_item'] = $srch_item = $this->input->post('srch_item'); 
           $this->session->set_userdata('srch_item', $this->input->post('srch_item'));
            
       }
       elseif($this->session->userdata('srch_item')){
           $data['srch_item'] = $srch_item = $this->session->userdata('srch_item') ; 
       }else {
           $data['srch_item'] = $srch_item = '';
       }
       
       
       
       
       $where = '1=1';

       if(!empty($srch_item)){
         $where .= " and a.item_id = '". $srch_item ."'";
       } 
         
        $this->db->where($where); 
        $this->db->from('adj_pur_itm_stock_info as a');         
        $data['total_records'] = $cnt  = $this->db->count_all_results();  
        
        $data['sno'] = $this->uri->segment(2, 0);		
        	
        $config['base_url'] = trim(site_url('adj-stock-item/'), '/'. $this->uri->segment(2, 0));
        $config['total_rows'] = $cnt;
        $config['per_page'] = 20;
        $config['uri_segment'] = 2;
        //$config['num_links'] = 2; 
        $config['attributes'] = array('class' => 'page-link');
        $config['full_tag_open'] = '<ul class="pagination pagination-sm no-margin pull-right">';
        $config['full_tag_close'] = '</ul>';
        $config['num_tag_open'] = '<li class="page-item">';
        $config['num_tag_close'] = '</li>';
        $config['cur_tag_open'] = '<li class="page-item active"><a href="#" class="page-link">';
        $config['cur_tag_close'] = '<span class="sr-only">(current)</span></a></li>';
        $config['prev_tag_open'] = '<li class="page-item">';
        $config['prev_tag_close'] = '</li>';
        $config['next_tag_open'] = '<li class="page-item">';
        $config['next_tag_close'] = '</li>';
        $config['first_tag_open'] = '<li class="page-item">';
        $config['first_tag_close'] = '</li>';
        $config['last_tag_open'] = '<li class="page-item">';
        $config['last_tag_close'] = '</li>';
        $config['prev_link'] =  "Prev";
        $config['next_link'] =  "Next";
        $this->pagination->initialize($config);   
        
        $sql = "
                select  
                a.*,
                b.*
                from adj_pur_itm_stock_info as a
                left join pur_item_info as b on b.pur_item_id = a.item_id 
                where ". $where ."
                order by  a.adj_date desc , b.item_name asc
                limit ". $this->uri->segment(2, 0) .",". $config['per_page'] ."                
        ";
        
        //a.status = 'Booked'  
        
        $query = $this->db->query($sql);
        
        $data['record_list'] = array();
       
        foreach ($query->result_array() as $row)
        {
            $data['record_list'][] = $row;     
        }
        
        $sql = "
                select 
                a.pur_item_id,                
                a.item_name             
                from pur_item_info as a  
                where status = 'Active' 
                order by a.item_name asc                 
        "; 
        
        $query = $this->db->query($sql);
        
        $data['item_opt'] = array();
       
        foreach ($query->result_array() as $row)
        {
            $data['item_opt'][$row['pur_item_id']] = $row['item_name'];     
        }
         
        
        $data['pagination'] = $this->pagination->create_links();
        
        $this->load->view('page/purchase/adj_stock_item_list',$data); 
	}  
    
    public function stock_report()
	{
	    if(!$this->session->userdata('cr_logged_in'))  redirect();
        
        /*if($this->session->userdata('m_is_admin') != USER_ADMIN) 
        {
            echo "<h3 style='color:red;'>Permission Denied</h3>"; exit;
        } */
        	    
        $data['js'] = 'reports.inc'; 
        $data['submit_flg'] = false;
        
        if(isset($_POST['srch_from_date'])) {
           $data['srch_from_date'] = $srch_from_date = $this->input->post('srch_from_date'); 
           $data['srch_to_date'] = $srch_to_date = $this->input->post('srch_to_date'); 
           $data['srch_item_id'] = $srch_item_id = $this->input->post('srch_item_id'); 
           $data['submit_flg'] = true; 
       } else {
            $data['srch_from_date'] = $srch_from_date = '';
            $data['srch_to_date'] = $srch_to_date = '';
            $data['srch_item_id'] = $srch_item_id= ''; 
       }
       
       
       
        $sql = "
                select 
                a.pur_item_id,                
                a.item_name,
                a.itm_static             
                from pur_item_info as a  
                where status = 'Active' 
                order by a.item_name asc                 
        "; 
        
        $query = $this->db->query($sql);
        
        $data['item_opt'] = array();
        $data['item_list'] = array();
       
        foreach ($query->result_array() as $row)
        {
            $data['item_opt'][$row['pur_item_id']] = $row['item_name'];     
            $data['item_list'][$row['pur_item_id']] = $row['itm_static'];     
        } 
       
       
        
        
        
        if($data['submit_flg'] and $srch_item_id != '') {
            
            $data['item_opt1'][$srch_item_id] = $data['item_opt'][$srch_item_id];
            
            $data['op_stock_qty'] = array();
            $data['op_stock_frmdate'] = array();
            $data['op_issued_qty'] = array(); 
            $data['op_adj_qty'] = array();
            
            // Initialize default values for all active items
            foreach ($data['item_opt'] as $item_id => $item_name) {
                if(!empty($srch_item_id) && $srch_item_id != $item_id) continue;
                $data['op_stock_qty'][$item_id] = 0;
                $data['op_stock_frmdate'][$item_id] = $srch_from_date;
                $data['op_issued_qty'][$item_id] = 0;
                $data['op_adj_qty'][$item_id] = 0;
            }
            
            // 1. Fetch opening stock dates and quantities
            $sql_op_stock = "
                SELECT a1.item_id, a1.stock_date, SUM(a1.stock_qty) as stock_qty
                FROM op_pur_itm_stock_info a1
                INNER JOIN (
                    SELECT item_id, MAX(stock_date) as stock_date
                    FROM op_pur_itm_stock_info
                    WHERE stock_date <= '" . $srch_from_date . "' 
                    GROUP BY item_id
                ) b1 ON a1.item_id = b1.item_id AND a1.stock_date = b1.stock_date
                GROUP BY a1.item_id, a1.stock_date
            ";
            $query_op_stock = $this->db->query($sql_op_stock);
            
            foreach ($query_op_stock->result_array() as $row) {
                if(!empty($srch_item_id) && $srch_item_id != $row['item_id']) continue;
                if (isset($data['op_stock_qty'][$row['item_id']])) {
                    $data['op_stock_qty'][$row['item_id']] = $row['stock_qty'];
                    $data['op_stock_frmdate'][$row['item_id']] = $row['stock_date'];
                }
            }
            
            // 2. Add inwards to op_stock_qty between frmdate and srch_from_date - 1 day
            $sql_inwards = "
                SELECT item_id, inward_date, SUM(accepted_qty) as inward_qty
                FROM purchase_inward_info
                WHERE status = 'Active' AND inward_date < '" . $srch_from_date . "'
            ";
            if(!empty($srch_item_id)) {
                $sql_inwards .= " AND item_id = " . $srch_item_id;
            }
            $sql_inwards .= " GROUP BY item_id, inward_date";
            
            $query_inwards = $this->db->query($sql_inwards);
            foreach ($query_inwards->result_array() as $row) {
                $item_id = $row['item_id'];
                if (isset($data['op_stock_frmdate'][$item_id]) && $row['inward_date'] >= $data['op_stock_frmdate'][$item_id]) {
                    $data['op_stock_qty'][$item_id] += $row['inward_qty'];
                }
            }
            
            // 3. Add customer rejection inwards to op_stock_qty (Item 3)
            if (empty($srch_item_id) || $srch_item_id == '3') {
                $sql_rej_c = "
                    SELECT v.rej_date, round(sum(y.qty * n.piece_weight_per_kg), 2) as rej_qty
                    FROM customer_rejection_info v
                    LEFT JOIN customer_rejection_itm_info y ON y.customer_rejection_id = v.customer_rejection_id
                    LEFT JOIN pattern_info n ON n.pattern_id = y.pattern_id
                    WHERE v.status = 'Active' AND y.status = 'Active' AND v.rej_date < '" . $srch_from_date . "'
                    GROUP BY v.rej_date
                ";
                $query_rej_c = $this->db->query($sql_rej_c);
                foreach ($query_rej_c->result_array() as $row) {
                    if (isset($data['op_stock_frmdate']['3']) && $row['rej_date'] >= $data['op_stock_frmdate']['3']) {
                        $data['op_stock_qty']['3'] += $row['rej_qty'];
                    }
                }
                
                $sql_rej_qc = "
                    SELECT a.qc_date as rej_date, round(sum(a.rejection_qty * c.piece_weight_per_kg), 2) as rej_qty
                    FROM qc_inspection_info a
                    LEFT JOIN work_planning_info b ON b.work_planning_id = a.work_planning_id
                    LEFT JOIN pattern_info c ON c.pattern_id = b.pattern_id
                    WHERE a.status = 'Active' AND b.status = 'Planned' AND a.qc_date < '" . $srch_from_date . "'
                    GROUP BY a.qc_date
                ";
                $query_rej_qc = $this->db->query($sql_rej_qc);
                foreach ($query_rej_qc->result_array() as $row) {
                    if (isset($data['op_stock_frmdate']['3']) && $row['rej_date'] >= $data['op_stock_frmdate']['3']) {
                        $data['op_stock_qty']['3'] += $row['rej_qty'];
                    }
                }
            }
            
            // 4. Add foundry return inwards to op_stock_qty (Item 18)
            if (empty($srch_item_id) || $srch_item_id == '18') {
                $sql_fr = "
                    SELECT a.melting_date, 
                           sum( (b.pouring_box * round(c.planned_box_wt / c.planned_box, 3)) ) as liq_metal,
                           sum( round(d.casting_weight * b.pouring_box, 3) ) as p_cast_wt
                    FROM melting_heat_log_info a
                    LEFT JOIN melting_item_info b ON b.melting_heat_log_id = a.melting_heat_log_id
                    LEFT JOIN work_planning_info c ON c.work_planning_id = b.work_planning_id
                    LEFT JOIN pattern_info d ON d.pattern_id = c.pattern_id
                    WHERE a.melting_date < '" . $srch_from_date . "'
                    GROUP BY a.melting_date
                ";
                $query_fr = $this->db->query($sql_fr);
                foreach ($query_fr->result_array() as $row) {
                    if (isset($data['op_stock_frmdate']['18']) && $row['melting_date'] >= $data['op_stock_frmdate']['18']) {
                        $fr_wt = $row['liq_metal'] - $row['p_cast_wt'];
                        $data['op_stock_qty']['18'] += $fr_wt;
                    }
                }
            }
            
            // 5. Calculate op_adj_qty for all items
            $sql_adj = "
                SELECT item_id, adj_date, SUM(adj_qty) as adj_qty
                FROM adj_pur_itm_stock_info
                WHERE adj_date < '" . $srch_from_date . "'
            ";
            if(!empty($srch_item_id)) {
                $sql_adj .= " AND item_id = " . $srch_item_id;
            }
            $sql_adj .= " GROUP BY item_id, adj_date";
            
            $query_adj = $this->db->query($sql_adj);
            foreach ($query_adj->result_array() as $row) {
                $item_id = $row['item_id'];
                if (isset($data['op_stock_frmdate'][$item_id]) && $row['adj_date'] >= $data['op_stock_frmdate'][$item_id]) {
                    $data['op_adj_qty'][$item_id] += $row['adj_qty'];
                }
            }
            
            // 6. Calculate op_issued_qty from melting_heat_log_info
            $sql_melt = "
                SELECT melting_date, boring, ms, CI_scrap, pig_iron, spillage, C, SI, Mn, S, Cu, Cr, ni, mo, graphite_coke, fe_si_mg, fe_sulphur, inoculant, pyrometer_tip, foundry_return
                FROM melting_heat_log_info
                WHERE status = 'Active' AND melting_date < '" . $srch_from_date . "'
            ";
            $query_melt = $this->db->query($sql_melt);
            foreach ($query_melt->result_array() as $row) {
                foreach ($data['item_opt'] as $item_id => $item_name) {
                    if (!empty($srch_item_id) && $srch_item_id != $item_id) continue;
                    
                    if ($item_id != '4' && $item_id != '5' && $item_id != '18') {
                        $itm_static = isset($data['item_list'][$item_id]) ? $data['item_list'][$item_id] : '';
                        if ($itm_static && isset($row[$itm_static]) && isset($data['op_stock_frmdate'][$item_id]) && $row['melting_date'] >= $data['op_stock_frmdate'][$item_id]) {
                            $val = $row[$itm_static] == '' ? 0 : $row[$itm_static];
                            $data['op_issued_qty'][$item_id] += $val;
                        }
                    }
                    
                    if ($item_id == '18' && isset($data['op_stock_frmdate']['18']) && $row['melting_date'] >= $data['op_stock_frmdate']['18']) {
                        $fr = ($row['foundry_return'] == '' ? 0 : $row['foundry_return']) + ($row['spillage'] == '' ? 0 : $row['spillage']);
                        $data['op_issued_qty']['18'] += $fr;
                    }
                }
            }
            
            // 7. Calculate op_issued_qty from moulding_material_log (for items 4, 5)
            if (empty($srch_item_id) || $srch_item_id == '4' || $srch_item_id == '5') {
                $sql_mold = "
                    SELECT moulding_date, bentonite, bentokol
                    FROM moulding_material_log
                    WHERE status = 'Active' AND moulding_date < '" . $srch_from_date . "'
                ";
                $query_mold = $this->db->query($sql_mold);
                foreach ($query_mold->result_array() as $row) {
                    foreach (['4', '5'] as $item_id) {
                        if (!empty($srch_item_id) && $srch_item_id != $item_id) continue;
                        $itm_static = isset($data['item_list'][$item_id]) ? $data['item_list'][$item_id] : '';
                        if ($itm_static && isset($row[$itm_static]) && isset($data['op_stock_frmdate'][$item_id]) && $row['moulding_date'] >= $data['op_stock_frmdate'][$item_id]) {
                            $val = $row[$itm_static] == '' ? 0 : $row[$itm_static];
                            $data['op_issued_qty'][$item_id] += $val;
                        }
                    }
                }
            }
        
        
        //print_r($data['op_issued_qty']);
           
      /*   $sql = "
            select
            z.item_id,
            sum(z.inward_qty) as inward_qty
            from
            (
                (
                select  
                a.item_id,
                sum(a.accepted_qty) as inward_qty 
                from purchase_inward_info as a 
                where a.`status` = 'Active' 
                and a.inward_date between '" . $srch_from_date . "' and  '". $srch_to_date ."'      
                group by a.item_id 
                ) union all (
                select 
                '3' as item_id,
                sum(b.qty) as inward_qty
                from customer_rejection_info as a
                left join customer_rejection_itm_info as b on b.customer_rejection_id = a.customer_rejection_id
                where a.`status` = 'Active' and b.`status` = 'Active'
                and a.rej_date between '" . $srch_from_date . "' and  '". $srch_to_date ."' 
                ) 
            ) as z
            group by z.item_id
            order by z.item_id
        "; */
         
        
       $sql = " 
            select  
            a.item_id,
            a.inward_date,
            sum(a.accepted_qty) as inward_qty 
            from purchase_inward_info as a 
            where a.`status` = 'Active' 
            and a.inward_date between '" . $srch_from_date . "' and  '". $srch_to_date ."'";
            
      if(!empty($srch_item_id)) 
            $sql .= " and a.item_id = " . $srch_item_id ; 
            
      $sql .="            
            group by a.inward_date,  a.item_id 
            order by a.inward_date , a.item_id  
        ";
        
        
        $query = $this->db->query($sql);
        
        $data['inward_qty'] = array();
       
        foreach ($query->result_array() as $row)
        {
            $data['inward_qty'][$row['item_id']][$row['inward_date']] = $row['inward_qty'];     
        }
        
        
        if(!empty($srch_item_id) && $srch_item_id == '3'){ 
            
            $sql = "
                    select
                    '3' as item_id,
                    z.rej_date,
                    sum(z.rej_inward_qty) as rej_inward_qty
                    from
                    (
                        (
                             select 
                             a.rej_date,
                             b.pattern_id,
                             round((sum(b.qty) * c.piece_weight_per_kg),2) as rej_inward_qty
                             from customer_rejection_info as a
                             left join customer_rejection_itm_info as b on b.customer_rejection_id = a.customer_rejection_id
                             left join pattern_info as c on c.pattern_id = b.pattern_id
                             where a.`status` = 'Active' and b.`status` = 'Active'
                             and a.rej_date between '" . $srch_from_date . "' and  '". $srch_to_date ."' 
                             group by a.rej_date , b.pattern_id
                             order by a.rej_date , b.pattern_id
                        ) union all (
                             select  
                             a.qc_date as rej_date,
                             b.pattern_id,
                             round((sum(a.rejection_qty) * c.piece_weight_per_kg),2) as  rej_inward_qty 
                             from qc_inspection_info as a
                             left join work_planning_info as b on b.work_planning_id = a.work_planning_id
                             left join pattern_info as c on c.pattern_id =b.pattern_id
                             where a.`status`='Active' and b.`status` = 'Planned'
                             and a.qc_date between '" . $srch_from_date . "' and  '". $srch_to_date ."' 
                             group by a.qc_date , b.pattern_id
                             order by a.qc_date , b.pattern_id
                        )
                    ) as z
                    group by z.rej_date
                    order by z.rej_date asc
                    
            ";
            
            
            $query = $this->db->query($sql);
            
            $data['rej_inward_qty'] = array();
           
            foreach ($query->result_array() as $row)
            {
                $data['rej_inward_qty'][$row['item_id']][$row['rej_date']] = $row['rej_inward_qty'];     
            }
        } else {
            $data['rej_inward_qty'] = array();
        }
        
        
        // foundry_return
       
        if(!empty($srch_item_id) && $srch_item_id == '18'){  
        
            $sql = "
                select 
                v.melting_date,
                '18' as item_id,
                sum(v.liq_metal ) as liq_metal,
                sum(v.p_cast_wt) as p_cast_wt,
                (sum(v.liq_metal )  - sum(v.p_cast_wt )) as fr_wt
                from (
                    select 
                    a.melting_date, 
                    (round((c.planned_box_wt / c.planned_box),3)) as box_wt,
                    (b.pouring_box * round((c.planned_box_wt /c.planned_box),3)) as liq_metal ,
                    round((d.casting_weight * b.pouring_box),3) as p_cast_wt 
                    from melting_heat_log_info as a
                    left join melting_item_info as b on b.melting_heat_log_id = a.melting_heat_log_id
                    left join work_planning_info as c on c.work_planning_id = b.work_planning_id
                    left join pattern_info as d on d.pattern_id = c.pattern_id
                    where a.melting_date between '" . $srch_from_date . "' and  '". $srch_to_date ."' 
                    order by a.melting_date asc,a.days_heat_no asc 
                ) as v 
                group by v.melting_date
                order by v.melting_date asc
            ";
            
            $query = $this->db->query($sql);
            
            //$data['rej_inward_qty'] = array();
           
            foreach ($query->result_array() as $row)
            {
                $data['rej_inward_qty'][$row['item_id']][$row['melting_date']] = $row['fr_wt'];     
            }
        }
        
        
        
        
        
        $sql_melt = "
            select 
            a.melting_date,
            sum(if(a.boring = '',0, a.boring)) as boring,
            sum(if(a.ms = '',0, a.ms)) as ms, 
            sum(if(a.CI_scrap = '',0, a.CI_scrap)) as CI_scrap,  
            sum(if(a.pig_iron = '',0, a.pig_iron)) as pig_iron,  
            sum(if(a.spillage = '',0, a.spillage)) as spillage,  
            sum(if(a.C = '',0, a.C)) as C,   
            round(sum(if(a.SI = '',0, a.SI)),2) as SI,   
            round(sum(if(a.Mn = '',0, a.Mn)),2) as Mn,  
            sum(if(a.S = '',0, a.S)) as S, 
            sum(if(a.Cu = '',0, a.Cu)) as Cu,  
            sum(if(a.Cr = '',0, a.Cr)) as Cr, 
            sum(if(a.ni = '',0, a.ni)) as ni, 
            sum(if(a.mo = '',0, a.mo)) as mo, 
            sum(if(a.graphite_coke = '',0, a.graphite_coke)) as graphite_coke, 
            sum(if(a.fe_si_mg = '',0, a.fe_si_mg)) as fe_si_mg,  
            sum(if(a.fe_sulphur = '',0, a.fe_sulphur)) as fe_sulphur,  
            sum(if(a.inoculant = '',0, a.inoculant)) as inoculant,  
            sum(if(a.pyrometer_tip = '',0, a.pyrometer_tip)) as pyrometer_tip,
            sum(if(a.foundry_return = '',0, a.foundry_return)) as foundry_return1,
            ( sum(if(a.spillage = '',0, a.spillage)) + sum(if(a.foundry_return = '',0, a.foundry_return)) ) as foundry_return 
            from melting_heat_log_info as a
            where a.`status` = 'Active'
            and a.melting_date between '" . $srch_from_date . "' and  '". $srch_to_date ."'  
            group by a.melting_date
            order by a.melting_date
             
        ";
        
        // sum(if(a.foundry_return = '',0, a.foundry_return)) as foundry_return, 
        
        $query = $this->db->query($sql_melt);
        
       $data['issued_qty'] = array();
       
        foreach ($query->result_array() as $row)
        {   
            foreach($row as $fld => $val){
             if($val != 0){
                if($fld != 'melting_date')
                    $data['issued_qty'][$fld][$row['melting_date']] = $val; 
             }   
            } 
        }
        
        
        $sql = "
                select 
                a.moulding_date as issue_date, 
                sum(a.bentonite) as bentonite,
                sum(a.bentokol) as bentokol  
                from moulding_material_log as a
                where a.`status` = 'Active' 
                and a.moulding_date between '" . $srch_from_date . "' and  '". $srch_to_date ."'  
                group by a.moulding_date
                order by a.moulding_date
        
            ";
        
        
        $query = $this->db->query($sql); 
       
        foreach ($query->result_array() as $row)
        {
            foreach($row as $fld => $val){
              if($val != 0){
                if($fld != 'issue_date')
                    $data['issued_qty'][$fld][$row['issue_date']] = $val; 
             }  
            }   
        }
        
        
          $sql = "
                select 
                a.item_id,
                a.adj_date,
                sum(a.adj_qty) as adj_qty                 
                from adj_pur_itm_stock_info as a 
                where a.adj_date between '" . $srch_from_date . "' and  '". $srch_to_date ."'  
                group by a.adj_date , a.item_id
                order by a.adj_date , a.item_id
        
            ";
        
        
        $query = $this->db->query($sql); 
        
        $data['adj_qty'] = array();
       
        foreach ($query->result_array() as $row)
        {
             $data['adj_qty'][$row['item_id']][$row['adj_date']] = $row['adj_qty']; 
        }
        
       // print_r($data['adj_qty']);
        
         
        }
        
       
        
        $this->load->view('page/purchase/stock_report',$data); 
	} 
    
     public function stock_report_old()
	{
	    if(!$this->session->userdata('cr_logged_in'))  redirect();
        
        /*if($this->session->userdata('m_is_admin') != USER_ADMIN) 
        {
            echo "<h3 style='color:red;'>Permission Denied</h3>"; exit;
        } */
        	    
        $data['js'] = 'reports.inc'; 
        $data['submit_flg'] = false;
        
        if(isset($_POST['srch_from_date'])) {
           $data['srch_from_date'] = $srch_from_date = $this->input->post('srch_from_date'); 
           $data['srch_to_date'] = $srch_to_date = $this->input->post('srch_to_date'); 
           $data['srch_item_id'] = $srch_item_id = $this->input->post('srch_item_id'); 
           $data['submit_flg'] = true; 
       } else {
            $data['srch_from_date'] = $srch_from_date = '';
            $data['srch_to_date'] = $srch_to_date = '';
            $data['srch_item_id'] = $srch_item_id= ''; 
       }
       
       
       
        $sql = "
                select 
                a.pur_item_id,                
                a.item_name,
                a.itm_static             
                from pur_item_info as a  
                where status = 'Active' 
                order by a.item_name asc                 
        "; 
        
        $query = $this->db->query($sql);
        
        $data['item_opt'] = array();
        $data['item_list'] = array();
       
        foreach ($query->result_array() as $row)
        {
            $data['item_opt'][$row['pur_item_id']] = $row['item_name'];     
            $data['item_list'][$row['pur_item_id']] = $row['itm_static'];     
        } 
       
       
        
        
        
        if($data['submit_flg']) {
            
            $data['item_opt1'][$srch_item_id] = $data['item_opt'][$srch_item_id];
            
            $data['op_stock_qty'] = array();
            $data['op_stock_frmdate'] = array();
            $data['op_issued_qty'] = array(); 
            $data['op_adj_qty'] = array();
            
            // Initialize default values for all active items
            foreach ($data['item_opt'] as $item_id => $item_name) {
                if(!empty($srch_item_id) && $srch_item_id != $item_id) continue;
                $data['op_stock_qty'][$item_id] = 0;
                $data['op_stock_frmdate'][$item_id] = $srch_from_date;
                $data['op_issued_qty'][$item_id] = 0;
                $data['op_adj_qty'][$item_id] = 0;
            }
            
            // 1. Fetch opening stock dates and quantities
            $sql_op_stock = "
                SELECT a1.item_id, a1.stock_date, SUM(a1.stock_qty) as stock_qty
                FROM op_pur_itm_stock_info a1
                INNER JOIN (
                    SELECT item_id, MAX(stock_date) as stock_date
                    FROM op_pur_itm_stock_info
                    WHERE stock_date <= '" . $srch_from_date . "' 
                    GROUP BY item_id
                ) b1 ON a1.item_id = b1.item_id AND a1.stock_date = b1.stock_date
                GROUP BY a1.item_id, a1.stock_date
            ";
            $query_op_stock = $this->db->query($sql_op_stock);
            
            foreach ($query_op_stock->result_array() as $row) {
                if(!empty($srch_item_id) && $srch_item_id != $row['item_id']) continue;
                if (isset($data['op_stock_qty'][$row['item_id']])) {
                    $data['op_stock_qty'][$row['item_id']] = $row['stock_qty'];
                    $data['op_stock_frmdate'][$row['item_id']] = $row['stock_date'];
                }
            }
            
            // 2. Add inwards to op_stock_qty between frmdate and srch_from_date - 1 day
            $sql_inwards = "
                SELECT item_id, inward_date, SUM(accepted_qty) as inward_qty
                FROM purchase_inward_info
                WHERE status = 'Active' AND inward_date < '" . $srch_from_date . "'
            ";
            if(!empty($srch_item_id)) {
                $sql_inwards .= " AND item_id = " . $srch_item_id;
            }
            $sql_inwards .= " GROUP BY item_id, inward_date";
            
            $query_inwards = $this->db->query($sql_inwards);
            foreach ($query_inwards->result_array() as $row) {
                $item_id = $row['item_id'];
                if (isset($data['op_stock_frmdate'][$item_id]) && $row['inward_date'] >= $data['op_stock_frmdate'][$item_id]) {
                    $data['op_stock_qty'][$item_id] += $row['inward_qty'];
                }
            }
            
            // 3. Add customer rejection inwards to op_stock_qty (Item 3)
            if (empty($srch_item_id) || $srch_item_id == '3') {
                $sql_rej_c = "
                    SELECT v.rej_date, round(sum(y.qty * n.piece_weight_per_kg), 2) as rej_qty
                    FROM customer_rejection_info v
                    LEFT JOIN customer_rejection_itm_info y ON y.customer_rejection_id = v.customer_rejection_id
                    LEFT JOIN pattern_info n ON n.pattern_id = y.pattern_id
                    WHERE v.status = 'Active' AND y.status = 'Active' AND v.rej_date < '" . $srch_from_date . "'
                    GROUP BY v.rej_date
                ";
                $query_rej_c = $this->db->query($sql_rej_c);
                foreach ($query_rej_c->result_array() as $row) {
                    if (isset($data['op_stock_frmdate']['3']) && $row['rej_date'] >= $data['op_stock_frmdate']['3']) {
                        $data['op_stock_qty']['3'] += $row['rej_qty'];
                    }
                }
                
                $sql_rej_qc = "
                    SELECT a.qc_date as rej_date, round(sum(a.rejection_qty * c.piece_weight_per_kg), 2) as rej_qty
                    FROM qc_inspection_info a
                    LEFT JOIN work_planning_info b ON b.work_planning_id = a.work_planning_id
                    LEFT JOIN pattern_info c ON c.pattern_id = b.pattern_id
                    WHERE a.status = 'Active' AND b.status = 'Planned' AND a.qc_date < '" . $srch_from_date . "'
                    GROUP BY a.qc_date
                ";
                $query_rej_qc = $this->db->query($sql_rej_qc);
                foreach ($query_rej_qc->result_array() as $row) {
                    if (isset($data['op_stock_frmdate']['3']) && $row['rej_date'] >= $data['op_stock_frmdate']['3']) {
                        $data['op_stock_qty']['3'] += $row['rej_qty'];
                    }
                }
            }
            
            // 4. Add foundry return inwards to op_stock_qty (Item 18)
            if (empty($srch_item_id) || $srch_item_id == '18') {
                $sql_fr = "
                    SELECT a.melting_date, 
                           sum( (b.pouring_box * round(c.planned_box_wt / c.planned_box, 3)) ) as liq_metal,
                           sum( round(d.casting_weight * b.pouring_box, 3) ) as p_cast_wt
                    FROM melting_heat_log_info a
                    LEFT JOIN melting_item_info b ON b.melting_heat_log_id = a.melting_heat_log_id
                    LEFT JOIN work_planning_info c ON c.work_planning_id = b.work_planning_id
                    LEFT JOIN pattern_info d ON d.pattern_id = c.pattern_id
                    WHERE a.melting_date < '" . $srch_from_date . "'
                    GROUP BY a.melting_date
                ";
                $query_fr = $this->db->query($sql_fr);
                foreach ($query_fr->result_array() as $row) {
                    if (isset($data['op_stock_frmdate']['18']) && $row['melting_date'] >= $data['op_stock_frmdate']['18']) {
                        $fr_wt = $row['liq_metal'] - $row['p_cast_wt'];
                        $data['op_stock_qty']['18'] += $fr_wt;
                    }
                }
            }
            
            // 5. Calculate op_adj_qty for all items
            $sql_adj = "
                SELECT item_id, adj_date, SUM(adj_qty) as adj_qty
                FROM adj_pur_itm_stock_info
                WHERE adj_date < '" . $srch_from_date . "'
            ";
            if(!empty($srch_item_id)) {
                $sql_adj .= " AND item_id = " . $srch_item_id;
            }
            $sql_adj .= " GROUP BY item_id, adj_date";
            
            $query_adj = $this->db->query($sql_adj);
            foreach ($query_adj->result_array() as $row) {
                $item_id = $row['item_id'];
                if (isset($data['op_stock_frmdate'][$item_id]) && $row['adj_date'] >= $data['op_stock_frmdate'][$item_id]) {
                    $data['op_adj_qty'][$item_id] += $row['adj_qty'];
                }
            }
            
            // 6. Calculate op_issued_qty from melting_heat_log_info
            $sql_melt = "
                SELECT melting_date, boring, ms, CI_scrap, pig_iron, spillage, C, SI, Mn, S, Cu, Cr, ni, mo, graphite_coke, fe_si_mg, fe_sulphur, inoculant, pyrometer_tip, foundry_return
                FROM melting_heat_log_info
                WHERE status = 'Active' AND melting_date < '" . $srch_from_date . "'
            ";
            $query_melt = $this->db->query($sql_melt);
            foreach ($query_melt->result_array() as $row) {
                foreach ($data['item_opt'] as $item_id => $item_name) {
                    if (!empty($srch_item_id) && $srch_item_id != $item_id) continue;
                    
                    if ($item_id != '4' && $item_id != '5' && $item_id != '18') {
                        $itm_static = isset($data['item_list'][$item_id]) ? $data['item_list'][$item_id] : '';
                        if ($itm_static && isset($row[$itm_static]) && isset($data['op_stock_frmdate'][$item_id]) && $row['melting_date'] >= $data['op_stock_frmdate'][$item_id]) {
                            $val = $row[$itm_static] == '' ? 0 : $row[$itm_static];
                            $data['op_issued_qty'][$item_id] += $val;
                        }
                    }
                    
                    if ($item_id == '18' && isset($data['op_stock_frmdate']['18']) && $row['melting_date'] >= $data['op_stock_frmdate']['18']) {
                        $fr = ($row['foundry_return'] == '' ? 0 : $row['foundry_return']) + ($row['spillage'] == '' ? 0 : $row['spillage']);
                        $data['op_issued_qty']['18'] += $fr;
                    }
                }
            }
            
            // 7. Calculate op_issued_qty from moulding_material_log (for items 4, 5)
            if (empty($srch_item_id) || $srch_item_id == '4' || $srch_item_id == '5') {
                $sql_mold = "
                    SELECT moulding_date, bentonite, bentokol
                    FROM moulding_material_log
                    WHERE status = 'Active' AND moulding_date < '" . $srch_from_date . "'
                ";
                $query_mold = $this->db->query($sql_mold);
                foreach ($query_mold->result_array() as $row) {
                    foreach (['4', '5'] as $item_id) {
                        if (!empty($srch_item_id) && $srch_item_id != $item_id) continue;
                        $itm_static = isset($data['item_list'][$item_id]) ? $data['item_list'][$item_id] : '';
                        if ($itm_static && isset($row[$itm_static]) && isset($data['op_stock_frmdate'][$item_id]) && $row['moulding_date'] >= $data['op_stock_frmdate'][$item_id]) {
                            $val = $row[$itm_static] == '' ? 0 : $row[$itm_static];
                            $data['op_issued_qty'][$item_id] += $val;
                        }
                    }
                }
            }
        
        
        //print_r($data['op_issued_qty']);
           
      /*   $sql = "
            select
            z.item_id,
            sum(z.inward_qty) as inward_qty
            from
            (
                (
                select  
                a.item_id,
                sum(a.accepted_qty) as inward_qty 
                from purchase_inward_info as a 
                where a.`status` = 'Active' 
                and a.inward_date between '" . $srch_from_date . "' and  '". $srch_to_date ."'      
                group by a.item_id 
                ) union all (
                select 
                '3' as item_id,
                sum(b.qty) as inward_qty
                from customer_rejection_info as a
                left join customer_rejection_itm_info as b on b.customer_rejection_id = a.customer_rejection_id
                where a.`status` = 'Active' and b.`status` = 'Active'
                and a.rej_date between '" . $srch_from_date . "' and  '". $srch_to_date ."' 
                ) 
            ) as z
            group by z.item_id
            order by z.item_id
        "; */
         
        
       $sql = " 
            select  
            a.item_id,
            a.inward_date,
            sum(a.accepted_qty) as inward_qty 
            from purchase_inward_info as a 
            where a.`status` = 'Active' 
            and a.inward_date between '" . $srch_from_date . "' and  '". $srch_to_date ."'";
            
      if(!empty($srch_item_id)) 
            $sql .= " and a.item_id = " . $srch_item_id ; 
            
      $sql .="            
            group by a.inward_date,  a.item_id 
            order by a.inward_date , a.item_id  
        ";
        
        
        $query = $this->db->query($sql);
        
        $data['inward_qty'] = array();
       
        foreach ($query->result_array() as $row)
        {
            $data['inward_qty'][$row['item_id']][$row['inward_date']] = $row['inward_qty'];     
        }
        
        
        if(!empty($srch_item_id) && $srch_item_id == '3'){ 
            
            $sql = "
                    select
                    '3' as item_id,
                    z.rej_date,
                    sum(z.rej_inward_qty) as rej_inward_qty
                    from
                    (
                        (
                             select 
                             a.rej_date,
                             b.pattern_id,
                             round((sum(b.qty) * c.piece_weight_per_kg),2) as rej_inward_qty
                             from customer_rejection_info as a
                             left join customer_rejection_itm_info as b on b.customer_rejection_id = a.customer_rejection_id
                             left join pattern_info as c on c.pattern_id = b.pattern_id
                             where a.`status` = 'Active' and b.`status` = 'Active'
                             and a.rej_date between '" . $srch_from_date . "' and  '". $srch_to_date ."' 
                             group by a.rej_date , b.pattern_id
                             order by a.rej_date , b.pattern_id
                        ) union all (
                             select  
                             a.qc_date as rej_date,
                             b.pattern_id,
                             round((sum(a.rejection_qty) * c.piece_weight_per_kg),2) as  rej_inward_qty 
                             from qc_inspection_info as a
                             left join work_planning_info as b on b.work_planning_id = a.work_planning_id
                             left join pattern_info as c on c.pattern_id =b.pattern_id
                             where a.`status`='Active' and b.`status` = 'Planned'
                             and a.qc_date between '" . $srch_from_date . "' and  '". $srch_to_date ."' 
                             group by a.qc_date , b.pattern_id
                             order by a.qc_date , b.pattern_id
                        )
                    ) as z
                    group by z.rej_date
                    order by z.rej_date asc
                    
            ";
            
            
            $query = $this->db->query($sql);
            
            $data['rej_inward_qty'] = array();
           
            foreach ($query->result_array() as $row)
            {
                $data['rej_inward_qty'][$row['item_id']][$row['rej_date']] = $row['rej_inward_qty'];     
            }
        } else {
            $data['rej_inward_qty'] = array();
        }
        
        
        // foundry_return
       
        if(!empty($srch_item_id) && $srch_item_id == '18'){  
        
            $sql = "
                select 
                v.melting_date,
                '18' as item_id,
                sum(v.liq_metal ) as liq_metal,
                sum(v.p_cast_wt) as p_cast_wt,
                (sum(v.liq_metal )  - sum(v.p_cast_wt )) as fr_wt
                from (
                    select 
                    a.melting_date, 
                    (round((c.planned_box_wt / c.planned_box),3)) as box_wt,
                    (b.pouring_box * round((c.planned_box_wt /c.planned_box),3)) as liq_metal ,
                    round((d.casting_weight * b.pouring_box),3) as p_cast_wt 
                    from melting_heat_log_info as a
                    left join melting_item_info as b on b.melting_heat_log_id = a.melting_heat_log_id
                    left join work_planning_info as c on c.work_planning_id = b.work_planning_id
                    left join pattern_info as d on d.pattern_id = c.pattern_id
                    where a.melting_date between '" . $srch_from_date . "' and  '". $srch_to_date ."' 
                    order by a.melting_date asc,a.days_heat_no asc 
                ) as v 
                group by v.melting_date
                order by v.melting_date asc
            ";
            
            $query = $this->db->query($sql);
            
            //$data['rej_inward_qty'] = array();
           
            foreach ($query->result_array() as $row)
            {
                $data['rej_inward_qty'][$row['item_id']][$row['melting_date']] = $row['fr_wt'];     
            }
        }
        
        
        
        
        
        $sql_melt = "
            select 
            a.melting_date,
            sum(if(a.boring = '',0, a.boring)) as boring,
            sum(if(a.ms = '',0, a.ms)) as ms, 
            sum(if(a.CI_scrap = '',0, a.CI_scrap)) as CI_scrap,  
            sum(if(a.pig_iron = '',0, a.pig_iron)) as pig_iron,  
            sum(if(a.spillage = '',0, a.spillage)) as spillage,  
            sum(if(a.C = '',0, a.C)) as C,   
            round(sum(if(a.SI = '',0, a.SI)),2) as SI,   
            round(sum(if(a.Mn = '',0, a.Mn)),2) as Mn,  
            sum(if(a.S = '',0, a.S)) as S, 
            sum(if(a.Cu = '',0, a.Cu)) as Cu,  
            sum(if(a.Cr = '',0, a.Cr)) as Cr, 
            sum(if(a.ni = '',0, a.ni)) as ni, 
            sum(if(a.mo = '',0, a.mo)) as mo, 
            sum(if(a.graphite_coke = '',0, a.graphite_coke)) as graphite_coke, 
            sum(if(a.fe_si_mg = '',0, a.fe_si_mg)) as fe_si_mg,  
            sum(if(a.fe_sulphur = '',0, a.fe_sulphur)) as fe_sulphur,  
            sum(if(a.inoculant = '',0, a.inoculant)) as inoculant,  
            sum(if(a.pyrometer_tip = '',0, a.pyrometer_tip)) as pyrometer_tip,
            sum(if(a.foundry_return = '',0, a.foundry_return)) as foundry_return1,
            ( sum(if(a.spillage = '',0, a.spillage)) + sum(if(a.foundry_return = '',0, a.foundry_return)) ) as foundry_return 
            from melting_heat_log_info as a
            where a.`status` = 'Active'
            and a.melting_date between '" . $srch_from_date . "' and  '". $srch_to_date ."'  
            group by a.melting_date
            order by a.melting_date
             
        ";
        
        // sum(if(a.foundry_return = '',0, a.foundry_return)) as foundry_return, 
        
        $query = $this->db->query($sql_melt);
        
       $data['issued_qty'] = array();
       
        foreach ($query->result_array() as $row)
        {   
            foreach($row as $fld => $val){
             if($val != 0){
                if($fld != 'melting_date')
                    $data['issued_qty'][$fld][$row['melting_date']] = $val; 
             }   
            } 
        }
        
        
        $sql = "
                select 
                a.moulding_date as issue_date, 
                sum(a.bentonite) as bentonite,
                sum(a.bentokol) as bentokol  
                from moulding_material_log as a
                where a.`status` = 'Active' 
                and a.moulding_date between '" . $srch_from_date . "' and  '". $srch_to_date ."'  
                group by a.moulding_date
                order by a.moulding_date
        
            ";
        
        
        $query = $this->db->query($sql); 
       
        foreach ($query->result_array() as $row)
        {
            foreach($row as $fld => $val){
              if($val != 0){
                if($fld != 'issue_date')
                    $data['issued_qty'][$fld][$row['issue_date']] = $val; 
             }  
            }   
        }
        
        
          $sql = "
                select 
                a.item_id,
                a.adj_date,
                sum(a.adj_qty) as adj_qty                 
                from adj_pur_itm_stock_info as a 
                where a.adj_date between '" . $srch_from_date . "' and  '". $srch_to_date ."'  
                group by a.adj_date , a.item_id
                order by a.adj_date , a.item_id
        
            ";
        
        
        $query = $this->db->query($sql); 
        
        $data['adj_qty'] = array();
       
        foreach ($query->result_array() as $row)
        {
             $data['adj_qty'][$row['item_id']][$row['adj_date']] = $row['adj_qty']; 
        }
        
       // print_r($data['adj_qty']);
        
         
        }
        
       
        
        $this->load->view('page/purchase/stock_report',$data); 
	} 
    
    public function inward_testing_entry(){
        
         if(!$this->session->userdata('cr_logged_in'))  redirect();
        
        
        $data['js'] = 'inward-testing-entry.inc';  
        
        if($this->input->post('mode') == 'Add')
        {
            
               $ins = array(  
                        'purchase_inward_id' => $this->input->post('purchase_inward_id'),
                        'tc_received' => $this->input->post('tc_received'), 
                        'result' => $this->input->post('result'), 
                        'criteria' => $this->input->post('criteria'), 
                        'remarks' => $this->input->post('remarks'),  
                        'status' => 'Active',  
                        'created_by' => $this->session->userdata('cr_user_id'),                          
                        'created_datetime' => date('Y-m-d H:i:s')  ,
                        'updated_by' => $this->session->userdata('cr_user_id'),                          
                        'updated_datetime' => date('Y-m-d H:i:s')                               
                );
            
                $this->db->insert('purchase_inward_testing_info', $ins); 
           
            redirect('inward-testing-entry');  
        }
        
        if($this->input->post('mode') == 'Edit')
        {
            $upd = array(
                        'purchase_inward_id' => $this->input->post('purchase_inward_id'),
                        'tc_received' => $this->input->post('tc_received'), 
                        'result' => $this->input->post('result'), 
                        'criteria' => $this->input->post('criteria'), 
                        'remarks' => $this->input->post('remarks'),  
                        'status' => 'Active',
                        'updated_by' => $this->session->userdata('cr_user_id'),                          
                        'updated_datetime' => date('Y-m-d H:i:s')                 
            );
            
            $this->db->where('purchase_inward_testing_id', $this->input->post('purchase_inward_testing_id'));
            $this->db->update('purchase_inward_testing_info', $upd); 
                            
            redirect('inward-testing-entry');  
        } 
        
        
        
        
       if(isset($_POST['srch_date_from'])) {
           $data['srch_date_from'] = $srch_date_from = $this->input->post('srch_date_from'); 
           $data['srch_date_to'] = $srch_date_to = $this->input->post('srch_date_to'); 
           $this->session->set_userdata('srch_date_from', $this->input->post('srch_date_from'));  
           $this->session->set_userdata('srch_date_to', $this->input->post('srch_date_to'));  
       } elseif($this->session->userdata('srch_date_from')) {
           $data['srch_date_from'] = $srch_date_from = $this->session->userdata('srch_date_from') ; 
           $data['srch_date_to'] = $srch_date_to = $this->session->userdata('srch_date_to') ; 
       } else {
           $data['srch_date_from'] = $srch_date_from = date('Y-m-d');
           $data['srch_date_to'] = $srch_date_to = date('Y-m-d');
       }
       
       
        
        
        
        
       
        $sql = "
            select 
                a.*,
                a.purchase_inward_id as pid,
                b.item_name ,
                c.*
                from purchase_inward_info as a 
                left join pur_item_info as b on b.pur_item_id = a.item_id
                left join purchase_inward_testing_info as c on c.purchase_inward_id = a.purchase_inward_id and c.status != 'Delete'  
                where a.status != 'Delete'  
                and a.inward_date between '". $srch_date_from."' and '". $srch_date_to."' 
                order by  a.inward_date asc, a.purchase_inward_id  asc  
        
        ";
        
         
        
        $query = $this->db->query($sql);
        
        $data['record_list'] = array(); 
       
        foreach ($query->result_array() as $row)
        {
            $data['record_list'][] = $row;  
        }
         
         $this->load->view('page/purchase/inward_testing_entry',$data); 
    }

    private function guard_po_access()
    {
        if (!$this->session->userdata('cr_logged_in')) redirect('login');
        $role = (int) $this->session->userdata('cr_is_admin');
        if ($role !== 1 && $role !== 5) redirect('dash');
    }

    private function generate_po_no($po_date = null)
    {
        $ts = !empty($po_date) ? strtotime($po_date) : time();
        $yr = (int) date('Y', $ts);
        $mo = (int) date('n', $ts);
        $fy = ($mo >= 4)
            ? (substr((string) $yr, 2) . '-' . substr((string) ($yr + 1), 2))
            : (substr((string) ($yr - 1), 2) . '-' . substr((string) $yr, 2));
        $prefix = 'PO/' . $fy . '/';
        $row = $this->db->query(
            "SELECT po_no FROM vendor_po_info WHERE po_no LIKE ? ORDER BY vendor_po_id DESC LIMIT 1",
            array($prefix . '%')
        )->row_array();
        $next = 1;
        if (!empty($row['po_no'])) {
            $parts = explode('/', $row['po_no']);
            $lastNum = (int) end($parts);
            $next = $lastNum + 1;
        }
        return $prefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }

    private function load_vendor_po_form_data()
    {
        $companies = $this->db->query("SELECT * FROM company_info WHERE status = 'Active' ORDER BY is_default DESC, company_name ASC")->result_array();
        $vendors   = $this->db->query("SELECT * FROM vendor_info WHERE status = 'Active' ORDER BY vendor_name ASC")->result_array();
        $items     = $this->db->query("SELECT pur_item_id, item_name FROM pur_item_info WHERE status = 'Active' ORDER BY item_name ASC")->result_array();
        $uoms      = $this->db->query("SELECT uom_id, uom_name FROM uom_info WHERE status = 'Active' ORDER BY uom_name ASC")->result_array();

        return array(
            'companies' => $companies,
            'vendors'   => $vendors,
            'items'     => $items,
            'uoms'      => $uoms,
            'js'        => 'vendor-po.inc',
        );
    }

    private function save_vendor_po($edit_id = 0)
    {
        $po_date    = $this->input->post('po_date') ?: date('Y-m-d');
        $company_id = (int) $this->input->post('company_id');
        $vendor_id  = (int) $this->input->post('vendor_id');
        $tax_type   = $this->input->post('tax_type') ?: 'CGST_SGST';
        if (!in_array($tax_type, array('CGST_SGST', 'IGST', 'NONE'), true)) {
            $tax_type = 'CGST_SGST';
        }

        $pur_item_ids  = (array) $this->input->post('pur_item_id');
        $item_descs    = (array) $this->input->post('item_desc');
        $hsn_codes     = (array) $this->input->post('hsn_code');
        $uom_ids       = (array) $this->input->post('uom_id');
        $qtys          = (array) $this->input->post('qty');
        $rates         = (array) $this->input->post('rate');
        $disc_pcts     = (array) $this->input->post('discount_pct');
        $gst_pcts      = (array) $this->input->post('gst_pct');

        $lines = array();
        $subtotal = 0.0;
        $discount_tot = 0.0;
        $tax_tot = 0.0;

        $rowCount = max(count($pur_item_ids), count($item_descs), count($qtys));
        for ($i = 0; $i < $rowCount; $i++) {
            $pid  = (int) ($pur_item_ids[$i] ?? 0);
            $desc = trim((string) ($item_descs[$i] ?? ''));
            $qty  = (float) ($qtys[$i] ?? 0);
            if ($desc === '' || $qty <= 0) continue;

            $rate     = max(0, (float) ($rates[$i] ?? 0));
            $discPct  = max(0, min(100, (float) ($disc_pcts[$i] ?? 0)));
            $gstPct   = ($tax_type === 'NONE') ? 0.0 : max(0, (float) ($gst_pcts[$i] ?? 0));
            $gross    = round($qty * $rate, 2);
            $discAmt  = round($gross * ($discPct / 100), 2);
            $taxable  = round($gross - $discAmt, 2);
            $taxAmt   = round($taxable * ($gstPct / 100), 2);
            $lineTot  = round($taxable + $taxAmt, 2);

            $subtotal     += $gross;
            $discount_tot += $discAmt;
            $tax_tot      += $taxAmt;

            $lines[] = array(
                'pur_item_id'  => ($pid > 0) ? $pid : NULL,
                'item_desc'    => $desc,
                'hsn_code'     => trim((string) ($hsn_codes[$i] ?? '')),
                'uom_id'       => !empty($uom_ids[$i]) ? (int) $uom_ids[$i] : NULL,
                'qty'          => $qty,
                'rate'         => $rate,
                'discount_pct' => $discPct,
                'taxable_amt'  => $taxable,
                'gst_pct'      => $gstPct,
                'tax_amt'      => $taxAmt,
                'line_total'   => $lineTot,
                'status'       => 'Active',
            );
        }

        if ($company_id <= 0 || $vendor_id <= 0 || empty($lines)) {
            $this->session->set_flashdata('vpo_error', 'Please select Company, Vendor, and add at least one line with Description and Qty > 0.');
            return false;
        }

        $cgst = ($tax_type === 'CGST_SGST') ? round($tax_tot / 2, 2) : 0.00;
        $sgst = ($tax_type === 'CGST_SGST') ? round($tax_tot - $cgst, 2) : 0.00;
        $igst = ($tax_type === 'IGST') ? round($tax_tot, 2) : 0.00;
        $freight = max(0, (float) ($this->input->post('freight_amt') ?? 0));
        $rawTotal = ($subtotal - $discount_tot) + $cgst + $sgst + $igst + $freight;
        $grand = round($rawTotal);
        $roundOff = round($grand - $rawTotal, 2);

        $po_no = trim((string) $this->input->post('po_no'));
        if ($po_no === '') {
            $po_no = $this->generate_po_no($po_date);
        }

        $header = array(
            'po_no'            => $po_no,
            'po_date'          => $po_date,
            'company_id'       => $company_id,
            'vendor_id'        => $vendor_id,
            'quote_ref_no'     => trim((string) $this->input->post('quote_ref_no')),
            'quote_date'       => !empty($this->input->post('quote_date')) ? $this->input->post('quote_date') : NULL,
            'delivery_date'    => !empty($this->input->post('delivery_date')) ? $this->input->post('delivery_date') : NULL,
            'delivery_address' => trim((string) $this->input->post('delivery_address')),
            'payment_terms'    => trim((string) $this->input->post('payment_terms')),
            'transport_mode'   => trim((string) $this->input->post('transport_mode')),
            'tax_type'         => $tax_type,
            'subtotal'         => round($subtotal, 2),
            'discount_amt'     => round($discount_tot, 2),
            'cgst_amt'         => $cgst,
            'sgst_amt'         => $sgst,
            'igst_amt'         => $igst,
            'freight_amt'      => $freight,
            'round_off'        => $roundOff,
            'grand_total'      => $grand,
            'terms_conditions' => trim((string) $this->input->post('terms_conditions')),
            'remarks'          => trim((string) $this->input->post('remarks')),
            'status'           => $this->input->post('status') ?: 'Open',
        );

        $this->db->trans_start();
        if ($edit_id > 0) {
            $header['updated_by'] = (int) $this->session->userdata('cr_user_id');
            $header['updated_datetime'] = date('Y-m-d H:i:s');
            $this->db->where('vendor_po_id', $edit_id);
            $this->db->update('vendor_po_info', $header);

            $this->db->where('vendor_po_id', $edit_id);
            $this->db->update('vendor_po_item_info', array('status' => 'Delete'));
            $po_id = $edit_id;
        } else {
            $header['created_by'] = (int) $this->session->userdata('cr_user_id');
            $header['created_datetime'] = date('Y-m-d H:i:s');
            $this->db->insert('vendor_po_info', $header);
            $po_id = (int) $this->db->insert_id();
        }

        foreach ($lines as $ln) {
            $ln['vendor_po_id'] = $po_id;
            $this->db->insert('vendor_po_item_info', $ln);
        }
        $this->db->trans_complete();

        if ($this->db->trans_status() === FALSE) {
            $this->session->set_flashdata('vpo_error', 'Database error while saving PO. Please check PO No is unique.');
            return false;
        }
        return $po_id;
    }

    public function vendor_po_entry()
    {
        $this->guard_po_access();
        if ($this->input->post('btn_save')) {
            $saved_id = $this->save_vendor_po(0);
            if ($saved_id) {
                $this->session->set_flashdata('vpo_success', 'Vendor PO created successfully.');
                redirect('vendor-po-list');
            }
        }

        $data = $this->load_vendor_po_form_data();
        $data['mode'] = 'Add';
        $data['po'] = array(
            'vendor_po_id'     => 0,
            'po_no'            => $this->generate_po_no(date('Y-m-d')),
            'po_date'          => date('Y-m-d'),
            'company_id'       => !empty($data['companies']) ? (int) $data['companies'][0]['company_id'] : 0,
            'vendor_id'        => 0,
            'quote_ref_no'     => '',
            'quote_date'       => '',
            'delivery_date'    => '',
            'delivery_address' => '',
            'payment_terms'    => '',
            'transport_mode'   => '',
            'tax_type'         => 'CGST_SGST',
            'freight_amt'      => 0,
            'terms_conditions' => "1. Goods must conform to agreed quality specifications.\n2. Mention PO Number on all invoices and delivery challans.\n3. Rejected material will be returned at supplier's cost.",
            'remarks'          => '',
            'status'           => 'Open',
        );
        $data['po_items'] = array();
        $data['flash_error'] = $this->session->flashdata('vpo_error');

        $this->load->view('page/purchase/vendor-po-form', $data);
    }

    public function vendor_po_edit($po_id = 0)
    {
        $this->guard_po_access();
        $po_id = (int) $po_id;
        $po = $this->db->query("SELECT * FROM vendor_po_info WHERE vendor_po_id = ? AND status != 'Delete'", array($po_id))->row_array();
        if (empty($po)) {
            $this->session->set_flashdata('vpo_error', 'Vendor PO not found.');
            redirect('vendor-po-list');
        }

        if ($this->input->post('btn_save')) {
            $saved_id = $this->save_vendor_po($po_id);
            if ($saved_id) {
                $this->session->set_flashdata('vpo_success', 'Vendor PO updated successfully.');
                redirect('vendor-po-list');
            }
        }

        $data = $this->load_vendor_po_form_data();
        $data['mode'] = 'Edit';
        $data['po'] = $po;
        $data['po_items'] = $this->db->query(
            "SELECT * FROM vendor_po_item_info WHERE vendor_po_id = ? AND status = 'Active' ORDER BY vendor_po_item_id ASC",
            array($po_id)
        )->result_array();
        $data['flash_error'] = $this->session->flashdata('vpo_error');

        $this->load->view('page/purchase/vendor-po-form', $data);
    }

    public function vendor_po_list()
    {
        $this->guard_po_access();
        $data['flash_success'] = $this->session->flashdata('vpo_success');
        $data['flash_error']   = $this->session->flashdata('vpo_error');

        $from   = trim((string) $this->input->get_post('srch_from_date'));
        $to     = trim((string) $this->input->get_post('srch_to_date'));
        $vendor = (int) $this->input->get_post('srch_vendor_id');
        $po_no  = trim((string) $this->input->get_post('srch_po_no'));
        $status = trim((string) $this->input->get_post('srch_status'));

        $data['srch_from_date'] = $from;
        $data['srch_to_date']   = $to;
        $data['srch_vendor_id'] = $vendor;
        $data['srch_po_no']     = $po_no;
        $data['srch_status']    = $status;

        $where = "a.status != 'Delete'";
        $params = array();
        if ($from !== '' && $to !== '') {
            $where .= " AND a.po_date BETWEEN ? AND ?";
            $params[] = $from;
            $params[] = $to;
        }
        if ($vendor > 0) {
            $where .= " AND a.vendor_id = ?";
            $params[] = $vendor;
        }
        if ($po_no !== '') {
            $where .= " AND a.po_no LIKE ?";
            $params[] = '%' . $po_no . '%';
        }
        if ($status !== '') {
            $where .= " AND a.status = ?";
            $params[] = $status;
        }

        $cntRow = $this->db->query("SELECT COUNT(*) AS cnt FROM vendor_po_info AS a WHERE {$where}", $params)->row_array();
        $cnt = (int) ($cntRow['cnt'] ?? 0);
        $data['total_records'] = $cnt;

        $offset = (int) $this->uri->segment(2, 0);
        $data['sno'] = $offset;
        $perPage = 20;

        $this->load->library('pagination');
        $config = array(
            'base_url'       => site_url('vendor-po-list'),
            'total_rows'     => $cnt,
            'per_page'       => $perPage,
            'uri_segment'    => 2,
            'attributes'     => array('class' => 'page-link'),
            'full_tag_open'  => '<ul class="pagination pagination-sm no-margin pull-right">',
            'full_tag_close' => '</ul>',
            'num_tag_open'   => '<li class="page-item">',
            'num_tag_close'  => '</li>',
            'cur_tag_open'   => '<li class="page-item active"><a href="#" class="page-link">',
            'cur_tag_close'  => '</a></li>',
            'prev_tag_open'  => '<li class="page-item">',
            'prev_tag_close' => '</li>',
            'next_tag_open'  => '<li class="page-item">',
            'next_tag_close' => '</li>',
            'prev_link'      => 'Prev',
            'next_link'      => 'Next',
        );
        $this->pagination->initialize($config);

        $listParams = array_merge($params, array($offset, $perPage));
        $data['record_list'] = $this->db->query("
            SELECT
                a.*,
                v.vendor_name,
                c.company_name,
                (SELECT COUNT(*) FROM vendor_po_item_info pi WHERE pi.vendor_po_id = a.vendor_po_id AND pi.status = 'Active') AS item_count
            FROM vendor_po_info AS a
            LEFT JOIN vendor_info AS v ON v.vendor_id = a.vendor_id
            LEFT JOIN company_info AS c ON c.company_id = a.company_id
            WHERE {$where}
            ORDER BY a.po_date DESC, a.vendor_po_id DESC
            LIMIT ?, ?
        ", $listParams)->result_array();
        $data['pagination'] = $this->pagination->create_links();
        $data['vendors'] = $this->db->query("SELECT vendor_id, vendor_name FROM vendor_info WHERE status = 'Active' ORDER BY vendor_name ASC")->result_array();

        $this->load->view('page/purchase/vendor-po-list', $data);
    }

    public function vendor_po_delete()
    {
        $this->guard_po_access();
        $po_id = (int) $this->input->post('vendor_po_id');
        if ($po_id > 0) {
            $this->db->where('vendor_po_id', $po_id);
            $this->db->update('vendor_po_info', array(
                'status'           => 'Delete',
                'updated_by'       => (int) $this->session->userdata('cr_user_id'),
                'updated_datetime' => date('Y-m-d H:i:s'),
            ));
            $this->db->where('vendor_po_id', $po_id);
            $this->db->update('vendor_po_item_info', array('status' => 'Delete'));
            $this->session->set_flashdata('vpo_success', 'Vendor PO deleted successfully.');
        }
        redirect('vendor-po-list');
    }

    public function print_vendor_po($po_id = 0)
    {
        $this->guard_po_access();
        $po_id = (int) $po_id;
        $po = $this->db->query("SELECT * FROM vendor_po_info WHERE vendor_po_id = ? AND status != 'Delete'", array($po_id))->row_array();
        if (empty($po)) {
            show_404();
        }
        $data['po'] = $po;
        $data['company'] = $this->db->query("SELECT * FROM company_info WHERE company_id = ?", array((int) $po['company_id']))->row_array();
        $data['vendor']  = $this->db->query("SELECT * FROM vendor_info WHERE vendor_id = ?", array((int) $po['vendor_id']))->row_array();
        $data['items']   = $this->db->query("
            SELECT pi.*, itm.item_name, u.uom_name
            FROM vendor_po_item_info AS pi
            LEFT JOIN pur_item_info AS itm ON itm.pur_item_id = pi.pur_item_id
            LEFT JOIN uom_info AS u ON u.uom_id = pi.uom_id
            WHERE pi.vendor_po_id = ? AND pi.status = 'Active'
            ORDER BY pi.vendor_po_item_id ASC
        ", array($po_id))->result_array();
        $data['amount_words'] = $this->amount_in_words_inr((float) $po['grand_total']);

        $this->load->view('page/purchase/print-vendor-po', $data);
    }

    private function amount_in_words_inr($number)
    {
        $no = floor($number);
        $decimal = round(($number - $no) * 100);
        $words = array(
            0 => '', 1 => 'One', 2 => 'Two', 3 => 'Three', 4 => 'Four', 5 => 'Five',
            6 => 'Six', 7 => 'Seven', 8 => 'Eight', 9 => 'Nine', 10 => 'Ten',
            11 => 'Eleven', 12 => 'Twelve', 13 => 'Thirteen', 14 => 'Fourteen',
            15 => 'Fifteen', 16 => 'Sixteen', 17 => 'Seventeen', 18 => 'Eighteen',
            19 => 'Nineteen', 20 => 'Twenty', 30 => 'Thirty', 40 => 'Forty',
            50 => 'Fifty', 60 => 'Sixty', 70 => 'Seventy', 80 => 'Eighty', 90 => 'Ninety',
        );
        $digits = array('', 'Hundred', 'Thousand', 'Lakh', 'Crore');
        $str = array();
        $i = 0;
        $digits_len = strlen((string) $no);
        while ($i < $digits_len) {
            $divider = ($i === 2) ? 10 : 100;
            $chunk = $no % $divider;
            $no = (int) floor($no / $divider);
            $i += ($divider === 10) ? 1 : 2;
            if ($chunk) {
                $plural = (($counter = count($str)) && $chunk > 9) ? 's' : '';
                $hundred = ($counter === 1 && !empty($str[0])) ? ' and ' : '';
                $str[] = ($chunk < 21)
                    ? $words[$chunk] . ' ' . $digits[$counter] . $plural . ' ' . $hundred
                    : $words[(int) (floor($chunk / 10) * 10)] . ' ' . $words[$chunk % 10] . ' ' . $digits[$counter] . $plural . ' ' . $hundred;
            } else {
                $str[] = null;
            }
        }
        $rupees = trim(preg_replace('/\s+/', ' ', implode('', array_reverse($str))));
        $paise = '';
        if ($decimal > 0) {
            $pWords = ($decimal < 21)
                ? $words[$decimal]
                : $words[(int) (floor($decimal / 10) * 10)] . ' ' . $words[$decimal % 10];
            $paise = ' and ' . trim($pWords) . ' Paise';
        }
        return ($rupees !== '' ? $rupees : 'Zero') . ' Rupees' . $paise . ' Only';
    }
    
    
    
}    