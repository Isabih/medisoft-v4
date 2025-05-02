
<?php
    class Pcmi{
 
        private $json_file;

        private $stored_data;

        private $number_of_records;

        private $ids=[];

        private $code = [];

    
        public function __construct($file_path)
        {
            $this->json_file=$file_path;
            $this->stored_data = json_decode(file_get_contents($this->json_file),true);
            $this->number_of_records = count($this->stored_data);

            if ($this->number_of_records !=0) {
                foreach($this->stored_data as $client){
                    array_push($this->ids,$client['id']);
                    array_push($this->code,$client['client_id']);
                }
                
            }
        }

        private function setClientId($client){
            if ($this->number_of_records == 0) {
                $client['id'] = 1;              
            }else{
                $client['id'] = max($this->ids)+1;
            }
            return $client;
        }

        public function insertNewOPD($new_client){
            $client_with_id_field = $this-> setClientId($new_client); 
            array_push($this->stored_data,$client_with_id_field);
            if ($this->number_of_records == 0) {
                $this->storeData();
            }else {
                if (!in_array($new_client['client_id'],$this->code)) {
                    $this->storeData();
                } 
            }
        }
    
        private function storeData()
        {
            file_put_contents($this->json_file, json_encode($this->stored_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        }

        public function updatepcmi_temp($client_id, $item,$date, $item_value)
        {
            foreach ($this->stored_data as $key => $stored_client) {
                if ($stored_client['client_id'] == $client_id) {                    
                    if ($this->stored_data[$key]['items'] == null) {
                        $this->stored_data[$key]['items'][$item] = $item_value;
                        $this->stored_data[$key]['date'] = $date;
                    } else {                                                                                   
                        $this->stored_data[$key]['items'][$item]+= $item_value;                                                    
                    }               
                }
                $this->storeData();
            }
        }

        public function updateorders_temp($client_id, $item,$date, $item_value)
        {
            foreach ($this->stored_data as $key => $stored_client) {
                if ($stored_client['client_id'] == $client_id) {                    
                    if ($this->stored_data[$key]['items'] == null) {
                        $this->stored_data[$key]['items'][$item] = $item_value;
                        $this->stored_data[$key]['date'] = $date;
                    } else {                     
                        if(!in_array($item_value,$this->stored_data[$key]['items'][$item])){
                            array_push($this->stored_data[$key]['items'][$item], $item_value);  
                        }                                                  
                    }               
                }
                $this->storeData();
            }
        }
        public function updateorder_temp($client_id, $item,$date, $item_value)
        {
            foreach ($this->stored_data as $key => $stored_client) {
                if ($stored_client['client_id'] == $client_id) {                    
                    if ($this->stored_data[$key]['items'] == null) {
                        $this->stored_data[$key]['items'][$item] = $item_value;
                        $this->stored_data[$key]['date'] = $date;
                    } else {                     
                        array_push($this->stored_data[$key]['items'][$item], $item_value);  
                    }               
                }
                $this->storeData();
            }
        }

        // public function insertNewClient($item_value)
        // {
        //     $this->stored_data+= $item_value;                                                    
        //     $this->storeData();
        // }


    
    }