<?php
require 'config.php';
session_unset();
session_destroy();

session_start();
set_flash('info', 'You have been logged out safely.');
header("Location: login.php");
exit;