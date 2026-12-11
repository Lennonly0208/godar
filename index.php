<?php
session_start();
if (isset($_SESSION['user_id'])) {
    header('Location: data_user.php?tab=dashboard');
} else {
    header('Location: login/index.php');
}
exit;
