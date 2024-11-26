
<?php
    class Consult{

        private $json_file;

        private $stored_data;

        public function __construct($file_path)
        {
            $this->json_file=$file_path;
            $this->stored_data = json_decode(file_get_contents($this->json_file),true);

        }
        
        private function storeData(){
            file_put_contents(
                $this->json_file,
                json_encode($this->stored_data,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE)
            );
        }

        public function insertNewClient($new_client){

            array_push($this->stored_data,$new_client);

            $this->storeData();

        
        }
    }