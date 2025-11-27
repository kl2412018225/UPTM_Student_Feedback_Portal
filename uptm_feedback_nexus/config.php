<?php
define('DB_SERVER', 'localhost'); 
define('DB_USERNAME', 'root');
define('DB_PASSWORD', 'Jamilah123#'); 
define('DB_NAME', 'UPTM_nexus_feedback_2025'); 

define('ADMIN_USER', 'admin_uptm'); 
define('ADMIN_PASS', 'Feedback@UPTM'); 

$conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);

if($conn->connect_error){
    die("<h1>❌ CRITICAL CONNECTION FAILED!</h1>" . 
        "<p>Error: " . $conn->connect_error . "</p>" .
        "<p>Troubleshooting: Check XAMPP and verify <code>DB_PASSWORD</code> in this file.</p>"
    );
}
?>