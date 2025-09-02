<?php

function processCx($oid)
{
	global $DB;
	$order = $DB->get_row("select * from qingka_wangke_order where oid='{$oid}' ");	
	$huoyuan = $DB->get_row("select * from qingka_wangke_huoyuan where hid='{$order["hid"]}' ");
	$type = $huoyuan["pt"];
	$cookie = $huoyuan["cookie"];
	$token = $huoyuan["token"];
	$ip = $huoyuan["ip"];
	$user = $order["user"];
	$pass = $order["pass"];
	$kcname = $order["kcname"];
	$school = $order["school"];
	$pt = $order["noun"];
	$kcid = $order["kcid"];
    $yid= $order["yid"];


    if ($type == "29") {
        $data = array("username" => $user);
        $dx_rl = $huoyuan["url"];
        $dx_url = "$dx_rl/api.php?act=chadan";
        $result = get_url($dx_url, $data);
        $result = json_decode($result, true);

        if ($result["code"] == "1") {
        foreach ($result["data"] as $res) {
            if($yid == $res["id"]){
                $yid = $res["id"];
                $kcname = $res["kcname"];
                $status = $res["status"];
                $process = $res["process"];
                $remarks = $res["remarks"];
                $kcks = $res["courseStartTime"];
                $kcjs = $res["courseEndTime"];
                $ksks = $res["examStartTime"];
                $ksjs = $res["examEndTime"];
                $info[] = array("code" => 1, "msg" => "查询成功", "yid" => $yid, "kcname" => $kcname, "user" => $user, "pass" => $pass, "ksks" => $ksks, "ksjs" => $ksjs, "status_text" => $status, "process" => $process, "remarks" => $remarks);
            }
            }
        } else {
            $info[] = array("code" => -1, "msg" => $result["msg"]);
        }
        return $info;
    }
    else if ($type == "wanzi") {
        $data = array("token" => $token, "id" => $yid);
        $wanzi_url = $huoyuan["url"]."/api.php?act=chadan";
        $result = get_url($wanzi_url, $data, $cookie);
        $result = json_decode($result, true);
        if ($result["code"] == "1") {
            foreach ($result["data"] as $res) {
                $yid = $res["id"];
                $kcname = $res["kcname"];
                $status = $res["status"];
                $process = $res["process"];
                $remarks = $res["remarks"];
                $kcks = $res["courseStartTime"];
                $kcjs = $res["courseEndTime"];
                $ksks = $res["examStartTime"];
                $ksjs = $res["examEndTime"];
                $b[] = array(
                    "code" => 1, 
                    "msg" => "查询成功", 
                    "yid" => $yid, 
                    "kcname" => $kcname, 
                    "user" => $user, 
                    "pass" => $pass, 
                    "kcks" => $kcks, 
                    "kcjs" => $kcjs, 
                    "ksks" => $ksks, 
                    "ksjs" => $ksjs, 
                    "status_text" => $status, 
                    "process" => $process, 
                    "remarks" => $remarks
                );
            }
        } else {
            $b[] = array("code" => -1, "msg" => "查询失败,请重试");
        }
        return $b;
    }
    else if ($type == "benz") {
        $data = array("token" => $token, "oid" => $yid);
        $benz_rl = $huoyuan["url"];
        $benz_rl = "$benz_rl/api/order";
        $result = get_url($benz_rl, $data, $cookie);
        $result = json_decode($result, true);
        if ($result["code"] == "1") {
            foreach ($result["data"] as $res) {
                $yid = $res["id"];
                $kcname = $res["kcname"];
                $status = $res["status"];
                $process = $res["process"];
                $remarks = $res["remarks"];
                $kcks = $res["courseStartTime"];
                $kcjs = $res["courseEndTime"];
                $ksks = $res["examStartTime"];
                $ksjs = $res["examEndTime"];
                $b[] = array(
                    "code" => 1, 
                    "msg" => "查询成功", 
                    "yid" => $yid, 
                    "kcname" => $kcname, 
                    "user" => $user, 
                    "pass" => $pass, 
                    "kcks" => $kcks, 
                    "kcjs" => $kcjs, 
                    "ksks" => $ksks, 
                    "ksjs" => $ksjs, 
                    "status_text" => $status, 
                    "process" => $process, 
                    "remarks" => $remarks
                );
            }
        } else {
            $b[] = array("code" => -1, "msg" => "查询失败,请重试");
        }
        return $b;
    }
    else if ($type == "hzw") {
        $data = array("uid" => $huoyuan["user"], "key" => $huoyuan["pass"], "username" => $user, "id" => $yid);
        $eq_rl = $huoyuan["url"];
        $eq_url = "$eq_rl/api.php?act=chadan";
        $result = get_url($eq_url, $data);
        $result = json_decode($result, true);
        $b = [];
        if ($result["code"] == "1") {
            foreach ($result["data"] as $res) {
                $yid = $res["id"];
                $cid = $pt;
                $kcname = $res["kcname"];
                $status = $res["status"];
                $process = $res["process"];
                $remarks = $res["remarks"];
                $kcks = $res["courseStartTime"];
                $kcjs = $res["courseEndTime"];
                $ksks = $res["examStartTime"];
                $ksjs = $res["examEndTime"];
                $b[] = array("code" => 1, "msg" => "查询成功", "yid" => $yid, "cid" => $cid, "kcname" => $kcname, "user" => $user, "pass" => $pass, "ksks" => $ksks, "ksjs" => $ksjs, "status_text" => $status, "process" => $process, "remarks" => $remarks);
            }
        } else {
            $b[] = array("code" => -1, "msg" => $result["msg"]);
        }
        return $b;
    }
}

?>