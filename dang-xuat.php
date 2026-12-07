<?php
// Đăng xuất tài khoản khách (không ảnh hưởng phiên quản trị)
session_start();
unset($_SESSION['user'], $_SESSION['cart'], $_SESSION['coupon'], $_SESSION['so_sanh']);
header('Location: index.php');
exit;
