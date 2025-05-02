<?php

$periode=$_POST['periode'];
$service=$_POST['service'];
$db=$_POST['dbname'];
$diag= $_POST['diag'];

// OPD

function clients_opd_code($periode,$service)
{
    require 'connect.php';

    $per=$periode;
    if($service==1)
    {
        $query = "
        DROP VIEW IF EXISTS `v.opd.clients.code` ;
        CREATE 
        ALGORITHM = UNDEFINED 
        DEFINER = `root`@`localhost` 
        SQL SECURITY DEFINER
        VIEW `v.opd.clients.code` AS
        SELECT DISTINCT
            `e`.`client_id` AS `client_id`,
            `e`.`service` AS `service`
        FROM
            `evaluations_old` `e`
        WHERE
            ((DATE_FORMAT(`e`.`date`, '%M-%Y') = '$per')
                AND (NOT ((`e`.`comment` LIKE '%baby%')))
                AND `e`.`service` = 1
                ) ORDER BY `e`.`date` ASC
        ";
    }
    if($service==7)
    {
        $query = "
        DROP VIEW IF EXISTS `v.pcmi.clients.code` ;
        CREATE 
        ALGORITHM = UNDEFINED 
        DEFINER = `root`@`localhost` 
        SQL SECURITY DEFINER
        VIEW `v.pcmi.clients.code` AS
        SELECT DISTINCT
            `e`.`client_id` AS `client_id`,
            `e`.`date` AS `date`
        FROM
            `evaluations` `e`
        WHERE
            ((DATE_FORMAT(`e`.`date`, '%M-%Y') = '$per')
                AND (NOT ((`e`.`comment` LIKE '%baby%')))) ORDER BY `e`.`date` ASC
        ";
    }



    if ($conn->query($query)) {
        echo '<input type="hidden" name="periode" value="'.$periode.'">';
        echo '<input type="hidden" name="service" value="'.$service.'">';
        echo '<button name="opd_clients" class="btn btn-info btn-sm"> Create OPD CLIENTS </button>';
    }
}

function create_opd_clients($periode,$service)
{
    require 'connect.php';
    $per=$periode;
    if($service==1)
    {
        $serv='opd';
        $table='evaluations_old';
        $query = " DROP VIEW IF EXISTS `v.$serv.clients`;
        CREATE 
        ALGORITHM = UNDEFINED 
        DEFINER = `root`@`localhost` 
        SQL SECURITY DEFINER
        VIEW `v.$serv.clients` AS
        SELECT DISTINCT
            `c`.`client_id` AS `client_id`,
            `c`.`insurance` AS `insurance`,
            `c`.`chef` AS `chef`,
            `c`.`sex` AS `sex`,
            `c`.`sector` AS `sector`,
            `c`.`district` AS `district`,
            `c`.`categorie` AS `categorie`,
            `c`.`beneficiary` AS `beneficiary`,
            `c`.`insurance_code` AS `insurance_code`,
            `c`.`cellule` AS `cellule`,
            `c`.`village` AS `village`,
            `c`.`famille` AS `famille`,
            `c`.`department_aff` AS `department_aff`,
            TIMESTAMPDIFF(YEAR,
                `c`.`age`,
                `e`.`date`) AS `age`,
            `e`.`date` AS `date`,
            DATE_FORMAT(`e`.`date`, '%M-%Y') AS `period`
        FROM
            ((`v.$serv.clients.code` `ec`
            JOIN `$table` `e` ON ((`ec`.`client_id` = `e`.`client_id`)))
            JOIN `clients` `c` ON ((`c`.`client_id` = `ec`.`client_id`)))
        WHERE
            ((DATE_FORMAT(`e`.`date`, '%M-%Y') = '$per')
                AND (NOT ((`e`.`comment` LIKE '%baby%')))) ORDER BY `e`.`date` ASC
    
        ";
    }
    if($service==7)
    {
        echo $service;

        $query = "DROP VIEW IF EXISTS `v.pcmi.clients`;
        CREATE 
        ALGORITHM = UNDEFINED 
        DEFINER = `root`@`localhost` 
        SQL SECURITY DEFINER
        VIEW `v.pcmi.clients` AS
        SELECT DISTINCT
            `c`.`client_id` AS `client_id`,
            `c`.`insurance` AS `insurance`,
            `c`.`chef` AS `chef`,
            `c`.`sex` AS `sex`,
            `c`.`sector` AS `sector`,
            `c`.`categorie` AS `categorie`,
            `c`.`beneficiary` AS `beneficiary`,
            `c`.`insurance_code` AS `insurance_code`,
            `c`.`cellule` AS `cellule`,
            `c`.`village` AS `village`,
            `c`.`famille` AS `famille`,
            `c`.`department_aff` AS `department_aff`,
            TIMESTAMPDIFF(YEAR,
                `c`.`age`,
                `e`.`date`) AS `age`,
            `e`.`date` AS `date`,
            DATE_FORMAT(`e`.`date`, '%M-%Y') AS `period`
        FROM
            ((`v.pcmi.clients.code` `ec`
            JOIN `evaluations` `e` ON ((`ec`.`client_id` = `e`.`client_id`)))
            JOIN `clients` `c` ON ((`c`.`client_id` = `ec`.`client_id`)))
        WHERE
            ((DATE_FORMAT(`e`.`date`, '%M-%Y') = '$per')
                AND (NOT ((`e`.`comment` LIKE '%baby%')))) ORDER BY `e`.`date` ASC
        ";
    }

    if ($conn->query($query)) {
        echo '<input type="hidden" name="periode" value="'.$periode.'">';
        echo '<input type="hidden" name="service" value="'.$service.'">';
        echo '<button name="opd" class="btn btn-info btn-sm"> Create OPD</button>';
    }
}

function create_opd($periode,$service)
{
    require 'connect.php';
    $per=$periode;
    if($service==1)
    {
        $query = "DROP VIEW IF EXISTS `v.opd`;
        CREATE 
        ALGORITHM = UNDEFINED 
        DEFINER = `root`@`localhost` 
        SQL SECURITY DEFINER
        VIEW `v.opd` AS
        SELECT DISTINCT
            `e`.`client_id` AS `client_id`,
            `e`.`indicator_id` AS `indicator_id`,
            `e`.`value` AS `value`,
            `e`.`comment` AS `comment`,
            `c`.`service` AS `service`,
            `e`.`date` AS `date`,
            DATE_FORMAT(`e`.`date`, '%M-%Y') AS `period`,
            `e`.`user_id` AS `user`,
            `e`.`cache` AS `cache`
        FROM
            (`v.opd.clients.code` `c`
            JOIN `evaluations_old` `e`)
        WHERE
            ((`c`.`client_id` = `e`.`client_id`)
                AND (DATE_FORMAT(`e`.`date`, '%M-%Y') = '$per')
                AND (NOT ((`comment` LIKE '%baby%'))) 
                AND (NOT ((`c`.`service` LIKE '%11%')))
                AND (NOT ((`c`.`service` LIKE '%10%')))
                AND (NOT ((`c`.`service` LIKE '%3%'))))
                AND `c`.`service` = 1
                ORDER BY `date` ASC
            ";
    }
    if($service==7){
        $query = "DROP VIEW IF EXISTS `v.pcmi`;
        CREATE 
        ALGORITHM = UNDEFINED 
        DEFINER = `root`@`localhost` 
        SQL SECURITY DEFINER
        VIEW `v.pcmi` AS
        SELECT *,DATE_FORMAT(`date`, '%M-%Y') AS `period` 
            FROM evaluations
            where (DATE_FORMAT(`date`, '%M-%Y') = '$per')
            AND (NOT ((`comment` LIKE '%baby%'))) ORDER BY `date` ASC";
    }


    if ($conn->query($query)) {
        echo '<input type="hidden" name="periode" value="'.$periode.'">';
        echo '<input type="hidden" name="service" value="'.$service.'">';
        echo '<button name="opd_labo" class="btn btn-info btn-sm"> Create OPD LABORATOIRE </button>';
    }
}

function create_opd_labo($periode,$service)
{
    require 'connect.php';
    $per=$periode;
    if($service==1)
    {
        $serv='opd';
        $table='evaluations_old';
    }
    if($service==7)
    {
        $serv='pcmi';
        $table='evaluations';
    }

    $query = "DROP VIEW IF EXISTS `v.$serv.labo`;
    CREATE 
    ALGORITHM = UNDEFINED 
    DEFINER = `root`@`localhost` 
    SQL SECURITY DEFINER
    VIEW `v.$serv.labo` AS
    SELECT DISTINCT
        `o`.`order_id` AS `lab_order_id`,
        `o`.`client_id` AS `client_id`,
        `o`.`item` AS `lab_order_item`,
        `a`.`act` AS `lab_item`,
        `o`.`type` AS `lab_type`,
        `o`.`quantity` AS `lab_quantity`,
        `o`.`unityp` AS `lab_u_p`,
        `l`.`pos_neg_result` AS `result`,
        `l`.`comment` AS `comment`,
        `o`.`insured` AS `insured`,
        `o`.`date` AS `date`,
        DATE_FORMAT(`o`.`date`, '%M-%Y') AS `period`,
        `o`.`user` AS `user`
    FROM
        (((`v.$serv.clients.code` `c`
        JOIN `orders` `o` ON ((`c`.`client_id` = `o`.`client_id`)))
        JOIN `acts` `a` ON ((`a`.`act_id` = `o`.`item`)))
        JOIN `lab_results` `l` ON ((`c`.`client_id` = `l`.`client_id`)))
    WHERE
        ((`o`.`client_id` = `c`.`client_id`)
            AND (`o`.`item` = `a`.`act_id`)
            AND (`a`.`act_id` = `l`.`exam_id`)
            AND (`o`.`date` = `l`.`date`)
            AND (`o`.`type` = 'laboratoire')
            AND (DATE_FORMAT(`o`.`date`, '%M-%Y') = '$per')) 
            AND `o`.`service` = $service 
            ORDER BY `date` ASC

    ";
    if ($conn->query($query)) {
        echo '<input type="hidden" name="periode" value="'.$periode.'">';
        echo '<input type="hidden" name="service" value="'.$service.'">';
        echo '<button name="opd_med" class="btn btn-info btn-sm"> Create OPD MEDICAMENTS </button>';
    }
}

function create_opd_med($periode,$service)
{
    require 'connect.php';
    $per=$periode;
    if($service==1)
    $serv='opd';
    if($service==7)
    $serv='pcmi';

    $query = "DROP VIEW IF EXISTS `v.$serv.med`;
    CREATE 
    ALGORITHM = UNDEFINED 
    DEFINER = `root`@`localhost` 
    SQL SECURITY DEFINER
    VIEW `v.$serv.med` AS
    SELECT 
        `c`.`client_id` AS `client_id`,
        `o`.`order_id` AS `med_order_id`,
        `pr`.`description` AS `med_item`,
        `o`.`type` AS `med_type`,
        `o`.`quantity` AS `med_quantity`,
        `o`.`unityp` AS `med_u_p`,
        `o`.`insured` AS `insured`,
        `o`.`service` AS `service`,
        `o`.`period` AS `period`,
        `o`.`date` AS `date`
    FROM
        ((`v.$serv.clients.code` `c`
        JOIN `orders` `o` ON ((`c`.`client_id` = `o`.`client_id`)))
        JOIN `products` `pr` ON ((`pr`.`prod_id` = `o`.`item`)))
    WHERE
        ((`o`.`period` = '$per')
            AND (`o`.`item` = `pr`.`prod_id`)
            AND (`o`.`type` = 'med')) ORDER BY `date` ASC


    ";
    if ($conn->query($query)) {
        echo '<input type="hidden" name="periode" value="'.$periode.'">';
        echo '<input type="hidden" name="service" value="'.$service.'">';
        echo '<button name="opd_diag" class="btn btn-info btn-sm"> Create OPD DIAGNOSTIC </button>';
    }
}

function create_opd_diag($periode,$service,$diag)
{
    require 'connect.php';
    $per=$periode;
    echo $diag;
    if($service==1)
    $serv='opd';
    if($service==7)
    $serv='pcmi';

    $query = "DROP VIEW IF EXISTS `v.$serv.diag`;
    CREATE 
    ALGORITHM = UNDEFINED 
    DEFINER = `root`@`localhost` 
    SQL SECURITY DEFINER
    VIEW `v.$serv.diag` AS
    SELECT DISTINCT
        `dc`.`client_id` AS `client_id`,
        `dc`.`diag_id` AS `main_diag_id`,
        `dc`.`diag_id_sec` AS `sec_diag_id`,
        `d`.`english` AS `diagnostic`,
        `dc`.`ref` AS `ref`,
        `dc`.`date` AS `date`,
        DATE_FORMAT(`dc`.`date`, '%M-%Y') AS `period`,
        `dc`.`user` AS `user`
    FROM
        ((`v.$serv.clients.code` `c`
        JOIN `diag_client` `dc`)
        JOIN `diags` `d`)
    WHERE
        ((`c`.`client_id` = `dc`.`client_id`)
            AND (`dc`.`diag_id` = `d`.`id`)
            AND (NOT ((`dc`.`user` LIKE '%BABYL%')))
            AND (DATE_FORMAT(`dc`.`date`, '%M-%Y') = '$per')) ORDER BY `date` ASC

    ";
    if ($conn->query($query)) {
        echo '<input type="hidden" name="periode" value="'.$periode.'">';
        echo '<input type="hidden" name="service" value="'.$service.'">';
        echo '<button name="opd_hosp" class="btn btn-info btn-sm"> Create OPD HOSPITALISATION </button>';
    }
}

function create_opd_hosp($periode,$service)
{
    require 'connect.php';
    $per=$periode;
    if($service==1)
    $serv='opd';
    if($service==7)
    $serv='pcmi';

    $query = "DROP VIEW IF EXISTS `v.$serv.hosp`;
    CREATE 
    ALGORITHM = UNDEFINED 
    DEFINER = `root`@`localhost` 
    SQL SECURITY DEFINER
    VIEW `v.$serv.hosp` AS
    SELECT DISTINCT
        `o`.`order_id` AS `hosp_order_id`,
        `o`.`client_id` AS `client_id`,
        `a`.`act` AS `hosp_item`,
        `o`.`type` AS `hosp_type`,
        `o`.`quantity` AS `hosp_quantity`,
        `o`.`unityp` AS `hosp_u_p`,
        `h`.`entry_date` AS `entry_date`,
        `h`.`exit_date` AS `exit_date`,
        `o`.`insured` AS `insured`,
        `o`.`date` AS `date`,
        DATE_FORMAT(`o`.`date`, '%M-%Y') AS `period`,
        `o`.`user` AS `user`
    FROM
        (((`v.$serv.clients.code` `c`
        JOIN `orders` `o` ON ((`c`.`client_id` = `o`.`client_id`)))
        JOIN `acts` `a` ON ((`a`.`act_id` = `o`.`item`)))
        JOIN `hospital` `h` ON ((`c`.`client_id` = `h`.`client_id`)))
    WHERE
        ((`o`.`client_id` = `c`.`client_id`)
            AND (`o`.`item` = `a`.`act_id`)
            AND (`o`.`type` = 'hospitalisation')
            AND (`o`.`date` = `h`.`date`)
            AND (DATE_FORMAT(`o`.`date`, '%M-%Y') = '$per')) ORDER BY `date` ASC

    ";
    if ($conn->query($query)) {
        echo '<input type="hidden" name="periode" value="'.$periode.'">';
        echo '<input type="hidden" name="service" value="'.$service.'">';
        echo '<button name="opd_soins" class="btn btn-info btn-sm"> Create OPD SOINS </button>';
    }
}

function create_opd_soins($periode,$service)
{
    require 'connect.php';
    $per=$periode;
    if($service==1)
    $serv='opd';
    if($service==7)
    $serv='pcmi';

    $query = "DROP VIEW IF EXISTS `v.$serv.soins`;
    CREATE 
    ALGORITHM = UNDEFINED 
    DEFINER = `root`@`localhost` 
    SQL SECURITY DEFINER
    VIEW `v.$serv.soins` AS
    SELECT DISTINCT
        `o`.`order_id` AS `act_med_order_id`,
        `o`.`client_id` AS `client_id`,
        `a`.`act` AS `act_med_item`,
        `o`.`type` AS `act_med_type`,
        `o`.`quantity` AS `act_med_quantity`,
        `o`.`unityp` AS `act_med_u_p`,
        `o`.`insured` AS `insured`,
        `o`.`date` AS `date`,
        DATE_FORMAT(`o`.`date`, '%M-%Y') AS `period`,
        `o`.`user` AS `user`
    FROM
        ((`v.$serv.clients.code` `c`
        JOIN `orders` `o` ON ((`c`.`client_id` = `o`.`client_id`)))
        JOIN `acts` `a` ON ((`a`.`act_id` = `o`.`item`)))
    WHERE
        ((`o`.`client_id` = `c`.`client_id`)
            AND (`o`.`item` = `a`.`act_id`)
            AND (`o`.`type` = 'soins')
            AND (DATE_FORMAT(`o`.`date`, '%M-%Y') = '$per')) ORDER BY `date` ASC

    ";
    if ($conn->query($query)) {
        echo '<input type="hidden" name="periode" value="'.$periode.'">';
        echo '<input type="hidden" name="service" value="'.$service.'">';
        echo 'Now we have all VIEWS for OPD Service';
    }
}

// Drop

function drop_opd_views($periode,$service)
{
    require 'connect.php';
    if($service==1)
    $serv='opd';
    if($service==7)
    $serv='pcmi';

    $query = "DROP View IF EXISTS `v.$serv.clients.code`,`v.$serv.clients`,`v.$serv`,`v.$serv.labo`,`v.$serv.med`,`v.$serv.diag`,`v.$serv.hosp`,`v.$serv.soins`";

    if ($conn->query($query)) {

        echo'<button name="create_opd" class="btn btn-secondary btn-sm"> Create '.strtoupper('opd').' CODES</button>';
    }
}

// condition
function condition_opd($periode,$db,$service)
{
    $conn = mysqli_connect("localhost", "root", "raymond1", $db);

    // $periode.'--'.$service;
    // echo $db;
    if(isset($_POST['create_opd'])){
        $service=$_POST['service'];
        $periode=$_POST['periode'];
        clients_opd_code($periode,$service);     
    }elseif(isset($_POST['opd_clients'])){
        $service=$_POST['service'];
        $periode=$_POST['periode'];
        create_opd_clients($periode,$service);
    }elseif(isset($_POST['opd'])){
        $service=$_POST['service'];
        $periode=$_POST['periode'];
        create_opd($periode,$service,$db);
    }elseif(isset($_POST['opd_labo'])){
        $service=$_POST['service'];
        $periode=$_POST['periode'];
        create_opd_labo($periode,$service);
    }elseif(isset($_POST['opd_med'])){
        $service=$_POST['service'];
        $periode=$_POST['periode'];
        create_opd_med($periode,$service);
    }elseif(isset($_POST['opd_diag'])){
        $service=$_POST['service'];
        $periode=$_POST['periode'];
        $diag= $_POST['diag'];
        create_opd_diag($periode,$service,$diag);
    }elseif(isset($_POST['opd_hosp'])){
        $service=$_POST['service'];
        $periode=$_POST['periode'];
        create_opd_hosp($periode,$service);
    }elseif(isset($_POST['opd_soins'])){
        $service=$_POST['service'];
        $periode=$_POST['periode'];
        create_opd_soins($periode,$service);
    }elseif(isset($_POST['drop_opd'])){
        drop_opd_views($periode,$service);
    }else{
        echo '<input type="hidden" name="periode" value="'.$periode.'">';
        echo '<input type="hidden" name="service" value="'.$service.'">';
        echo'<button name="create_opd" class="btn btn-secondary btn-sm"> Create OPD CODES</button>';
        echo'<button name="drop_opd" class="btn btn-danger ml-4 btn-sm"> Drop All '.strtoupper('opd').' Views</button>';
    }

}
