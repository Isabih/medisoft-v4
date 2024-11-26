<?php
class Consult
{
 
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

    public function updateinfo($client_id, $item, $info, $serve, $time, $date, $check, $verify, $period, $voucher, $days)
    {
        $today = date('Y-m-d');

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
                        if($voucher!=0){
                            $this->stored_data[$key][$item]['informations'][$day]['voucher_no'] = $voucher;
                        }
                    }
                } else {
                    array_push($this->stored_data[$key][$item]['informations'], $info[0]);
                    $this->stored_data[$key]['last_served'] = $today;
                }
            }
            $this->storeData();
        }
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

    public function updateProd($client_id, $item, $item_value, $check, $verify, $period, $voucher)
    {
        foreach ($this->stored_data as $key => $stored_client) {
            if ($stored_client['client_id'] == $client_id) {
                if ($this->stored_data[$key][$item]['medicines'] == null) {
                    $this->stored_data[$key][$item]['medicines'] = $item_value;
                } else {
                    array_push($this->stored_data[$key][$item]['medicines'], $item_value[0]);
                }
            }
            $this->storeData();
        }
    }

    public function updateconsu($client_id, $item, $item_value, $check, $verify, $period, $voucher)
    {
        foreach ($this->stored_data as $key => $stored_client) {
            if ($stored_client['client_id'] == $client_id) {
                if ($this->stored_data[$key][$item]['consultation'] == null) {
                    $this->stored_data[$key][$item]['consultation'] = $item_value;
                } else {
                    array_push($this->stored_data[$key][$item]['consultation'], $item_value[0]);
                }
            }
            $this->storeData(); 
        }
    }

    public function updatediag($client_id, $item, $item_value)
    {
        foreach ($this->stored_data as $key => $stored_client) {
            if ($stored_client['client_id'] == $client_id) {
                if ($this->stored_data[$key][$item]['diagnostic'] == null) {
                    $this->stored_data[$key][$item]['diagnostic'] = $item_value;
                } else {
                    array_push($this->stored_data[$key][$item]['diagnostic'], $item_value[0]);
                }
            }
            $this->storeData();
        }
    }

    public function updatelabo($client_id, $item, $item_value)
    {
        foreach ($this->stored_data as $key => $stored_client) {
            if ($stored_client['client_id'] == $client_id) {
                if ($this->stored_data[$key][$item]['laboratoire'] == null) {
                    $this->stored_data[$key][$item]['laboratoire'] = $item_value;
                } else {
                        array_push($this->stored_data[$key][$item]['laboratoire'], $item_value[0]);
                    }
                }
            
            $this->storeData();
        }
    }

    public function updateresult($client_id, $item, $item_value,$result,$comment,$tech,$oid)
    {
        foreach ($this->stored_data as $key => $stored_client) {
            if ($stored_client['client_id'] == $client_id) {
                if ($this->stored_data[$key][$item]['laboratoire'] == null) {
                    $this->stored_data[$key][$item]['laboratoire'] = $item_value;
                } else {
                    foreach ($this->stored_data[$key][$item]['laboratoire'] as $day => $dayz) {
                        if ($this->stored_data[$key][$item]['laboratoire'][$day]['lab_order_id']==$oid ) {
                            $this->stored_data[$key][$item]['laboratoire'][$day]['result']= $result;
                            $this->stored_data[$key][$item]['laboratoire'][$day]['comment']= $comment;
                            $this->stored_data[$key][$item]['laboratoire'][$day]['tech']= $tech;
                            $this->stored_data[$key][$item]['laboratoire'][$day]['time_result']= $item_value;
                        }
                    }
                }
            }
            
            $this->storeData();
        }
    }
    public function updatesoin($client_id, $item, $item_value, $check, $verify, $period, $voucher)
    {
        foreach ($this->stored_data as $key => $stored_client) {
            if ($stored_client['client_id'] == $client_id) {
                if ($this->stored_data[$key][$item]['soins'] == null) {
                    $this->stored_data[$key][$item]['soins'] = $item_value;

                } else {
                    array_push($this->stored_data[$key][$item]['soins'], $item_value[0]);
                }
            }
            $this->storeData();
        }
    }

    public function updatehosp($client_id, $item, $item_value, $check, $verify, $period, $voucher)
    {
        foreach ($this->stored_data as $key => $stored_client) {
            if ($stored_client['client_id'] == $client_id) {
                if ($this->stored_data[$key][$item]['hospitalisation'] == null) {
                    $this->stored_data[$key][$item]['hospitalisation'] = $item_value;

                } else {
                    array_push($this->stored_data[$key][$item]['hospitalisation'], $item_value[0]);
                }
                $this->storeData();
            }
        }
    }

    public function updateambu($client_id, $item, $item_value, $check, $verify, $period, $voucher)
    {
        foreach ($this->stored_data as $key => $stored_client) {
            if ($stored_client['client_id'] == $client_id) {
                if ($this->stored_data[$key][$item]['ambulance'] == null) {
                    $this->stored_data[$key][$item]['ambulance'] = $item_value;

                } else {
                    array_push($this->stored_data[$key][$item]['ambulance'], $item_value[0]);
                }
            }
            $this->storeData();
        }
    }

    public function updateref($client_id, $item, $item_value, $check, $verify, $period, $voucher)
    {
        foreach ($this->stored_data as $key => $stored_client) {
            if ($stored_client['client_id'] == $client_id) {
                if ($this->stored_data[$key][$item]['reference'] == null) {
                    $this->stored_data[$key][$item]['reference'] = $item_value;

                } else {
                    array_push($this->stored_data[$key][$item]['reference'], $item_value[0]);
                }
            }
            $this->storeData();
        }
    }

    public function updatetm($client_id, $item, $item_value, $check, $verify, $period, $voucher)
    {
        foreach ($this->stored_data as $key => $stored_client) {
            if ($stored_client['client_id'] == $client_id) {
                if ($this->stored_data[$key][$item]['musa_tm'] == null) {
                    $this->stored_data[$key][$item]['musa_tm'] = $item_value;
                } else {
                    array_push($this->stored_data[$key][$item]['musa_tm'], $item_value[0]);
                }
            }
            $this->storeData();
        }
    }

    public function updateconsum($client_id, $item, $item_value)
    {
        foreach ($this->stored_data as $key => $stored_client) {
            if ($stored_client['client_id'] == $client_id) {
                if ($this->stored_data[$key][$item]['consommables'] == null) {
                    $this->stored_data[$key][$item]['consommables'] = $item_value;
                } else {
                    array_push($this->stored_data[$key][$item]['consommables'], $item_value[0]);
                }
            }
            $this->storeData();
        }
    }

    public function updateVerif($client_id, $item, $type, $item_value)
    {
        foreach ($this->stored_data as $key => $stored_client) {
            if ($stored_client['client_id'] == $client_id) {
                if ($this->stored_data[$key][$item]['verification'][$type] == null) {
                    $this->stored_data[$key][$item]['verification'][$type] = $item_value;
                } else {
                    array_push($this->stored_data[$key][$item]['verification'][$type], $item_value[0]);
                }
            }
            $this->storeData();
        }
    }

    public function deleteClient($id)
    {
    }

    public function deleteAllClients()
    {
    }

    public function getClients()
    {

        return $this->stored_data;
    }
}
