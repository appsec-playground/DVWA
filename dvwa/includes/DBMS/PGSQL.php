<?php

/*

This file contains all of the code to setup the initial PostgreSQL database. (setup.php)

*/

// Connect to server
$server_conn = @pg_connect("host={$_DVWA[ 'db_server' ]} port={$_DVWA[ 'db_port' ]} user={$_DVWA[ 'db_user' ]} password={$_DVWA[ 'db_password' ]}");
if( !$server_conn ) {
	dvwaMessagePush( "Could not connect to the database.<br/>Please check the config file." );
	dvwaPageReload();
}

// Validate the configured database name. PostgreSQL does not allow DDL
// statements such as CREATE/DROP DATABASE to be parameterized, so the only
// safe way to inject the identifier is to constrain it to a known-safe
// character set. This prevents SQL injection through the $_DVWA config /
// DB_DATABASE environment variable. Identifiers in PostgreSQL must start
// with a letter or underscore and contain only letters, digits or
// underscores.
$db_database_raw = $_DVWA[ 'db_database' ];
if( !is_string( $db_database_raw ) || !preg_match( '/^[A-Za-z_][A-Za-z0-9_]{0,62}$/', $db_database_raw ) ) {
	dvwaMessagePush( "The configured database name is not a valid PostgreSQL identifier.<br/>Please check the config file." );
	dvwaPageReload();
}
// Additionally quote the identifier so it is always treated as an identifier
// even if the validation regex is later relaxed.
$db_database_ident = pg_escape_identifier( $server_conn, $db_database_raw );

// Create database
$drop_db = "DROP DATABASE IF EXISTS {$db_database_ident};";

if( !@pg_query( $server_conn, $drop_db ) ) {
	dvwaMessagePush( "Could not drop existing database<br />SQL: " . pg_last_error() );
	dvwaPageReload();
}

$create_db = "CREATE DATABASE {$db_database_ident};";

if( !@pg_query( $server_conn, $create_db ) ) {
	dvwaMessagePush( "Could not create database<br />SQL: " . pg_last_error() );
	dvwaPageReload();
}

dvwaMessagePush( "Database has been created." );


// Connect to server AND connect to the database
$dbconn = @pg_connect("host={$_DVWA[ 'db_server' ]} port={$_DVWA[ 'db_port' ]} dbname={$_DVWA[ 'db_database' ]} user={$_DVWA[ 'db_user' ]} password={$_DVWA[ 'db_password' ]}");


// Create table 'users'

$drop_table = "DROP TABLE IF EXISTS users;";

if( !pg_query( $dbconn, $drop_table ) ) {
	dvwaMessagePush( "Could not drop existing users table<br />SQL: " . pg_last_error() );
	dvwaPageReload();
}

$create_tb = "CREATE TABLE users (user_id integer UNIQUE, first_name text, last_name text, username text, password text, avatar text, PRIMARY KEY (user_id));";

if( !pg_query( $dbconn, $create_tb ) ) {
	dvwaMessagePush( "Table could not be created<br />SQL: " . pg_last_error() );
	dvwaPageReload();
}

dvwaMessagePush( "'users' table was created." );

// Get the base directory for the avatar media...
$baseUrl = 'http://'.$_SERVER[ 'SERVER_NAME' ].$_SERVER[ 'PHP_SELF' ];
$stripPos = strpos( $baseUrl, 'dvwa/setup.php' );
$baseUrl = substr( $baseUrl, 0, $stripPos ).'dvwa/hackable/users/';

// Use a parameterized query for the INSERT so that the avatar URL (which is
// derived from $_SERVER['SERVER_NAME'] / $_SERVER['PHP_SELF'] and therefore
// attacker-influenceable via the Host header) cannot be used to inject SQL.
$insert = "INSERT INTO users (user_id, first_name, last_name, username, password, avatar) VALUES "
	. "($1, $2, $3, $4, MD5($5), $6), "
	. "($7, $8, $9, $10, MD5($11), $12), "
	. "($13, $14, $15, $16, MD5($17), $18), "
	. "($19, $20, $21, $22, MD5($23), $24), "
	. "($25, $26, $27, $28, MD5($29), $30);";

$insert_params = array(
	'1', 'admin',  'admin',   'admin',   'password', $baseUrl.'admin.jpg',
	'2', 'Gordon', 'Brown',   'gordonb', 'abc123',   $baseUrl.'gordonb.jpg',
	'3', 'Hack',   'Me',      '1337',    'charley',  $baseUrl.'1337.jpg',
	'4', 'Pablo',  'Picasso', 'pablo',   'letmein',  $baseUrl.'pablo.jpg',
	'5', 'bob',    'smith',   'smithy',  'password', $baseUrl.'smithy.jpg',
);

if( !pg_query_params( $dbconn, $insert, $insert_params ) ) {
	dvwaMessagePush( "Data could not be inserted into 'users' table<br />SQL: " . pg_last_error() );
	dvwaPageReload();
}

dvwaMessagePush( "Data inserted into 'users' table." );

// Create guestbook table

$drop_table = "DROP table IF EXISTS guestbook;";

if( !@pg_query( $dbconn, $drop_table ) ) {
	dvwaMessagePush( "Could not drop existing users table<br />SQL: " . pg_last_error() );
	dvwaPageReload();
}

$create_tb_guestbook = "CREATE TABLE guestbook (comment text, name text, comment_id SERIAL PRIMARY KEY);";

if( !pg_query( $dbconn, $create_tb_guestbook ) ) {
	dvwaMessagePush( "guestbook table could not be created<br />SQL: " . pg_last_error() );
	dvwaPageReload();
}

dvwaMessagePush( "'guestbook' table was created." );

// Insert data into 'guestbook'
$insert = "INSERT INTO guestbook (comment, name) VALUES('This is a test comment.','admin')";

if( !pg_query( $dbconn, $insert ) ) {
	dvwaMessagePush( "Data could not be inserted into 'guestbook' table<br />SQL: " . pg_last_error() );
	dvwaPageReload();
}
dvwaMessagePush( "Data inserted into 'guestbook' table." );

dvwaMessagePush( "Setup successful!" );
dvwaPageReload();

pg_close($dbconn);

?>
