<?php
// 检查是否已安装
if (!file_exists(__DIR__ . '/install.lock') && !preg_match('/install\.php$/', $_SERVER['PHP_SELF'])) {
    header('Location: /install.php');
    exit;
}

// 原有的重定向逻辑
?>
<script>
    window.location.href='/index/index';
</script>