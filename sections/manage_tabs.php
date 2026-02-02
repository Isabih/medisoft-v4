<?php
    function tabline($href,$name,$active) {
       echo'<li class="tab'.($active ? ' active' : '').'"><a href="'.$href.'"><strong>'.substr($name, 0, 12). '...'.'</strong></a></li>';

    }
    
    function tabiframe($div_id, $src, $img){
        echo ' 
        <div id="'.$div_id.'">
            <iframe style="position:absolute; border: 0px solid #F00; width: 549px; height: 250px;" src="'.$src.'?id=<?php echo $id; ?>&insu=<?php echo $insu; ?>&date=<?php echo $date; ?>"></iframe>
            <img src="'.$img.'" style=" left:1050px; position:absolute; height:150px; width:150px;">
        </div>';
    }
    function tabjour($div_id, $src){
        echo'
        <div id="'.$div_id.'">
            <iframe style="position:absolute; border: 0px solid #F00; width: 888px; height: 500px;" src="'.$src.'"></iframe>
        </div>';
    }
    function tabtarif($div_id, $src){
        echo'
        <div id="'.$div_id.'">
            <iframe style="position:absolute; border: 0px solid #F00; width: 888px; height: 2200px;" src="'.$src.'"></iframe>
        </div>';
    }
    function line($href,$name){
        echo'<li class="tab"><a href="'.$href.'"><strong>'.$name.'</strong></a></li>';
      }
  
      function tab_iframe($id_tab,$src,$id,$insu,$date,$uid,$service,$img){
        echo'<div id="'.$id_tab.'">
        <iframe class="tabs_iframe" src="'.$src.'?id='.$id.'&insu='.$insu.'&date='.$date.'&uid='.$uid.'&service='.$service.'"></iframe>     
          <img src="'.$img.'"  class="tabs_img_consultation">     
        </div>';
      }
    function home($div_class, $action, $value){
        echo'<div class="'.$div_class.'">

        <form action="'.$action.'" method="">
        
        <input type="submit" value="'.$value.'" style="width:182px; cursor: pointer; opacity:0.8; font-size:20px; height:120px;" />
        </form>
        
        </div>';
    }

    function title($title){
        echo'<div class="title">
        <b>'.$title.'</b>
        </div>';
    }

    function borderFrame(){
        echo'<div class="top-frame"></div>
        <div class="bottom-frame"></div>
        <div class="right-decor"></div>
        <div class="left-decor"></div>';
    }
    
    function card($rep,$href,$src,$name){
        ?>
        <div class="<?=$rep?>">
            <p>
            <a href="<?=$href?>">
                <div style="margin:8px; display:flex;">
                    <img class="img-icon" src="<?=$src?>" /> 
                    <div class="label-name">
                        <?=$name?> 
                    </div>
                </div>
            </a>
            </p>
        </div>
        <?php 
    }

    function register_iframe($div_id, $src,$active){
        echo'
        <div id="'.$div_id.'" class="tab-pane'.($active ? ' active' : '').'"  style="height: 300px;">
            <iframe style="position:absolute; border: 0px solid #F00; width: 98%; height:700px;" src="'.$src.'"></iframe>
        </div>
        ';
    }

    function tab_iframe_full_size($div_id, $src){
        echo'
        <div id="'.$div_id.'">
            <iframe style="border: 0px solid #F00; width: 100%; height: 100%;" src="'.$src.'"></iframe>     
        </div>
        ';
    }
 ?>