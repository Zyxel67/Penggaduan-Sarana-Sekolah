<?php
include 'config.php';
include 'auth.php';

session_destroy();
header("Location: login.php");
exit();