<?php
		include('../link.php');
		$date=$_GET['date'];
        $facyear=date('Y',strtotime($date));		
        $facmonth=date('F',strtotime($date));
		$facmonth =mb_substr($facmonth, 0, 3);		
		switch ($facmonth)
			{
				case "Jan":
					$facmonth="Janvier";
					break;
				case "Feb":
					$facmonth="Fevrier";
					break;
				case "Mar":
					$facmonth="Mars";
					break;
					
				case "Apr":
					$facmonth="Avril";
					break;
				case "May":
					$facmonth="Mai";
					break;
				case "Jun":
					$facmonth="Juin";
					break;
				case "Jul":
					$facmonth="Juillet";
					break;
				case "Aug":
					$facmonth="Août";
					break;
				case "Sep":
					$facmonth="Septembre";
					break;
				case "Oct":
					$facmonth="Octobre";
					break;
				case "Nov":
					$facmonth="Novembre";
					break;
				case "Dec":
					$facmonth="Decembre";
					break;
									
				default:
					// echo "HITAMO NEZA UKWEZI";
			}
	?>