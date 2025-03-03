<div class="p-2 bd-highlight"><b><?//= strtoupper($rowlast['beneficiary']);?></b></div>
<div class="p-2 bd-highlight d-none d-md-block">- <?//= $rowlast['famille'];?></div>
<div class="p-2 bd-highlight"><b>DATE:</b><?//= $date;?></div>
<div class="p-2 bd-highlight"><b>AGE:</b>
<!-- <font color=salmon size=+1> -->
  <?php //if(($nowyear-$year)<1) {echo $mons.' mons';}else{echo $years.' yrs';}  echo' </font>(' . '' . $day . ' ' . $mon . ' ' . $year . ')' ?>&nbsp;

  </div>
<div class="p-2 bd-highlight d-none d-md-block"><strong>Gender:</strong> <?//= $gender ?>&nbsp;</div>
<div class="p-2 bd-highlight"><strong>CODE:</strong><b style="color: salmon;"><?//= $rowlast['client_id'];?></b></div>
<div class="p-2 bd-highlight d-none d-md-block"><strong>Insurance:</strong> (<?//= $rowlast['insurance'].' : '.$rowlast['insurance_code'] ?>)&nbsp;</div>
<div class="p-2 bd-highlight d-none d-md-block"><strong>Tel:</strong> <?//= $rowlast['tel']; ?>&nbsp;</div>
<div class="p-2 bd-highlight d-none d-md-block"><strong>Prisoner:</strong><?//= $rowlast['prisoner'] ?>&nbsp;</div>
<div class="p-2 bd-highlight d-none d-md-block"><strong>Disabilty:</strong> <?//= $rowlast['disability'] ?>&nbsp;</div>
<div class="p-2 bd-highlight d-none d-md-block"><strong>UPID:</strong> <?//= $upid ?>&nbsp;</div>
