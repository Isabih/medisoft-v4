<?php
  function tot_invoice($id,$gt,$tm,$insu,$categorie ){
    if (!empty($id)) // check if client exists and then calculate by percentages paid by the insurance.
    {
      $musap = $gt - $tm;
      if ($insu == 'INDIGENT') {
      $categorie = 0;
      }
      $categorie = $categorie / 100;
      $assurance = 1 - $categorie;
      $prime_ass = $gt * $assurance;
      $mmi_ass = $gt * $assurance;
      $saham_ass = $gt * $assurance;
      $rssb_ass = $gt * $assurance;
      $ur_ass = $gt * $assurance;
      $ubf_ass = $gt * $assurance;
      $eden_ass = $gt * $assurance;
      $comp = $gt;
      $prive = $gt;
      $prisoner = $gt;
      if ($insu == 'MUSA') {
        echo $musap;
      } elseif ($insu == 'MEDIPLAN') {
        if ($categorie == 0) {
          $mediplanp = $gt;
          $mediplan_ass = 0;
        } else {
          $mediplanp = $gt - ($gt * $categorie);
          $mediplan_ass = $gt * $categorie;
        }
        echo $mediplanp;
      } elseif ($insu == 'SAHAM') {
        echo $saham_ass;
      } elseif ($insu == 'COMPASSION') {
        echo $comp;
      } elseif ($insu == 'UR') {
        echo $ur_ass;
      } elseif ($insu == 'UBF') {
        echo $ubf_ass;
      } elseif ($insu == 'EDEN CARE') {
        echo $eden_ass;
      }elseif ($insu == 'PRISONER') {
        echo $prisoner;
      } elseif ($insu == 'INDIGENT') {
        $prive;
      } elseif ($insu == 'Save the Children') {
        echo $prive;
      } elseif ($insu == 'RSSB') {
        echo $rssb_ass;
      } elseif ($insu == 'PRIME') {
        echo $prime_ass;
      } elseif ($insu == 'MMI') {
        echo $mmi_ass;
      } elseif ($insu == 'SANLAM') {
        if ($categorie == 0) {
          $corarp = $gt;
          $corar_ass = 0;
        } else {
          $corarp = $gt - ($gt * $categorie);
          $corar_ass = $gt * $categorie;
        }
        echo $corarp;
      } elseif ($insu == 'RADIANT') {
        if ($categorie == 0) {
          $radiantp = $gt;
          $radiant_ass = 0;
        } else {
          $radiantp = $gt - ($gt * $categorie);
          $radiant_ass = $gt * $categorie;
        }
        echo $radiantp;
      }
    }
  }

  function tick_modulator($id,$gt,$tm,$insu,$tot_not,$categorie){
    if (!empty($id)) //check if client exists
    {
      if ($insu == 'INDIGENT') {
        $categorie = 0;
      }
      $categorie = $categorie / 100;
      $rssb_ass = $gt * $categorie;
      $mmi_ass = $gt * $categorie;
      $prisoner_ass= $gt;
      $prime_ass = $gt * $categorie;
      $ubf_ass = $gt * $categorie;
      $eden_ass = $gt * $categorie;
      $saham_ass = $gt * $categorie;
      $ur_ass = $gt * $categorie;
      $corar_ass = $gt * $categorie;
      $radiant_ass = $gt * $categorie;

      if ($insu == 'MUSA') {
        echo $tm;
      } elseif ($insu == 'MEDIPLAN') {
        // echo $mediplan_ass;
        // $tot_not = $tot_not + $mediplan_ass;
      } elseif ($insu == 'SAHAM') {
        echo $saham_ass;
      } elseif ($insu == 'COMPASSION') {
        echo 0;
      } elseif ($insu == 'UR') {
        echo $ur_ass;
      } elseif ($insu == 'UBF') {
        echo $ubf_ass;
      } elseif ($insu == 'EDEN CARE') {
        echo $eden_ass;
      }elseif ($insu == 'PRISONER') {
        echo $prisoner_ass;
      } elseif ($insu == 'PRIME') {
        echo $prime_ass;
      } elseif ($insu == 'INDIGENT') {
        echo 0;
      } elseif ($insu == 'Save the Children') {
        echo $tm;
      } elseif ($insu == 'RSSB') {
        echo $rssb_ass;
      } elseif ($insu == 'MMI') {
        echo $mmi_ass;
      } elseif ($insu == 'SANLAM') {
        echo $corar_ass;
      } elseif ($insu == 'RADIANT') {
        echo $radiant_ass;
      }
    }
  }

  function to_be_paid($insu,$gt,$tm,$tot_not,$categorie){
    if ($insu == 'INDIGENT') {
      $categorie = 0;
    }
    $categorie = $categorie / 100;
    $rssb_ass = $gt * $categorie;
    $mmi_ass = $gt * $categorie;
    $prisoner_ass= $gt;
    $prime_ass = $gt * $categorie;
    $ubf_ass = $gt * $categorie;
    $eden_ass = $gt * $categorie;
    $saham_ass = $gt * $categorie;
    $ur_ass = $gt * $categorie;
    $corar_ass = $gt * $categorie;
    $radiant_ass = $gt * $categorie;

    if ($insu == 'PRIVE') {
      echo $tot_not + $gt;
    } elseif ($insu == 'MUSA') {
      echo $tot_not + $tm;
    } elseif ($insu == 'INDIGENT') {
      echo $tot_not + $gt;
    } elseif ($insu == 'INDIGENT') {
      echo $tot_not + $gt;
    } elseif ($insu == 'PRISONER') {
      echo $tot_not + $prisoner_ass;
    } elseif ($insu == 'UR') {
      echo $tot_not + $ur_ass;
    } elseif ($insu == 'MMI') {
      echo $tot_not + $mmi_ass;
    } elseif ($insu == 'RSSB') {
      echo $tot_not + $rssb_ass ;
    } elseif ($insu == 'PRIME') {
      echo $tot_not + $prime_ass ;
    } elseif ($insu == 'UBF') {
      echo $tot_not + $ubf_ass;
    } elseif ($insu == 'EDEN CARE') {
      echo $tot_not + $eden_ass;
    }elseif ($insu == 'Save the Children') {
      echo $tot_not;
    } else {
      echo $tot_not + $radiant_ass;
    }
    $_SESSION['amount'] = $tot_not; //amount to pay
    $_SESSION['tm'] = $tm;
    $_SESSION['gt'] = $gt;
    $name = 'name';
  }
?>