<?php
    class link_pdo {
        private $host = "localhost";
        private $dbname = "rugarama";
        private $username = "root";
        private $password = "raymond1";

        public function connect(){
            try{
                $conn = new PDO('mysql:host='.$this->host .'; dbname=' .$this->dbname,$this->username,$this->password);
                $conn ->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                return $conn;
            }catch(PDOException $e){
                echo'Database error'.$e->getMessage();
            }
        }
    }
?>