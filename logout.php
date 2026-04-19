<?php
session_start();
require_once 'config/database.php';

// Log the logout if user is logged in
if (isset($_SESSION['user_id'])) {
    try {
        $database = new Database();
        $db = $database->getConnection();
        
        $audit_sql = "INSERT INTO audit_log (user_id, action, description, ip_address, user_agent) 
                     VALUES (:user_id, 'logout', 'User logged out', :ip_address, :user_agent)";
        
        $audit_stmt = $db->prepare($audit_sql);
        $audit_stmt->bindParam(':user_id', $_SESSION['user_id']);
        $audit_stmt->bindParam(':ip_address', $_SERVER['REMOTE_ADDR']);
        $audit_stmt->bindParam(':user_agent', $_SERVER['HTTP_USER_AGENT']);
        $audit_stmt->execute();
        
        // Clear session token from database if exists
        if (isset($_COOKIE['remember_token'])) {
            $session_sql = "UPDATE user_sessions SET is_active = 0 WHERE session_token = :session_token";
            $session_stmt = $db->prepare($session_sql);
            $session_stmt->bindParam(':session_token', $_COOKIE['remember_token']);
            $session_stmt->execute();
            
            // Clear remember cookie
            setcookie('remember_token', '', time() - 3600, '/', '', true, true);
        }
    } catch(PDOException $exception) {
        // Log error but don't show to user
    }
}

// Destroy all session data
session_destroy();

// Redirect to login page
header('Location: login.php');
exit();
?>
