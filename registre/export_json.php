<?php
    function export_json($view,$view_full){
        require 'connect.php';

        $sql = "SELECT * FROM `v.$view_full`";
        $result = mysqli_query($link, $sql);
        
        $data = array();
        while ($row = mysqli_fetch_assoc($result)) {
            $data[] = $row;
        }
        
        $json_data = json_encode($data,JSON_PRETTY_PRINT);
        
        header('Content-Type: application/json');
        header('Content-Disposition: attachment; filename="'.$view.'.json"');
        echo $json_data;

    }

    function export_json_tables($table){
        require 'connect.php';

        $sql = "SELECT * FROM `$table`";
        $result = mysqli_query($link, $sql);
        
        $data = array();
        while ($row = mysqli_fetch_assoc($result)) {
            $data[] = $row;
        }
        
        $json_data = json_encode($data,JSON_PRETTY_PRINT);
        
        file_put_contents('table.json',$json_data);
        header('Content-Type: application/json');
        header('Content-Disposition: attachment; filename="'.$view.'.json"');
        echo $json_data;

    }
    $so='opd';
    $sop='ophthalmology';
    $sp='pcmi';
    $sd='dental';
    $sn='ncds';
    $sm='mental';

    // VIEWS
        
        if(isset($_POST['json_'.$so.'_clients']))
        export_json('v_'.$so.'_clients',$so.'.clients');
        if(isset($_POST['json_'.$so.'']))
        export_json('v_'.$so.'',$so);
        if(isset($_POST['json_'.$so.'_labo']))
        export_json('v_'.$so.'_labo',$so.'.labo');
        if(isset($_POST['json_'.$so.'_med']))
        export_json('v_'.$so.'_med',$so.'.med');
        if(isset($_POST['json_'.$so.'_diag']))
        export_json('v_'.$so.'_diag',$so.'.diag');
        if(isset($_POST['json_'.$so.'_hosp']))
        export_json('v_'.$so.'_hosp',$so.'.hosp');
        if(isset($_POST['json_'.$so.'_soins']))
        export_json('v_'.$so.'_soins',$so.'.soins');

        if(isset($_POST['json_'.$sop.'_clients']))
        export_json('v_'.$sop.'_clients',$sop.'.clients');
        if(isset($_POST['json_'.$sop.'']))
        export_json('v_'.$sop.'',$sop);
        if(isset($_POST['json_'.$sop.'_labo']))
        export_json('v_'.$sop.'_labo',$sop.'.labo');
        if(isset($_POST['json_'.$sop.'_med']))
        export_json('v_'.$sop.'_med',$sop.'.med');
        if(isset($_POST['json_'.$sop.'_diag']))
        export_json('v_'.$sop.'_diag',$sop.'.diag');
        if(isset($_POST['json_'.$sop.'_hosp']))
        export_json('v_'.$sop.'_hosp',$sop.'.hosp');
        if(isset($_POST['json_'.$sop.'_soins']))
        export_json('v_'.$sop.'_soins',$sop.'.soins');
        
        if(isset($_POST['json_'.$sp.'_clients']))
        export_json('v_'.$sp.'_clients',$sp.'.clients');
        if(isset($_POST['json_'.$sp.'']))
        export_json('v_'.$sp.'',$sp);
        if(isset($_POST['json_'.$sp.'_labo']))
        export_json('v_'.$sp.'_labo',$sp.'.labo');
        if(isset($_POST['json_'.$sp.'_med']))
        export_json('v_'.$sp.'_med',$sp.'.med');
        if(isset($_POST['json_'.$sp.'_diag']))
        export_json('v_'.$sp.'_diag',$sp.'.diag');
        if(isset($_POST['json_'.$sp.'_hosp']))
        export_json('v_'.$sp.'_hosp',$sp.'.hosp');
        if(isset($_POST['json_'.$sp.'_soins']))
        export_json('v_'.$sp.'_soins',$sp.'.soins');

        if(isset($_POST['json_'.$sd.'_clients']))
        export_json('v_'.$sd.'_clients',$sd.'.clients');
        if(isset($_POST['json_'.$sd.'']))
        export_json('v_'.$sd.'',$sd);
        if(isset($_POST['json_'.$sd.'_labo']))
        export_json('v_'.$sd.'_labo',$sd.'.labo');
        if(isset($_POST['json_'.$sd.'_med']))
        export_json('v_'.$sd.'_med',$sd.'.med');
        if(isset($_POST['json_'.$sd.'_diag']))
        export_json('v_'.$sd.'_diag',$sd.'.diag');
        if(isset($_POST['json_'.$sd.'_hosp']))
        export_json('v_'.$sd.'_hosp',$sd.'.hosp');
        if(isset($_POST['json_'.$sd.'_soins']))
        export_json('v_'.$sd.'_soins',$sd.'.soins');

        if(isset($_POST['json_'.$sn.'_clients']))
        export_json('v_'.$sn.'_clients',$sn.'.clients');
        if(isset($_POST['json_'.$sn.'']))
        export_json('v_'.$sn.'',$sn);
        if(isset($_POST['json_'.$sn.'_labo']))
        export_json('v_'.$sn.'_labo',$sn.'.labo');
        if(isset($_POST['json_'.$sn.'_med']))
        export_json('v_'.$sn.'_med',$sn.'.med');
        if(isset($_POST['json_'.$sn.'_diag']))
        export_json('v_'.$sn.'_diag',$sn.'.diag');
        if(isset($_POST['json_'.$sn.'_hosp']))
        export_json('v_'.$sn.'_hosp',$sn.'.hosp');
        if(isset($_POST['json_'.$sn.'_soins']))
        export_json('v_'.$sn.'_soins',$sn.'.soins');

        if(isset($_POST['json_'.$sm.'_clients']))
        export_json('v_'.$sm.'_clients',$sm.'.clients');
        if(isset($_POST['json_'.$sm.'']))
        export_json('v_'.$sm.'',$sm);
        if(isset($_POST['json_'.$sm.'_labo']))
        export_json('v_'.$sm.'_labo',$sm.'.labo');
        if(isset($_POST['json_'.$sm.'_med']))
        export_json('v_'.$sm.'_med',$sm.'.med');
        if(isset($_POST['json_'.$sm.'_diag']))
        export_json('v_'.$sm.'_diag',$sm.'.diag');
        if(isset($_POST['json_'.$sm.'_hosp']))
        export_json('v_'.$sm.'_hosp',$sm.'.hosp');
        if(isset($_POST['json_'.$sm.'_soins']))
        export_json('v_'.$sm.'_soins',$sm.'.soins');
    // END VIEWS

    // TABLES
        if(isset($_POST['posologie']))
        export_json_tables('posologie');

    // END TABLES