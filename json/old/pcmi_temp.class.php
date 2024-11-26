
<?php
    class Pcmi{
 
        private $json_file; 

        private $stored_data;
    
        public function __construct($file_path)
        { 
            $this->json_file = $file_path;
            $this->stored_data = json_decode(file_get_contents($this->json_file), true);
            $this->number_of_records = count($this->stored_data);

        }
    
        private function storeData()
        {
            file_put_contents($this->json_file, json_encode($this->stored_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        }

        public function insertNewClient($new_client){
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
        public function updatepcmi_temp($client_id, $item,$date,$item_value)
        {
            // echo'muri class'.$interval1;
            foreach ($this->stored_data as $key => $stored_client) {
                if ($stored_client['client_id'] == $client_id) {                    
                    if ($this->stored_data[$key]['items'] == null) {
                        $this->stored_data[$key]['items'][$item] = $item_value;
                    } else {                                                                                   
                        $this->stored_data[$key]['items'][$item]+= $item_value; 
                        $this->stored_data[$key]['regis'] = $date;

                    }   
                }
                $this->storeData(); 
            }
        }

        public function updateorders_temp($client_id, $item,$date,$item_value)
        {
            foreach ($this->stored_data as $key => $stored_client ) {
                if ($stored_client['client_id'] == $client_id ) {                    
                    if ($this->stored_data[$key]['items'] == null) {
                        $this->stored_data[$key]['items'][$item] = $item_value;
                    } else {                                                                                   
                        array_push($this->stored_data[$key]['items'][$item], $item_value);                                                    
                        $this->stored_data[$key]['regis'] = $date;
                    }                                       
                }
                $this->storeData();
            }
        }
    
    }