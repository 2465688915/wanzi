<?php  

function wkname()
{
	$data = array(
	    "benz" => "benz",
	    "wanzi" => "wanzi",
	    "29" => "29",
	    "hzw" => "hzw"
	    );
	return $data;
}

function addWk($oid){
	global $DB;
	global $wk;
	$d = $DB->get_row("select * from qingka_wangke_order where oid='{$oid}' ");
	$cid = $d["cid"];
	$school = $d["school"];
	$user = $d["user"];
	$pass = $d["pass"];
	$kcid = $d["kcid"];
	$kcname = $d["kcname"];
	$noun = $d["noun"];
	$miaoshua = $d["miaoshua"];
	$b = $DB->get_row("select * from qingka_wangke_class where cid='{$cid}' ");
	$hid = $b["docking"];
	$a = $DB->get_row("select * from qingka_wangke_huoyuan where hid='{$hid}' ");
	$type = $a["pt"];
	$cookie = $a["cookie"];
	$token = $a["token"];
	$ip = $a["ip"];
	

    if ($type == "29") {
        $data = array("uid" => $a["user"], "key" => $a["pass"], "platform" => $noun, "school" => $school, "user" => $user, "pass" => $pass, "kcname" => $kcname, "kcid" => $kcid);
        $ace_rl = $a["url"];
        $ace_url = "$ace_rl/api.php?act=add";
        $result = get_url($ace_url, $data);
        $result = json_decode($result, true);
        if ($result["code"] == "0") {
        	$b = array("code" => 1, "msg" => "下单成功","yid" => $result["id"]);
        } else {
        	$b = array("code" => -1, "msg" => $result["msg"]);
        }
    	return $b;
    }
	else if ($type == "wanzi") {
		$data = array("token" => $token, "ptid" => $noun, "school" => $school, "user" => $user, "pass" => $pass, "kcname" => $kcname, "kcid" => $kcid);
		$wanzi_url = $a["url"]."/api.php?act=add";
		$result = get_url($wanzi_url, $data, $cookie);
		$result = json_decode($result, true);
		if ($result["code"] == "0") {
		  $b = array("code" => 1, "msg" => $result["msg"], "yid" => $result["id"]);
		} else {
		  $b = array("code" => -1, "msg" => $result["msg"]);
		}
		return $b;
	}
	else if ($type == "benz") {
		$data = array("token" => $token, "ptid" => $noun, "school" => $school, "user" => $user, "pass" => $pass, "kcname" => $kcname, "kcid" => $kcid);
		$benz_rl = $a["url"];
		$benz_url = "$benz_rl/api/add";
		$result = get_url($benz_url, $data, $cookie);
		$result = json_decode($result, true);
		if ($result["code"] == "0") {
		  $b = array("code" => 1, "msg" => $result["msg"], "yid" => $result["id"]);
		} else {
		  $b = array("code" => -1, "msg" => $result["msg"]);
		}
		return $b;
	}
    else if ($type == "hzw") {
      $data = array("uid" => $a["user"], "key" => $a["pass"], "platform" => $noun, "school" => $school, "user" => $user, "pass" => $pass, "kcid" => $kcid, "kcname" => $kcname);
      $eq_rl = $a["url"];
      $eq_url = "$eq_rl/api.php?act=add";
      $result = get_url($eq_url, $data);
      $result = json_decode($result, true);
      if ($result["code"] == "1") {
        $b = array("code" => 1, "msg" => "下单成功", "yid" => $result["id"]);
      } else {
        $b = array("code" => -1, "msg" => $result["msg"]);
      }
      return $b;
    }
	else{
	    print_r("没有了,文件xdjk.php,可能故障：参数缺少，比如平台名错误！！！");die;
	}
	
}


?>