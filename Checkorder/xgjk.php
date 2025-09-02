<?php  
function xgmm($oid,$xgmm){
	global $DB;
	global $wk;
	$d = $DB->get_row("select * from qingka_wangke_order where oid='{$oid}' ");
	$b = $DB->get_row("select hid,yid,user from qingka_wangke_order where oid='{$oid}' ");
	$hid = $b["hid"];
	$yid = $b["yid"];
	$user = $b["user"];
	$a = $DB->get_row("select * from qingka_wangke_huoyuan where hid='{$hid}' ");
	$type = $a["pt"];
	$cookie = $a["cookie"];
	$token = $a["token"];
	$ip = $a["ip"];
	$cid = $d["cid"];
	$school = $d["school"];
	$user = $d["user"];
	$pass = $d["pass"];
	$kcid = $d["kcid"];
	$kcname = $d["kcname"];
	$noun = $d["noun"];
	$miaoshua = $d["miaoshua"];


	// Benz改密码
	if ($type == "benz") {
		$data = array("token" => $token, "oid" => $yid, "new_pass" => $xgmm);
		$benz_rl = $a["url"];
		$benz_url = "$benz_rl/api/xgmm";
		$result = get_url($benz_url, $data);
		$result = json_decode($result, true);
		return $result;
	} 
	else {
		$b = array("code" => -1, "msg" => "接口异常，请联系管理员");
	}
}


?>