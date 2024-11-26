
<?php
    class Pcmi{
 
        private $json_file;

        private $stored_data;
    
        // private $number_of_records;
    
        // private $ids = [];
    
        // private $insurance_codes = [];
    
        public function __construct($file_path)
        { 
            $this->json_file = $file_path;
            $this->stored_data = json_decode(file_get_contents($this->json_file), true);
            $this->number_of_records = count($this->stored_data);
    
            // if ($this->number_of_records != 0) {
            //     foreach ($this->stored_data as $client) {
            //         array_push($this->ids, $client['id']);
            //         array_push($this->insurance_codes, $client['client_id']);
            //     }
            // }
        }
    
        // private function setClientId($client)
        // {
        //     if ($this->number_of_records == 0) {
        //         $client['id'] = 1;
        //     } else {
        //         $client['id'] = max($this->ids) + 1;
        //     }
        //     return $client;
        // }
    
        private function storeData()
        {
            file_put_contents($this->json_file, json_encode($this->stored_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        }
    
        // public function insertNewClient($new_client)
        // {
        //     $client_with_id_field = $this->setClientId($new_client);
        //     array_push($this->stored_data, $client_with_id_field);
        //     if ($this->number_of_records == 0) {
        //         $this->storeData();
        //     } else {
        //         if (!in_array($new_client['client_id'], $this->insurance_codes)) {
        //             $this->storeData();
        //         }
        //     }
        // }

        // public function updateinfo($client_id, $item, $info, $serve, $time, $date, $check, $verify, $period, $voucher, $days)
        // {
        //     $today = date('Y-m-d');
    
        //     foreach ($this->stored_data as $key => $stored_client) {
        //         if ($stored_client['client_id'] == $client_id) {
    
        //             // if ($this->stored_data[$key][$item]['informations'] == null) {
        //             //     $this->stored_data[$key][$item]['informations'] = $info;
        //             // } else
        //             if ($today == $stored_client['last_served']) {
        //                 foreach ($this->stored_data[$key][$item]['informations'] as $day => $dayz) {
    
        //                     $this->stored_data[$key][$item]['informations'][$day]['time'] = $time;
        //                     $this->stored_data[$key][$item]['informations'][$day]['day'] = $date;
        //                     $this->stored_data[$key][$item]['informations'][$day]['checked'] = $check;
        //                     $this->stored_data[$key][$item]['informations'][$day]['verified'] = $verify;
        //                     $this->stored_data[$key][$item]['informations'][$day]['period'] = $period;
        //                     $this->stored_data[$key][$item]['informations'][$day]['served'] = $serve;
        //                     if($voucher!=0){
        //                         $this->stored_data[$key][$item]['informations'][$day]['voucher_no'] = $voucher;
        //                     }
                            
        //                 }
        //             } else {
        //                 array_push($this->stored_data[$key][$item]['informations'], $info[0]);
        //                 array_push($this->stored_data[$key]['last_served'],$today);
    
        //             }
        //         }
        //         $this->storeData();
        //     }
        // }

        public function updatepcmi_temp($client_id, $item,$date, $item_value)
        {
            foreach ($this->stored_data as $key => $stored_client) {
                if ($stored_client['client_id'] == $client_id) {                    
                    if ($this->stored_data[$key][$item] == null) {
                        $this->stored_data[$key][$item] = $item_value;
                        $this->stored_data[$key]['date'] = $date;
                    } else {                                                                                   
                            $this->stored_data[$key][$item]+= $item_value;                                                    
                    }               
                }
                $this->storeData();
            }
        }


        // public function deletepcmi($client_id, $item, $name, $item_value)
        // {
        //     foreach ($this->stored_data as $key => $stored_client) {
        //         if ($stored_client['client_id'] == $client_id) {
        //             if ($this->stored_data[$key][$item]['pcmi_white'][$name][0]['pcmid'] == $name) {                                                                        
        //                 array_pop($this->stored_data[$key][$item]['pcmi_white']);                                                
        //             } else {
        //                 echo 'No, I don\'t Know ';
        //             }
        //         }
        //         $this->storeData();
        //     }
        // }
    
    }