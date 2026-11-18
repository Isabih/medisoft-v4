<?php
function details_li($href, $img_src, $name)
{
?>
  <li class='tab'><a href="<?= $href ?>"><strong><img src="<?= $img_src ?>" width="24" height="24">&nbsp;<?= $name ?></strong></a></li>
<?php
}

function details_tab($div_id, $iframe_src, $id, $insu, $date, $service)
{
?>
  <div id="<?= $div_id; ?>">
    <iframe style="position:absolute; border: 0px solid #F00; width: 95%; height: 220px;" src="<?= $iframe_src; ?>?id=<?= $id; ?>&insu=<?= $insu; ?>&date=<?= $date; ?>&service=<?= $service; ?>"></iframe>
  </div>
<?php
}

function consult_li($href, $name)
{
  echo '<li class="tab"><a href="' . $href . '"><strong>' . substr($name, 0, 10). '</strong></a></li>';
}

function consult_tab($div_id,$src,$id, $insu, $date, $uid, $service)
{
?>
  <div id="<?= $div_id; ?>">
    <iframe style="position:absolute; border: 0px solid #F00; width: 97%; height: 220px;" src="<?= $src; ?>?id=<?= $id; ?>&insu=<?= $insu; ?>&date=<?= $date; ?>&uid=<?= $uid; ?>&service=<?= $service; ?>"></iframe>
  </div>
<?php
}

function copy_tab()
{
?>

<?php
}
?>