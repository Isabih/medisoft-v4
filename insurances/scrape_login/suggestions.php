<?php
  // error_reporting(1|0);
  if(isset($_GET['action']) && $_GET['action'] == "bene")
  showSuggestions("bene");

  if(isset($_GET['action']) && $_GET['action'] == "benes_chef")
    getValue($_GET['action'], "names");

  if(isset($_GET['action']) && $_GET['action'] == "famille")
    getValue($_GET['action'], "insu_code");

  if(isset($_GET['action']) && $_GET['action'] == "benes_sex")
    getValue($_GET['action'], "sex");

  if(isset($_GET['action']) && $_GET['action'] == "benes_eligibility")
    getValue($_GET['action'], "eligibility");

  if(isset($_GET['action']) && $_GET['action'] == "benes_age")
    getValue($_GET['action'], "Y_O_B");

  if(isset($_GET['action']) && $_GET['action'] == "benes_district")
    getValue($_GET['action'], "district");

  if(isset($_GET['action']) && $_GET['action'] == "benes_sector")
    getValue($_GET['action'], "sector");

  if(isset($_GET['action']) && $_GET['action'] == "benes_cell")
    getValue($_GET['action'], "cell");

  if(isset($_GET['action']) && $_GET['action'] == "benes_village")
    getValue($_GET['action'], "village");

  if(isset($_GET['action']) && $_GET['action'] == "benes_cat")
    getValue($_GET['action'], "category");

  function showSuggestions($action) {
    $text = $_GET["text"];

    $musas = json_decode(file_get_contents('../../scrape_login/assets/familyMembers.json'));
    $infos = json_decode(file_get_contents('../../scrape_login/assets/familyInfo.json'));
    $chef = $musas[0]->names;

    foreach($musas as $musa){	   
      if($musa->names =="" )
      echo '<div class="list-group-item list-group-item-action font-italic" style="padding: 5px;" disabled>No suggestions...</div>';
      else{
        foreach($infos as $info){
        $district = $info->address->district;
        $sector = $info->address->sector;
        $cell = $info->address->cell;
        $village = $info->address->village;
        // $chef = $musas[0]->names;
        
        // $category = $info->category;
        $id = $info->id;
        echo '<input type="button" class="list-group-item list-group-item-action" value="'.$musa->names.'" style="padding: 5px; outline: none; width: 100%;" onclick="suggestionClick(this.value, \''.$action.'\',\''.$district.'\',\''.$sector.'\',\''.$cell.'\',\''.$village.'\','.htmlspecialchars(json_encode($chef)).');">';
        // }
        }
      }
    }
  }

  function getValue($action, $column) {
    $musas = json_decode(file_get_contents('../../scrape_login/assets/familyMembers.json'));
    $infos = json_decode(file_get_contents('../../scrape_login/assets/familyInfo.json'));
    $name = $_GET['name'];
    foreach($musas as $musa){
      $beneficiary = $musa->names;

      if($beneficiary ==$name && $column!="sex" && $column!="cell" && $column!="district" && $column!="sector" && $column!="village" && $column!="category"){
        if($column=='eligibility'){
              if($musa->$column=='YEMEREWE KWIVUZA'){
                echo $musa->$column;
              }else{                
                echo '<font color="red"><b>'.$musa->$column.'</b></font>';
              }
        }else{
          echo $musa->$column;
        }
      }
      if($beneficiary ==$name && $column=="sex"){
        if($musa->$column == "Gabo")echo 'M';else echo 'F';
      }
      
    }

    foreach($infos as $info){
      if( $column!="eligibility" && $column!="sex" && $column!="names" && $column!="insu_code" && $column!="Y_O_B" ){
        if($column=="category"){
        echo $info->category;
      }else{
        echo $info->address->$column;
      }
      }      
    }

    // if($beneficiary ==$name && $column=="names")
    // echo $musa->$column;
  }

  
?>

