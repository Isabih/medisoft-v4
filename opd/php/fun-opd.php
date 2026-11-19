<?php
/**
 * "Was here N days ago" - the gap between the visit on screen and the one
 * before it.
 *
 * FIXED: this used to read MAX(date) from clientts with no date filter, so it
 * matched the very visit being consulted and the line always said
 * "Was here 0 days ago". The previous visit has to be strictly earlier than
 * the current one.
 *
 * The comparison point is the visit on screen (?date=), not CURDATE(), so
 * opening an older consultation shows the gap as it was at the time rather
 * than counting forward to today. It falls back to today when no date is
 * given, which is the normal case and reads the same.
 *
 * Both values are bound, not interpolated - client_id comes straight off the
 * query string.
 */
function was_here()
{
	global $link; // use the existing mysqli connection

	$code = $_GET['client_id'] ?? null;
	if (!$code) {
		echo "";
		return;
	}

	$reference = $_GET['date'] ?? null;
	if (!$reference || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $reference)) {
		$reference = date('Y-m-d');
	}

	$sql = "SELECT MAX(date) AS last_visit
	        FROM clientts
	        WHERE client_id = ?
	          AND date < ?";

	$stmt = mysqli_prepare($link, $sql);
	if (!$stmt) {
		echo "";
		return;
	}

	mysqli_stmt_bind_param($stmt, 'ss', $code, $reference);
	mysqli_stmt_execute($stmt);
	$result = mysqli_stmt_get_result($stmt);
	$row = $result ? mysqli_fetch_assoc($result) : null;
	mysqli_stmt_close($stmt);

	if (empty($row['last_visit'])) {
		// No earlier visit on record - say so, rather than inventing a number.
		echo "First visit";
		return;
	}

	$last = new DateTime($row['last_visit']);
	$ref  = new DateTime($reference);
	$days = (int) $last->diff($ref)->days;

	if ($days <= 0) {
		echo "Was here earlier today";
	} elseif ($days === 1) {
		echo "Was here 1 day ago";
	} else {
		echo "Was here $days days ago";
	}
}


function check_box($link, $checked, $disabled, $code, $date, $service)
{
	if (isset($code)) {
		// include(__DIR__ . '/../link.php');
		echo '<input type="checkbox" id="pcm' . $checked . '" name="pcmi' . $checked . '" value="' . $checked . '" onclick="checkthis(this.type,' . date('Ymd', strtotime($date)) . ',this.value,this.name,' . $code . ',false,' . $service . ')"';
		$date = date('Y-m-d', strtotime($date)); // Convert to correct format

		$select = "SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id=$checked AND service=$service";
		$retval_select = mysqli_query($link, $select);
		if ($retval_select = mysqli_num_rows($retval_select) > 0) {
			echo 'checked';
		}
		echo '>';
	}
}

function input_box($link, $ind_id, $code, $date, $width, $service)
{
	if (!isset($code)) return;

	$date = date('Y-m-d', strtotime($date)); // Correct date format
	$value = '';
	$readonly = '';
	$warning = '';

	// Get value from database
	$select = "SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id=$ind_id AND service=$service";
	$result = mysqli_query($link, $select);
	if ($result && mysqli_num_rows($result) > 0) {
		$row = mysqli_fetch_array($result, MYSQLI_ASSOC);
		$value = $row['value'];
	}

	// BMI is auto-calculated, make it read-only
	if ($ind_id == 46) {
		$readonly = 'readonly style="background-color:#f2f2f2;border:1px dashed #aaa;"';
	}

	// Check for error passed via GET
	if (isset($_GET['error_id']) && $_GET['error_id'] == $ind_id && isset($_GET['error_msg'])) {
		$warning = '<br><span style="color:red;font-size:12px;">' . htmlspecialchars($_GET['error_msg']) . '</span>';
	}

	// Output input box
	echo '<input type="text" style="width:' . $width . 'px;padding:2px;border-radius:5px;border:1px solid #92f;" size="1" id="pcm' . $ind_id . '" name="' . $ind_id . '" 
        onchange="checkthis(this.type,' . date('Ymd', strtotime($date)) . ',this.value,this.name,' . $code . ',false,' . $service . ')" 
        value="' . $value . '" ' . $readonly . ' />';

	// Output warning if exists
	echo $warning;
}

function input_box_depistage($link, $ind_id, $code, $date, $width, $service)
{
	if (isset($code)) {
		// include(__DIR__ . '/../link.php');
		echo ' <input type="text" style="width:' . $width . 'px;padding:2px;border-radius:5px;border:1px solid #92f;" size="1" id="pcm' . $ind_id . '" name="' . $ind_id . '" 
                onchange="checkthis(this.type,' . date('Ymd', strtotime($date)) . ' ,this.value,this.name,' . $code . ',true,' . $service . ')"';
		$date = date('Y-m-d', strtotime($date)); // Convert to correct format

		$select = "SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id=$ind_id AND service=$service";
		$retval_select = mysqli_query($link, $select);
		if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
			while ($rowselect = mysqli_fetch_array($retval_select, MYSQLI_ASSOC)) {
				echo 'value="' . $rowselect['comment'] . '"';
			}
		}
		echo '/>';
	}
}

function plaintes($link, $date, $code, $ind_id, $service)
{
	// include(__DIR__ . '/../link.php');

	echo ' <textarea class="form-control h4" style="padding:6px;border-radius:5px;border:1px solid #92f;" col="20" rows="1" id="pcm' . $ind_id . '" name="' . $ind_id . '" value="' . $ind_id . '" placeholder="Plaintes....." onchange="checkthis(this.type,' . date('Ymd', strtotime($date)) . ',this.value,this.name,' . $code . ',true,' . $service . ')">';
	$select = "SELECT comment FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id=$ind_id AND service=$service";
	$retval_select = mysqli_query($link, $select);
	if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
		while ($rowselect = mysqli_fetch_array($retval_select, MYSQLI_ASSOC)) {
			echo $rowselect['comment'];
		}
	}
	echo '</textarea>';
}
function doctor($link)
{
	if (isset($_POST["noted"])) {
		// Retrieve data from the form
		$client_id = mysqli_real_escape_string($link, $_POST['client_id']); // Sanitize input
		$doctor_id = mysqli_real_escape_string($link, $_POST['doctor_id']);
		$note = mysqli_real_escape_string($link, $_POST['note']);
		$date_note = mysqli_real_escape_string($link, $_POST['date']);
		$sql = "INSERT INTO doctors_notes (client_id, doctor_id, note, date) VALUES ('$client_id', '$doctor_id', '$note', '$date_note')";

		try {
			$result = mysqli_query($link, $sql);
			if (!$result) {
				throw new Exception(mysqli_error($link));
			}
		} catch (Exception $e) {
			echo "Error: " . $e->getMessage();
		}
	}
	if (isset($_POST['note_id'])) {
		$id = $_POST['note_id'];
		mysqli_query($link, "DELETE FROM doctors_notes WHERE id=$id ");
	}
}
