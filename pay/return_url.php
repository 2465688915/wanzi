<?php
/* * 
 * 功能：彩虹易支付页面跳转同步通知页面
 * 说明：
 * 以下代码只是为了方便商户测试而提供的样例代码，商户可以根据自己网站的需要，按照技术文档编写,并非一定要使用该代码。
 */

 require_once("../confing/common.php");
 require_once("lib/EpayCore.class.php");
?>
<!DOCTYPE HTML>
<html>
	<head>
	<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
	<title>支付返回页面</title>
	<style>
		body {
			font-family: Arial, sans-serif;
			background-color: #f4f4f4;
			text-align: center;
			padding: 50px;
		}
		.success-message {
			background-color: #dff0d8;
			color: #3c763d;
			border: 1px solid #d6e9c6;
			padding: 20px;
			border-radius: 5px;
			display: inline-block;
		}
		.redirect-message {
			margin-top: 20px;
			color: #555;
		}
	</style>
	</head>
	<body>
<?php
//计算得出通知验证结果
$epay = new EpayCore($epay_config);
$verify_result = $epay->verifyReturn();

if($verify_result) {//验证成功

	//商户订单号
	$out_trade_no = $_GET['out_trade_no'];

	// 检查订单是否已经处理过
	$order_check = $DB->get_row("SELECT status FROM qingka_wangke_pay WHERE out_trade_no='$out_trade_no'");
	if ($order_check && $order_check['status'] == 1) {
		// 订单已处理，只提示成功并跳转，不更新余额
		echo "<div class='success-message'><h3>支付成功，订单号：$out_trade_no</h3></div>";
		echo "<div class='redirect-message'>3秒后将自动跳转到首页...</div>";
		echo "<script>setTimeout(function(){window.location.href='/index/pay.php';}, 3000);</script>";
		exit; // 结束脚本执行
	}

	//支付宝交易号
	$trade_no = $_GET['trade_no'];

	//交易状态
	$trade_status = $_GET['trade_status'];

	//支付方式
	$type = $_GET['type'];

	// 支付金额
	$money = floatval($_GET['money']);

	// 计算最终到账金额
	$total_amount = calculateBonus($money, $conf['recharge_rules']); // 直接使用 calculateBonus 的返回值

	if ($_GET['trade_status'] == 'TRADE_SUCCESS') {
		// 更新支付订单状态
		$DB->query("UPDATE qingka_wangke_pay SET 
			status = 1,
			trade_no = '$trade_no',
			endtime = NOW()
			WHERE out_trade_no = '$out_trade_no'");

		// 获取订单信息并更新用户余额
		$order = $DB->get_row("SELECT uid FROM qingka_wangke_pay WHERE out_trade_no='$out_trade_no'");
		if ($order) {
			$uid = $order['uid'];
			$DB->query("UPDATE qingka_wangke_user SET money = money + '$total_amount',zcz = zcz + '$total_amount' WHERE uid='$uid'");
			// 记录充值日志
			wlog($uid, "在线充值", "使用支付方式支付{$money}元，实际到账{$total_amount}元", +$total_amount);
		}

		echo "<div class='success-message'><h3>支付成功，订单号：$out_trade_no</h3></div>";
		echo "<div class='redirect-message'>3秒后将自动跳转到首页...</div>";
		echo "<script>setTimeout(function(){window.location.href='/index/pay.php';}, 3000);</script>";
	} else {
		echo "trade_status=".$_GET['trade_status'];
	}
} else {
	//验证失败
	echo "<h3>验证失败</h3>";
}
?>
	</body>
</html>