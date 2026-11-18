
<select style="border:0px solid #fff;width:97px;" name="d" required>
      <option value="<?php if(!empty($ages)){echo date('d',strtotime($ages));} ?>">
            <?php if(!empty($ages)){echo date('d',strtotime($ages));} ?>
      </option>
      <?php 
            $d=0; 
            for ($d=1;$d<=31;$d++){ echo '<option value="'.$d.'">'.$d.' </option>';  }		 		 
      ?>
</select>
<select style="border:0px solid #fff;width:97px;margin-left:4px;" name="m" required>
      <option value="<?php if(!empty($ages)){echo date('m',strtotime($ages));} ?>">
            <?php if(!empty($ages)){echo date('m',strtotime($ages));} ?>
      </option>
   <?php $m=0; 
   for ($m=1;$m<=12;$m++) 
         { echo '<option value="'.$m.'">'.$m.' </option>'; }		 		 
		 ?>
   </select>
