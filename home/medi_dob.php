
<select style="border:0px solid #fff;width:97px;" name="d" required>
   <option value="<?php if(!empty($ages)){echo date('d',strtotime($ages));} ?>"><?php if(!empty($ages)){echo date('d',strtotime($ages));} ?></option>
   <?php $d=0; 
   for ($d=1;$d<=31;$d++) 
         { echo '<option value="'.$d.'">'.$d.' </option>';  }		 		 
		 ?>
   </select>
   <select style="border:0px solid #fff;width:97px;" name="m" required>
   <option value="<?php if(!empty($ages)){echo date('m',strtotime($ages));} ?>"><?php if(!empty($ages)){echo date('m',strtotime($ages));} ?></option>
   <?php $m=0; 
   for ($m=1;$m<=12;$m++) 
         { echo '<option value="'.$m.'">'.$m.' </option>'; }		 		 
		 ?>
   </select>
   
   <select style="border:0px solid #fff;width:97px;" name="age" onchange="getVote4(this.value)" required>
   <option value="<?php if(!empty($ages)){ echo date('Y',strtotime($ages));} ?>"><?php if(!empty($ages)){ echo date('Y',strtotime($ages));} ?></option>
   <?php $age=0; 
   for ($age=date('Y');$age>=date('Y')-100;$age--) 
         {  echo '<option value="'.$age.'">'.$age.' </option>';   }		 
		 ?>
</select> 