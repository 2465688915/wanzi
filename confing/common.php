<?php
// 1. 基础配置
error_reporting(0);                          // 关闭错误报告
define('IN_CRONLITE', true);                // 定义系统常量
define('ROOT', dirname(__FILE__).'/');      // 定义根目录路径
define('XX_ROOT', dirname(ROOT).'/');       // 定义上级目录路径
define('SYS_KEY', "wanzi");               // 定义系统密钥

// 2. 时间设置
date_default_timezone_set("PRC");           // 设置时区为中国
$date = date("Y-m-d H:i:s");               // 当前完整时间
$jtdate = date("Y-m-d");                   // 今天日期
$ztdate = date("Y-m-d",strtotime("-1 day")); // 昨天日期

// 3. 会话管理
session_start();                            // 启动会话

// 4. 安全防护
// 加载360网站卫士(如果存在)
if(is_file(ROOT.'360safe/360webscan.php')){
    require_once(ROOT.'360safe/360webscan.php');
}

// 5. 配置文件加载
require ROOT.'config.php';                  // 加载主配置
include ROOT."../Checkorder/configuration.php"; // 加载订单检查配置

// 6. 站点URL处理
$scriptpath = str_replace('\\','/',$_SERVER['SCRIPT_NAME']);
$sitepath = substr($scriptpath, 0, strrpos($scriptpath, '/'));
$siteurl = ($_SERVER['SERVER_PORT'] == '443' ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].$sitepath.'/';

// 7. 数据库连接
$DB = new DB($host,$user,$pwd,$dbname,$port);

// 8. 系统配置加载
$sql1 = $DB->query("SELECT * FROM `qingka_wangke_config`");
while($row = $DB->fetch($sql1)){
    $conf[$row['v']] = $row['k'];
}
$epay_config['apiurl'] = $conf['epay_api'];
$epay_config['pid']	= $conf['epay_pid'];
$epay_config['key']	= $conf['epay_key'];


// 计算赠送金额的函数
function calculateBonus($amount, $recharge_rules) {
	$rules = json_decode($recharge_rules, true);
	if (!$rules) return 0; // 如果没有规则，返回0
	
	// 按充值金额从大到小排序规则
	usort($rules, function($a, $b) {
		return floatval($b['amount']) - floatval($a['amount']);
	});
	
	// 查找适用的规则
	foreach ($rules as $rule) {
		if ($amount >= floatval($rule['amount'])) {
			// 直接返回充值金额乘以赠送比例
			return $amount * floatval($rule['rate']); // 计算赠送金额
		}
	}
	
	return $amount; // 如果没有匹配的规则，返回0
}

// 9. 用户登录状态检查
$password_hash = '!@#%!s?';// 密码加密盐值
if(isset($_COOKIE["admin_token"])) {
    $token = authcode(daddslashes($_COOKIE['admin_token']), 'DECODE', SYS_KEY);
    list($user, $sid) = explode("\t", $token);
    $user = daddslashes($DB->escape($user));
    $udata = $DB->get_row("SELECT * FROM qingka_wangke_user WHERE user='$user' limit 1");
    $session = md5($udata['user'].$udata['pass'].$password_hash);
    
    if($session == $sid) {
        // 更新用户最后活动时间和IP
        $DB->query("UPDATE qingka_wangke_user SET endtime='$date',ip='$clientip' WHERE user = '$user'");
        $islogin = 1;
        $userrow = $DB->get_row("SELECT * FROM qingka_wangke_user WHERE user='$user' limit 1");
        // 检查账号状态
        if($udata['active'] == 0){
            @header('Content-Type: text/html; charset=UTF-8');
            exit('您的账号已被封禁！');
        }
    }
}

?>