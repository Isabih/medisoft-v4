<?php
    class Reports{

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
                    array_push($this->ids,$client['no']);
                    array_push($this->code,$client['code']);
                }
                
            }
        }

        private function setClientId($client){
            if ($this->number_of_records == 0) {
                $client['no'] = 1;              
            }else{
                $client['no'] = max($this->ids)+1;
            }
            return $client;
        }

        private function storeData(){
            file_put_contents(
                $this->json_file,
                json_encode($this->stored_data,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE)
            );
        }

        public function insertNewClient($new_client){
            $client_with_id_field = $this-> setClientId($new_client);
            array_push($this->stored_data,$client_with_id_field);
            if ($this->number_of_records == 0) {
                $this->storeData();
            }else {
                if (!in_array($new_client['code'],$this->code)) {
                    $this->storeData();

                }
            }
        }

    }