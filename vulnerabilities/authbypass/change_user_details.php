<?php
define( 'DVWA_WEB_PAGE_TO_ROOT', '../../' );
require_once DVWA_WEB_PAGE_TO_ROOT . 'dvwa/includes/dvwaPage.inc.php';

dvwaDatabaseConnect();

/*
On impossible only the admin is allowed to retrieve the data.
*/

if (dvwaSecurityLevelGet() == "impossible" && dvwaCurrentUser() != "admin") {
	print json_encode (array ("result" => "fail", "error" => "Access denied"));
	exit;
}

if ($_SERVER['REQUEST_METHOD'] != "POST") {
	$result = array (
						"result" => "fail",
						"error" => "Only POST requests are accepted"
					);
	echo json_encode($result);
	exit;
}

try {
	$json = file_get_contents('php://input');
	$data = json_decode($json);
	if (is_null ($data)) {
		$result = array (
							"result" => "fail",
							"error" => 'Invalid format, expecting "{id: {user ID}, first_name: "{first name}", surname: "{surname}"}'

						);
		echo json_encode($result);
		exit;
	}
} catch (Exception $e) {
	$result = array (
						"result" => "fail",
						"error" => 'Invalid format, expecting \"{id: {user ID}, first_name: "{first name}", surname: "{surname}\"}'

					);
	echo json_encode($result);
	exit;
}

// Use a PDO prepared statement so the user-controlled JSON fields are sent
// as bound parameters rather than concatenated into the SQL string. This
// prevents SQL injection via $data->first_name, $data->surname, and $data->id.
global $db;

try {
	$first_name = isset($data->first_name) ? (string)$data->first_name : '';
	$surname    = isset($data->surname)    ? (string)$data->surname    : '';
	$user_id    = isset($data->id)         ? (int)$data->id            : 0;

	$stmt = $db->prepare( 'UPDATE users SET first_name = :first_name, last_name = :surname WHERE user_id = :id' );
	$stmt->bindParam( ':first_name', $first_name, PDO::PARAM_STR );
	$stmt->bindParam( ':surname',    $surname,    PDO::PARAM_STR );
	$stmt->bindParam( ':id',         $user_id,    PDO::PARAM_INT );
	$stmt->execute();
} catch (Exception $e) {
	$result = array (
						"result" => "fail",
						"error"  => "Database error"
					);
	echo json_encode($result);
	exit;
}

print json_encode (array ("result" => "ok"));
exit;
?>
