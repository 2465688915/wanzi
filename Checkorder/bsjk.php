<?php  
function budanWk($oid){
	global $DB;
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

    if ($type == "29") {
        $data = array("uid" => $a["user"], "key" => $a["pass"], "id" => $yid);
        $ace_rl = $a["url"];
        $ace_url = "$ace_rl/api.php?act=budan";
        $result = get_url($ace_url, $data);
        $result = json_decode($result, true);
        return $result;
    }
	else if ($type == "wanzi") {
        $data = array("token" => $token, "id" => $yid);
        $wanzi_url = $a["url"]."/api.php?act=budan";
        $result = get_url($wanzi_url, $data);
        $result = json_decode($result, true);
        return $result;
    }
    else if ($type == "benz") {
        $data = array("token" => $token, "id" => $yid);
        $benz_rl = $a["url"];
        $benz_url = "$benz_rl/api/reset";
        $result = get_url($benz_url, $data);
        $result = json_decode($result, true);
        return $result;
    }
    else if ($type == "hzw") {
      $data = array("uid" => $a["user"], "key" => $a["pass"], "id" => $yid);
      $eq_rl = $a["url"];
      $eq_url = "$eq_rl/api.php?act=budan";
      $result = get_url($eq_url, $data);
      $result = json_decode($result, true);
      return $result;
    }

}

?>