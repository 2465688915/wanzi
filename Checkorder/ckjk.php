<?php 
// 查课接口设置
function getWk($type, $noun, $school, $user, $pass, $name = false){
	global $DB;
	global $wk;
	$a = $DB->get_row("select * from qingka_wangke_huoyuan where hid='{$type}' ");
	$type = $a["pt"];
	$cookie = $a["cookie"];
	$token = $a["token"];
	
    if ($type == "29") {
        $data = array("uid" => $a["user"], "key" => $a["pass"], "school" => $school, "user" => $user, "pass" => $pass, "platform" => $noun, "kcid" => $kcid);
        $ace_rl = $a["url"];
        $ace_url = "$ace_rl/api.php?act=get";
        $result = get_url($ace_url, $data);
        $result = json_decode($result, true);
        return $result;
    }
    else if ($type == "wanzi") {
        $data = array(
            "token" => $token, 
            "school" => $school, 
            "user" => $user, 
            "pass" => $pass, 
            "ptid" => $noun
        );
        $wanzi_url = $a["url"]."/api.php?act=get";
        $result = get_url($wanzi_url, $data);
        $result = json_decode($result, true);
        return $result;
    }
    else if ($type == "benz") {
        $data = array(
            "token" => $token, 
            "school" => $school, 
            "user" => $user, 
            "pass" => $pass, 
            "ptid" => $noun
        );
        $benz_rl = $a["url"];
        $benz_url = "$benz_rl/api/query";
        $result = get_url($benz_url, $data);
        $result = json_decode($result, true);
        return $result;
    }
    // hzw查课接口
    else if ($type == "hzw") {
      $data = array("uid" => $a["user"], "key" => $a["pass"], "school" => $school, "user" => $user, "pass" => $pass, "platform" => $noun);
      $eq_rl = $a["url"];
      $er_url = "$eq_rl/api.php?act=get";
      $result = get_url($er_url, $data);
      $result = json_decode($result, true);
      return $result;
    }
	else {
        var_dump($type);
        print_r("没有了,文件ckjk.php,可能故障：参数缺少，比如平台名错误！！！");die;
	}
}
 

?>