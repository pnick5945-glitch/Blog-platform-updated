<?php
require_once "includes/functions.php";

// Clear all session data and give the visitor a brand-new session ID
$_SESSION = [];
session_regenerate_id(true);

flash("You have been logged out. See you soon!");

header("Location: index.php");
exit;
