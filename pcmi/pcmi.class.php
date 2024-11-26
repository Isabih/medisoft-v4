
<?php
    class Pcmi{
 
        private $json_file;

        private $stored_data;
    
        private $number_of_records;
    
        private $ids = [];
    
        private $insurance_codes = [];
    
        public function __construct($file_path)
        { 
            $this->json_file = $file_path;
            $this->stored_data = json_decode(file_get_contents($this->json_file), true);
            $this->number_of_records = count($this->stored_data);
    
            if ($this->number_of_records != 0) {
                foreach ($this->stored_data as $client) {
                    array_push($this->ids, $client['id']);
                    array_push($this->insurance_codes, $client['client_id']);
                }
            }
        }
    
        private function setClientId($client)
        {
            if ($this->number_of_records == 0) {
                $client['id'] = 1;
            } else {
                $client['id'] = max($this->ids) + 1;
            }
            return $client;
        }
    
        private function storeData()
        {
            file_put_contents($this->json_file, json_encode($this->stored_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        }
    
        public function insertNewClient($new_client)
        {
            $client_with_id_field = $this->setClientId($new_client);
            array_push($this->stored_data, $client_with_id_field);
            if ($this->number_of_records == 0) {
                $this->storeData();
            } else {
                if (!in_array($new_client['client_id'], $this->insurance_codes)) {
                    $this->storeData();
                }
            }
        }

        public function updateinfo($client_id, $item, $info, $serve, $time, $date, $check, $verify, $period, $voucher, $days,$age)
        {
           echo $today = date('Y-m-d').'reba aha';
    
            foreach ($this->stored_data as $key => $stored_client) { 
                if ($stored_client['client_id'] == $client_id) {

                    if ($today == $stored_client['last_served']) {
                        foreach ($this->stored_data[$key][$item]['informations'] as $day => $dayz) {
    
                            $this->stored_data[$key][$item]['informations'][$day]['time'] = $time;
                            $this->stored_data[$key][$item]['informations'][$day]['day'] = $date;
                            $this->stored_data[$key][$item]['informations'][$day]['checked'] = $check;
                            $this->stored_data[$key][$item]['informations'][$day]['verified'] = $verify;
                            $this->stored_data[$key][$item]['informations'][$day]['period'] = $period;
                            $this->stored_data[$key][$item]['informations'][$day]['served'] = $serve;
                            $this->stored_data[$key][$item]['informations'][$day]['From'] = "PCMI";
                            if($voucher!=0){
                                $this->stored_data[$key][$item]['informations'][$day]['voucher_no'] = $voucher;
                            }
                        }
                    } else {
                        array_push($this->stored_data[$key][$item]['informations'], $info[0]);
                        $this->stored_data[$key]['last_served'] = $days;
    
                    }
                }
                $this->storeData();
            }
        }

        public function updatepcmi($client_id, $item, $item_value,$data1,$name,$date)
        {
            foreach ($this->stored_data as $key => $stored_client) {
                if ($stored_client['client_id'] == $client_id) {
                    if ($this->stored_data[$key][$item]['pcmi_white'] == null) {
                        $this->stored_data[$key][$item]['pcmi_white'] = $item_value;
                    } else {
                        foreach($this->stored_data[$key][$item]['pcmi_white'][$name] as $white =>$whites):endforeach;
                       
                        if($this->stored_data[$key][$item]['pcmi_white'][$name][$white]['pcmid'] == $data1 &&
                            $this->stored_data[$key][$item]['pcmi_white'][$name][$white]['date'] == $date &&
                            $this->stored_data[$key][$item]['pcmi_white'][$name][$white]['status'] == 'deleted'
                        ){
                            $this->stored_data[$key][$item]['pcmi_white'][$name][$white]['status'] = 'undeleted';                                           
                        }elseif($this->stored_data[$key][$item]['pcmi_white'][$name][$white]['pcmid'] == $data1){
                            array_push($this->stored_data[$key][$item]['pcmi_white'][$name],$item_value[$name][0]);
                        }else{
                            $this->stored_data[$key][$item]['pcmi_white'] += $item_value;
                        }
                    
                    }
                }
                $this->storeData();
            }
        }
        public function update_pcmi_red($client_id, $item, $item_value,$data1,$name,$date)
        {
            foreach ($this->stored_data as $key => $stored_client) {
                if ($stored_client['client_id'] == $client_id) {
                    if ($this->stored_data[$key][$item]['pcmi_red'] == null) {
                        $this->stored_data[$key][$item]['pcmi_red'] = $item_value;
                    } else {
                        foreach($this->stored_data[$key][$item]['pcmi_red'][$name] as $white =>$whites):endforeach;
                       
                        if($this->stored_data[$key][$item]['pcmi_red'][$name][$white]['pcmid'] == $data1 &&
                            $this->stored_data[$key][$item]['pcmi_red'][$name][$white]['date'] == $date &&
                            $this->stored_data[$key][$item]['pcmi_red'][$name][$white]['status'] == 'deleted'
                        ){
                            $this->stored_data[$key][$item]['pcmi_red'][$name][$white]['status'] = 'undeleted';                                           
                        }elseif($this->stored_data[$key][$item]['pcmi_red'][$name][$white]['pcmid'] == $data1){
                            array_push($this->stored_data[$key][$item]['pcmi_red'][$name],$item_value[$name][0]);
                        }else{
                            $this->stored_data[$key][$item]['pcmi_red'] += $item_value;
                        }
                    
                    }
                }
                $this->storeData();
            }
        }

        public function update_pcmi_yellow($client_id, $item, $item_value,$data1,$name,$date)
        {
            foreach ($this->stored_data as $key => $stored_client) {
                if ($stored_client['client_id'] == $client_id) {
                    if ($this->stored_data[$key][$item]['pcmi_yellow'] == null) {
                        $this->stored_data[$key][$item]['pcmi_yellow'] = $item_value;
                    } else {
                        foreach($this->stored_data[$key][$item]['pcmi_yellow'][$name] as $yellow =>$yellows):endforeach;
                       
                        if($this->stored_data[$key][$item]['pcmi_yellow'][$name][$yellow]['pcmid'] == $data1 &&
                            $this->stored_data[$key][$item]['pcmi_yellow'][$name][$yellow]['date'] == $date &&
                            $this->stored_data[$key][$item]['pcmi_yellow'][$name][$yellow]['status'] == 'deleted'
                        ){
                            $this->stored_data[$key][$item]['pcmi_yellow'][$name][$yellow]['status'] = 'undeleted';                                           
                        }elseif($this->stored_data[$key][$item]['pcmi_yellow'][$name][$yellow]['pcmid'] == $data1){
                            array_push($this->stored_data[$key][$item]['pcmi_yellow'][$name],$item_value[$name][0]);
                        }else{
                            $this->stored_data[$key][$item]['pcmi_yellow'] += $item_value;
                        }
                    
                    }
                }
                $this->storeData();
            }
        }

        public function deletepcmi($client_id, $item, $item_value,$name,$jname)
        {
            foreach ($this->stored_data as $key => $stored_client) {
                if ($stored_client['client_id'] == $client_id) {
                    foreach($this->stored_data[$key][$item]['pcmi_white'][$name] as $white =>$whites):endforeach;

                    if($this->stored_data[$key][$item]['pcmi_white'][$name][$white]['pcmid'] == $jname){

                        if ($this->stored_data[$key][$item]['pcmi_white'][$name][$white]['pcmid'] == $jname)
                        {                                                                        
                            // array_pop($this->stored_data[$key][$item]['pcmi_white'][$name]);     
                            $this->stored_data[$key][$item]['pcmi_white'][$name][$white]['status'] = 'deleted';                                           
                        } else {
                            echo 'No, I don\'t Know ';
                        }
                    }
                }
                $this->storeData();
            }
        }

        public function delete_pcmi_red($client_id, $item,$name,$jname)
        {
            foreach ($this->stored_data as $key => $stored_client) {
                if ($stored_client['client_id'] == $client_id) {
                    foreach($this->stored_data[$key][$item]['pcmi_red'][$name] as $red =>$reds):endforeach;

                    if($this->stored_data[$key][$item]['pcmi_red'][$name][$red]['pcmid'] == $jname){

                        if ($this->stored_data[$key][$item]['pcmi_red'][$name][$red]['pcmid'] == $jname)
                        {                                                                        
                            // array_pop($this->stored_data[$key][$item]['pcmi_red'][$name]);     
                            $this->stored_data[$key][$item]['pcmi_red'][$name][$red]['status'] = 'deleted';                                           
                        } else {
                            echo 'No, I don\'t Know ';
                        }
                    }
                }
                $this->storeData();
            }
        }

        public function delete_pcmi_yellow($client_id, $item,$name,$jname)
        {
            foreach ($this->stored_data as $key => $stored_client) {
                if ($stored_client['client_id'] == $client_id) {
                    foreach($this->stored_data[$key][$item]['pcmi_yellow'][$name] as $yellow =>$yellows):endforeach;

                    if($this->stored_data[$key][$item]['pcmi_yellow'][$name][$yellow]['pcmid'] == $jname){

                        if ($this->stored_data[$key][$item]['pcmi_yellow'][$name][$yellow]['pcmid'] == $jname)
                        {                                                                        
                            // array_pop($this->stored_data[$key][$item]['pcmi_yellow'][$name]);     
                            $this->stored_data[$key][$item]['pcmi_yellow'][$name][$yellow]['status'] = 'deleted';                                           
                        } else {
                            echo 'No, I don\'t Know ';
                        }
                    }
                }
                $this->storeData();
            }
        }
    
    }