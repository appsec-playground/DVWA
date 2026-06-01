<?php

/*

This file contains all of the code to setup the initial PostgreSQL database. (setup.php)

*/

// Connect to server
if( !@pg_connect("host={$_DVWA[ 'db_server' ]} port={$_DVWA[ 'db_port' ]} user={$_DVWA[ 'db_user' ]} password={$_DVWA[ 'db_password' ]}") ) {
	dvwaMessagePush( "Could not connect to the database.<br/>Please check the config file." );
	dvwaPageReload();
}

// PostgreSQL identifiers (database names, table names, etc.) cannot be passed
// as bound parameters to pg_query_params(). Restrict the configured database
// name to a safe identifier pattern so it can be interpolated into DDL
// statements without enabling SQL injection through the config file.
$db_database = $_DVWA[ 'db_database' ];
if( !preg_match( '/^[A-Za-z_][A-Za-z0-9_]*$/', $db_database ) ) {
	dvwaMessagePush( "Configured database name is not a valid identifier. Please update the config file." );
	dvwaPageReload();
}

// Create database
$drop_db = "DROP DATABASE IF EXISTS \"{$db_database}\";";

if( !@pg_query($drop_db) ) {
	dvwaMessagePush( "Could not drop existing database<br />SQL: " . pg_last_error() );
	dvwaPageReload();
}

$create_db = "CREATE DATABASE \"{$db_database}\";";

if( !@pg_query ( $create_db ) ) {
	dvwaMessagePush( "Could not create database<br />SQL: " . pg_last_error() );
	dvwaPageReload();
}

dvwaMessagePush( "Database has been created." );


// Connect to server AND connect to the database
$dbconn = @pg_connect("host={$_DVWA[ 'db_server' ]} port={$_DVWA[ 'db_port' ]} dbname={$db_database} user={$_DVWA[ 'db_user' ]} password={$_DVWA[ 'db_password' ]}");


// Create table 'users'

$drop_table = "DROP TABLE IF EXISTS users;";

if( !pg_query($drop_table) ) {
	dvwaMessagePush( "Could not drop existing users table<br />SQL: " . pg_last_error() );
	dvwaPageReload();
}

$create_tb = "CREATE TABLE users (user_id integer UNIQUE, first_name text, last_name text, username text, password text, avatar text, PRIMARY KEY (user_id));";

if( !pg_query( $create_tb ) ) {
	dvwaMessagePush( "Table could not be created<br />SQL: " . pg_last_error() );
	dvwaPageReload();
}

dvwaMessagePush( "'users' table was created." );

// Get the base directory for the avatar media...
$baseUrl = 'http://'.$_SERVER[ 'SERVER_NAME' ].$_SERVER[ 'PHP_SELF' ];
$stripPos = strpos( $baseUrl, 'dvwa/setup.php' );
$baseUrl = substr( $baseUrl, 0, $stripPos ).'dvwa/hackable/users/';

// $baseUrl is derived from $_SERVER values that can be influenced by the HTTP
// request (notably PHP_SELF and the Host header that backs SERVER_NAME).
// Build the avatar URLs as bound parameters via pg_query_params() so they are
// always treated as data, not as SQL.
$insert = "INSERT INTO users (user_id, first_name, last_name, username, password, avatar) VALUES
	(1, 'admin',  'admin',   'admin',   MD5('password'), \$1),
	(2, 'Gordon', 'Brown',   'gordonb', MD5('abc123'),   \$2),
	(3, 'Hack',   'Me',      '1337',    MD5('charley'),  \$3),
	(4, 'Pablo',  'Picasso', 'pablo',   MD5('letmein'),  \$4),
	(5, 'bob',    'smith',   'smithy',  MD5('password'), \$5);";
$insert_params = array(
	$baseUrl . 'admin.jpg',
	$baseUrl . 'gordonb.jpg',
	$baseUrl . '1337.jpg',
	$baseUrl . 'pablo.jpg',
	$baseUrl . 'smithy.jpg',
);
if( !pg_query_params( $insert, $insert_params ) ) {
	dvwaMessagePush( "Data could not be inserted into 'users' table<br />SQL: " . pg_last_error() );
	dvwaPageReload();
}

dvwaMessagePush( "Data inserted into 'users' table." );

// Create guestbook table

$drop_table = "DROP table IF EXISTS guestbook;";

if( !@pg_query($drop_table) ) {
	dvwaMessagePush( "Could not drop existing users table<br />SQL: " . pg_last_error() );
	dvwaPageReload();
}

$create_tb_guestbook = "CREATE TABLE guestbook (comment text, name text, comment_id SERIAL PRIMARY KEY);";

if( !pg_query( $create_tb_guestbook ) ) {
	dvwaMessagePush( "guestbook table could not be created<br />SQL: " . pg_last_error() );
	dvwaPageReload();
}

dvwaMessagePush( "'guestbook' table was created." );

// Insert data into 'guestbook'
$insert = "INSERT INTO guestbook (comment, name) VALUES('This is a test comment.','admin')";

if( !pg_query( $insert ) ) {
	dvwaMessagePush( "Data could not be inserted into 'guestbook' table<br />SQL: " . pg_last_error() );
	dvwaPageReload();
}
dvwaMessagePush( "Data inserted into 'guestbook' table." );

dvwaMessagePush( "Setup successful!" );
dvwaPageReload();

pg_close($dbconn);

?>
