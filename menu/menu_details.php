<div class="card" style="background: rgba(0%,50%,75%,0.4);box-shadow: 0px 0px 5px 0px #000;" >
    <div class="form-group row" >
        <div class="col-md-10" style="top:8px;background-color:none; left:1%;">
            <img src="../img/logo medi.png" /> &nbsp;&nbsp;
            <?php 
                if(isset($_POST['code']) || ($_GET['code1']))
                {
                    if(isset($_POST['code']))
                    {$code=$_POST['code'];
                    $date=$_POST['date'];}
                    else
                    {$code=$_GET['code1'];
                    $date=$_GET['date'];}
                }
                if($loss==0)
                {
            ?>
            <a style="color:white;" href="orderdelete.php?id=<?php echo $code; ?>&date=<?php echo $date; ?>" 
                onmouseover="getVote(this.value,<?php echo $code; ?>,<?php echo date('Ymd',strtotime($date)); ?>)" 
                onclick="return hs.htmlExpand(this, { objectType:'iframe'} )">
                Modifier <img src="../img/edit1.png" width="17" height="17" /> 
            </a>
            <?php 
                }
            ?> 
        </div>
        <div class="col-md-2" style="top:8px;background-color:none;">
            <?php
                if ($_SESSION['post']!='nurse' && $_SESSION['post']!='pharmacist' && $_SESSION['post']!='laboratin')
                {  echo'<a href="../home/home.php"><img  style=" top: -3px; " src="../img/home.png"  alt="Saisie"  /></a>'; }
            ?>
            <a href="applications.php"><img  style="top: -3px; " src="../img/app.png"  /></a>
            <a href="../login/logout.php"><img  style="top: -3px; " src="../img/logout.png" /></a>
            <a href="inbox.php" onclick="return hs.htmlExpand(this, { objectType:'iframe'} )"><img  style="top: -3px; " src="../img/coment2.png" />
            <?php
                $products="SELECT count(msg) AS msgs FROM messages,users WHERE users.id=messages.from_id AND messages.to_id='$use_id' AND ifread=0 ORDER BY msg_date DESC";
                $retval = mysqli_query($link,$products);
                if(! $retval )
                {  die('Could not get data: ' . mysqli_error($link));   }                         
                while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                {								 			 
                $msgs=$row['msgs'];
                if($msgs>0)
                {
                echo'<span class="blink" style="position:absolute; left: 640px; top: -22px; background-color:#FF0; border-radius:60%; ">';
                echo $msgs;
                echo'</span>';
                }						
                }
            ?>
            </a>
        </div>
    </div>
</div>