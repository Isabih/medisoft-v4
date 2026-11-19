<?php

class FicheDisplay2Model {

    private $conn;

    public function __construct($db){
        $this->conn = $db;
    }

    public function getAddress(){
        $sql = "SELECT * FROM address LIMIT 1";
        $result = mysqli_query($this->conn, $sql);
        return mysqli_fetch_assoc($result);
    }

    public function getPatient($id){
        $sql = "SELECT * FROM patients WHERE patient_id=?";
        $stmt = mysqli_prepare($this->conn, $sql);
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        return mysqli_fetch_assoc($result);
    }

    public function getDistrict($id){
        $sql = "SELECT district FROM districts_client WHERE district_id=?";
        $stmt = mysqli_prepare($this->conn, $sql);
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        return mysqli_fetch_assoc($result);
    }

    public function getSector($id){
        $sql = "SELECT sector FROM sectors_client WHERE sector_id=?";
        $stmt = mysqli_prepare($this->conn, $sql);
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        return mysqli_fetch_assoc($result);
    }

    public function getCell($id){
        $sql = "SELECT cell FROM cells_client WHERE cell_id=?";
        $stmt = mysqli_prepare($this->conn, $sql);
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        return mysqli_fetch_assoc($result);
    }

    public function getOrdersDates($client_id){
        $sql = "SELECT DISTINCT date FROM orders WHERE client_id=? ORDER BY date DESC";
        $stmt = mysqli_prepare($this->conn, $sql);
        mysqli_stmt_bind_param($stmt, "i", $client_id);
        mysqli_stmt_execute($stmt);
        return mysqli_stmt_get_result($stmt);
    }

    public function getFullOrders($client_id){
        $orders = [];
        $dates = $this->getOrdersDates($client_id);

        while($row = mysqli_fetch_assoc($dates)){
            $date = $row['date'];

            // Diagnostics
            $diagnostics = [];
            $diag_sql = "SELECT d.english 
                         FROM diags d
                         JOIN diag_client dc ON dc.diag_id = d.id
                         WHERE dc.client_id=? AND dc.date=?";
            $stmt_diag = mysqli_prepare($this->conn, $diag_sql);
            mysqli_stmt_bind_param($stmt_diag, "is", $client_id, $date);
            mysqli_stmt_execute($stmt_diag);
            $res_diag = mysqli_stmt_get_result($stmt_diag);
            while($r = mysqli_fetch_assoc($res_diag)) $diagnostics[] = $r['english'];

            // Exams (fixed to include all, even blank results)
            $exams = [];
            $exam_sql = "SELECT a.act, lr.pos_neg_result, lr.comment
                         FROM acts a
                         JOIN lab_results lr ON lr.exam_id = a.act_id
                         WHERE lr.client_id=? AND lr.date=?
                         ORDER BY a.act ASC";  // ensures all exams included
            $stmt_exam = mysqli_prepare($this->conn, $exam_sql);
            mysqli_stmt_bind_param($stmt_exam, "is", $client_id, $date);
            mysqli_stmt_execute($stmt_exam);
            $res_exam = mysqli_stmt_get_result($stmt_exam);
            while($r = mysqli_fetch_assoc($res_exam)){
                $str = $r['act'];
                if($r['pos_neg_result']=='1') $str .= " (Positif)";
                elseif($r['pos_neg_result']=='3') $str .= " (Negatif)";
                elseif($r['pos_neg_result']=='4') $str .= " (Not Done)";
                elseif($r['pos_neg_result']=='2') $str .= " (".$r['comment'].")";
                else $str .= " (Result: )";  // <- handles missing/blank results
                $exams[] = $str;
            }

            // Treatments
            $treatments = [];
            $treat_sql = "SELECT p.description
                          FROM orders o
                          JOIN products p ON p.prod_id=o.item
                          WHERE o.client_id=? AND o.date=? AND o.type='med'";
            $stmt_treat = mysqli_prepare($this->conn, $treat_sql);
            mysqli_stmt_bind_param($stmt_treat, "is", $client_id, $date);
            mysqli_stmt_execute($stmt_treat);
            $res_treat = mysqli_stmt_get_result($stmt_treat);
            while($r = mysqli_fetch_assoc($res_treat)) $treatments[] = $r['description'];

            // Lab tech and user
            $labtech = $user = '';
            $sql_labuser = "SELECT DISTINCT lr.lab_tech AS lab_id, o.user AS user_id
                            FROM lab_results lr
                            LEFT JOIN orders o ON o.client_id = lr.client_id AND o.date = lr.date
                            WHERE lr.client_id=? AND lr.date=? LIMIT 1";
            $stmt_labuser = mysqli_prepare($this->conn, $sql_labuser);
            mysqli_stmt_bind_param($stmt_labuser, "is", $client_id, $date);
            mysqli_stmt_execute($stmt_labuser);
            $res_labuser = mysqli_stmt_get_result($stmt_labuser);
            if($r = mysqli_fetch_assoc($res_labuser)){
                if($r['lab_id']){
                    $sql_lt = "SELECT fullname FROM users WHERE id=?";
                    $stmt_lt = mysqli_prepare($this->conn, $sql_lt);
                    mysqli_stmt_bind_param($stmt_lt,"i",$r['lab_id']);
                    mysqli_stmt_execute($stmt_lt);
                    $res_lt = mysqli_stmt_get_result($stmt_lt);
                    $labtech = mysqli_fetch_assoc($res_lt)['fullname'] ?? '';
                }
                if($r['user_id']){
                    $sql_usr = "SELECT fullname FROM users WHERE id=?";
                    $stmt_usr = mysqli_prepare($this->conn,$sql_usr);
                    mysqli_stmt_bind_param($stmt_usr,"i",$r['user_id']);
                    mysqli_stmt_execute($stmt_usr);
                    $res_usr = mysqli_stmt_get_result($stmt_usr);
                    $user = mysqli_fetch_assoc($res_usr)['fullname'] ?? '';
                }
            }

            $orders[] = [
                'date'=>$date,
                'lab_tech'=>$labtech,
                'user'=>$user,
                'diagnostics'=>$diagnostics,
                'exams'=>$exams,       // <-- now includes all Gram stain, Capillary blood sugar, etc.
                'treatments'=>$treatments
            ];
        }

        return $orders;
    }
}