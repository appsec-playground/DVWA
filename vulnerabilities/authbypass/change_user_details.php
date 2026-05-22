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

// Validate the expected shape of the payload before touching the database.
if ( !isset( $data->id ) || !is_numeric( $data->id )
	|| !isset( $data->first_name ) || !is_string( $data->first_name )
	|| !isset( $data->surname ) || !is_string( $data->surname ) ) {
	$result = array (
						"result" => "fail",
						"error" => 'Invalid format, expecting "{id: {user ID}, first_name: "{first name}", surname: "{surname}"}'
					);
	echo json_encode( $result );
	exit;
}

// Use a PDO prepared statement so that user-supplied values are bound as
// parameters and can never be interpreted as SQL — preventing SQL injection.
global $db;
try {
	$stmt = $db->prepare( 'UPDATE users SET first_name = :first_name, last_name = :surname WHERE user_id = :id' );
	$stmt->bindValue( ':first_name', $data->first_name, PDO::PARAM_STR );
	$stmt->bindValue( ':surname',    $data->surname,    PDO::PARAM_STR );
	$stmt->bindValue( ':id',         (int)$data->id,    PDO::PARAM_INT );
	$stmt->execute();
} catch ( PDOException $e ) {
	echo '<pre>' . htmlspecialchars( $e->getMessage() ) . '</pre>';
	exit;
}

print json_encode (array ("result" => "ok"));
exit;
?>
