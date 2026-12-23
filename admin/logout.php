<?php require '../includes/auth.php';requireAdmin(true);audit((int)$_SESSION['admin_id'],'Logout','admin',(int)$_SESSION['admin_id']);session_unset();session_destroy();redirect('admin/login.php');
