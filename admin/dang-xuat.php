<?php
// Đăng xuất quản trị (không ảnh hưởng phiên mua hàng của khách)
session_start();
unset($_SESSION['admin']);
session_regenerate_id(true);
header('Location: dang-nhap.php');
exit;
