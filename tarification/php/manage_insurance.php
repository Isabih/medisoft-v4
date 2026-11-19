<?php
  function insurance_unit_price($link,$insu,$prod_id){
    if($insu=='PRIVE')
    $result = mysqli_query($link, " SELECT prive FROM products WHERE prod_id=$prod_id");
    if($insu=='EDEN CARE')
    $result = mysqli_query($link, " SELECT eden FROM products WHERE prod_id=$prod_id");
    $row = mysqli_fetch_array($result);

    if($insu=='PRIVE')
    $unit_price=$row['prive'];
    if($insu=='EDEN CARE')
    $unit_price=$row['eden'];

    return $unit_price;
  }
?>