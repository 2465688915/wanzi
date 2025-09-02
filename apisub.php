<?php
include('confing/common.php'); 
$act = isset($_GET["act"]) ? daddslashes($_GET["act"]) : null;
@header("Content-Type: application/json; charset=UTF-8");
if (!checkRefererHost()) {
	exit("{\"code\":403}");
}
$json_data = file_get_contents('php://input');
$post_data = json_decode($json_data, true);

// 1. 定义不需要登录的操作列表
$noLoginActions = ['login', 'logout', 'register'];

// 2. 登录状态检查
if (!in_array($act, $noLoginActions) && $islogin != 1) {
    exit(json_encode(['code' => -10, 'msg' => '请先登录']));
}

# 登录相关
switch ($act) {
	case "login":
		$user = trim(strip_tags(daddslashes($post_data["user"])));
		$pass = trim(strip_tags(daddslashes($post_data["pass"])));
		$pass2 = trim(strip_tags(daddslashes($post_data["pass2"])));
		if ($user == "" || $pass == "") {
			jsonReturn(-1, "账号密码不能为空");
		}
		$row = $DB->get_row("SELECT uid,user,pass FROM qingka_wangke_user WHERE user='" . $user . "' limit 1");
		if ($row["user"] == "") {
			exit("{\"code\":-1,\"msg\":\"此用户不存在\"}");
		} else {
			if ($pass != $row["pass"]) {
				exit("{\"code\":-1,\"msg\":\"用户名密码不正确\"}");
			} else {
				if ($row["user"] == $user && $row["pass"] == $pass) {
					if ($row["uid"] == 1) {
						if ($pass2 == "") {
							exit("{\"code\":5,\"msg\":\"二次验证失败\"}");
						} elseif ($pass2 == $verification) {
							$session = md5($user . $pass . $password_hash);
							$token = authcode($user . "\t" . $session, "ENCODE", SYS_KEY);
							setcookie("admin_token", $token, time() + 216000);
							wlog($row["uid"], "登录", "登录成功" . $conf["sitename"], "0");
							exit("{\"code\":1,\"msg\":\"登录成功\"}");
						} else {
							exit("{\"code\":-1,\"msg\":\"验证失败\"}");
						}
					} else {
						$session = md5($user . $pass . $password_hash);
						$token = authcode($user . "\t" . $session, "ENCODE", SYS_KEY);
						setcookie("admin_token", $token, time() + 216000);
						wlog($row["uid"], "登录", "登录成功" . $conf["sitename"], "0");
					}
					exit("{\"code\":1,\"msg\":\"登录成功\"}");
				}
			}
		}
	break;
	case "logout":
		setcookie("admin_token", "", time() - 216000);
		@header("Content-Type: text/html; charset=UTF-8");
		exit("<script language='javascript'>window.location.href='index';</script>");
	break;
	case "register":
		if ($conf["user_yqzc"] == "0") {
			jsonReturn(-1, "邀请码注册已关闭，具体开放时间等通知");
		}
		$name = trim(strip_tags(daddslashes($post_data["name"])));
		$user = trim(strip_tags(daddslashes($post_data["user"])));
		$pass = trim(strip_tags(daddslashes($post_data["pass"])));
		$yqm = trim(strip_tags(daddslashes($post_data["yqm"])));
		if ($user == "" || $pass == "" || $name == "" || $yqm == "") {
			exit("{\"code\":-1,\"msg\":\"所有项目不能为空\"}");
		}
		if (!preg_match("/[1-9]([0-9]{4,10})/", $user)) {
			exit("{\"code\":-1,\"msg\":\"账号必须为QQ号\"}");
		}
		if (!is_numeric($user)) {
			exit("{\"code\":-1,\"msg\":\"请正确输入账号\"}");
		}
		if ($DB->get_row("select uid from qingka_wangke_user where user='" . $user . "' ")) {
			exit("{\"code\":-1,\"msg\":\"该账号已存在\"}");
		}
		if ($DB->get_row("select uid from qingka_wangke_user where name='" . $name . "' ")) {
			exit("{\"code\":-1,\"msg\":\"该昵称已存在\"}");
		}
		if (strlen($pass) < 6) {
			exit("{\"code\":-1,\"msg\":\"密码最少为6位数\"}");
		}
		$a = $DB->get_row("select uid,yqm,yqprice from qingka_wangke_user where yqm='" . $yqm . "' ");
		if (!$a) {
			exit("{\"code\":-1,\"msg\":\"邀请码不存在\"}");
		}
		if ($a["yqprice"] == "") {
			exit("{\"code\":-1,\"msg\":\"当前邀请码未设置邀请费率\"}");
		}
		$clientip = real_ip();
		$ip = $DB->count("select ip from qingka_wangke_log where type='邀请码注册商户' and addtime>'" . $jtdate . "' and ip='" . $clientip . "' ");
		if ($ip > 1) {
			exit("{\"code\":-1,\"msg\":\"同一个IP同一天最多只能注册1次\"}");
		}
		if ($DB->query("insert into qingka_wangke_user (uuid,name,user,pass,addprice,addtime) values ('" . $a["uid"] . "','" . $name . "','" . $user . "','" . $pass . "','" . $a["yqprice"] . "','" . $date . "')")) {
			wlog($a["uid"], "邀请码注册商户", "成功邀请昵称为[" . $name . "],账号为[" . $user . "]的靓仔注册成功！还望再接再厉！", "0");
			exit("{\"code\":1,\"msg\":\"注册成功！\"}");
		} else {
			exit("{\"code\":-1,\"msg\":\"未知异常\"}");
		}
	break;
}
# 订单部分
switch($act){
    # 查课
	case 'get':
		// 1. 获取并验证参数
		$cid=trim(strip_tags(daddslashes($post_data['cid'])));
	    $userinfo=daddslashes($post_data['userinfo']);
		if(empty($cid) || empty($userinfo)) {
			jsonReturn(-1, '参数不完整');
		}
		
		// 2. 获取课程信息
		$rs = $DB->get_row("select * from qingka_wangke_class where cid='$cid' limit 1");
		if(!$rs) {
			jsonReturn(-1, '课程不存在');
		}
		// 3. 处理用户信息
		$kms = str_replace(array("\r\n", "\r", "\n"), "[br]", $userinfo);
		$info = explode("[br]", $kms);
		
		// 4. 处理第一行数据
		$str = merge_spaces(trim($info[0]));
		$userinfo2 = explode(" ", $str);
		
		// 5. 根据输入格式调用查询
		if(count($userinfo2) > 2) {
			$result = getWk(
				$rs['queryplat'], 
				$rs['getnoun'], 
				trim($userinfo2[0]),
				 trim($userinfo2[1]), 
				 trim($userinfo2[2]), 
				$rs['name']
			);
		} else {
			$result = getWk(
				$rs['queryplat'],
				 $rs['getnoun'],
				"自动识别", 
				trim($userinfo2[0]), 
				trim($userinfo2[1]), 
				$rs['name']
			);
		}
		
		// 6. 记录用户信息和日志
		$userinfo3 = trim($userinfo2[0]." ".$userinfo2[1]." ".$userinfo2[2]);
		$result['userinfo'] = $userinfo3;
		wlog($userrow['uid'], "查课", "{$rs['name']}-查课信息：{$userinfo3}", 0);
		
		// 7. 返回结果
		exit(json_encode($result));
	break;
	# 下单
    case 'add':
		if ($userrow['active'] == 0) {  
			jsonReturn(-1, "账号已被封禁！");  
		}  
		// 1. 获取并验证参数
		$cid=trim(strip_tags(daddslashes($post_data['cid'])));
		$data=daddslashes($post_data['data']);
		$shichang=trim(strip_tags(daddslashes($post_data['shichang'])));
		$score=trim(strip_tags(daddslashes($post_data['score'])));
		
		
		if(empty($cid) || empty($data)) {
			jsonReturn(-1, "参数不完整");
		}
		
		// 2. 获取课程信息
		$rs = $DB->get_row("select * from qingka_wangke_class where cid='$cid' limit 1");
		if(!$rs) {
			jsonReturn(-1, "课程不存在");
		}
		
		// 3. 计算单价
		$danjia = round($rs['price'] * $userrow['addprice'], 2);
		if($rs['yunsuan'] == "+") {
			$danjia = round($rs['price'] + $userrow['addprice'], 2);
		}
		
		// 4. 处理密价
		$mijia_price = $danjia;
		$mijia = $DB->get_row("select * from qingka_wangke_mijia where uid='{$userrow['uid']}' and cid='$cid'");
		if($mijia) {
			switch($mijia['mode']) {
				case 0: // 直接减价
					$mijia_price = round($danjia - $mijia['price'], 2);
					break;
				case 1: // 先减后乘
					$mijia_price = round(($rs['price'] - $mijia['price']) * $userrow['addprice'], 2);
					break;
				case 2: // 固定价格
					$mijia_price = $mijia['price'];
					break;
			}
			$mijia_price = max(0.01, $mijia_price);
		}
		
		// 5. 处理质押价格
		$zhiya_price = $danjia; // 保存原始价格用于比较
		$zhiya = $DB->get_row("SELECT zr.*, zc.discount_rate 
			FROM qingka_wangke_zhiya_records zr 
			LEFT JOIN qingka_wangke_zhiya_config zc ON zc.id=zr.config_id 
			WHERE zr.uid='{$userrow['uid']}' 
			AND zc.category_id='{$rs['fenlei']}' 
			AND zr.status=1
			ORDER BY zr.id DESC LIMIT 1");

		if($zhiya && $zhiya['discount_rate'] > 0) {
			// 直接用折扣率相乘（0.8表示80%）
			$zhiya_price = round($danjia * $zhiya['discount_rate'], 2);
			$zhiya_price = max(0.01, $zhiya_price);
		}
		
		// 6. 比较密价和质押价格，选择较低的价格
		if($mijia && $zhiya && $zhiya['discount_rate'] > 0) {
			$danjia = min($mijia_price, $zhiya_price);
		} else if($mijia) {
			$danjia = $mijia_price;
		} else if($zhiya && $zhiya['discount_rate'] > 0) {
			$danjia = $zhiya_price;
		}
		
		// 7. 价格安全检查
		if($danjia == 0 || $userrow['addprice'] < 0.1) {
			jsonReturn(-1, "价格异常，请联系管理员");
		}
		
		// 8. 余额检查
		$money = count($data) * $danjia;
		if($userrow['money'] < $money) {
			jsonReturn(-1, "余额不足，当前余额：{$userrow['money']}，需要：{$money}");
		}
		
		// 9. 批量处理订单
		$success_count = 0;
		$fail_count = 0;
		$error_msgs = [];
		$duplicate_orders = [];
		$force = isset($post_data['force']) && $post_data['force'] === true;
		
		// 先检查是否有重复订单
		foreach($data as $row) {
			$userinfo = merge_spaces(trim($row['userinfo']));
			$userName = $row['userName'];
			$userinfo_parts = explode(" ", $userinfo);
			
			if(count($userinfo_parts) >= 3) {
				$school = $userinfo_parts[0];
				$user = $userinfo_parts[1];
				$pass = $userinfo_parts[2];
			} else {
				$school = "自动识别";
				$user = $userinfo_parts[0];
				$pass = $userinfo_parts[1];
			}
			
			$kcid = $row['data']['id'];
			$kcname = $row['data']['name'];
			
			// 检查重复订单
			if($DB->get_row("select * from qingka_wangke_order where ptname='{$rs['name']}' and school='$school' and user='$user' and pass='$pass' and kcid='$kcid' and kcname='$kcname'")) {
				$duplicate_orders[] = array(
					'user' => $user,
					'kcname' => $kcname,
					'school' => $school,
					'pass' => $pass
				);
			}
		}
		
		// 如果有重复订单且不是强制提交，直接返回
		if(count($duplicate_orders) > 0 && !$force) {
			$result = array(
				'code' => 2,
				'msg' => '检测到重复订单',
				'duplicate_orders' => $duplicate_orders,
				'success_count' => 0,
				'fail_count' => 0,
				'error_msgs' => []
			);
			exit(json_encode($result));
		}
		
		// 执行下单操作
		foreach($data as $row) {
			$userinfo = merge_spaces(trim($row['userinfo']));
			$userName = $row['userName'];
			$userinfo_parts = explode(" ", $userinfo);
			
			if(count($userinfo_parts) >= 3) {
				$school = $userinfo_parts[0];
				$user = $userinfo_parts[1];
				$pass = $userinfo_parts[2];
			} else {
				$school = "自动识别";
				$user = $userinfo_parts[0];
				$pass = $userinfo_parts[1];
			}
			
			$kcid = $row['data']['id'];
			$kcname = $row['data']['name'];
			
			// 设置对接状态
			$dockstatus = ($rs['docking'] == 0 || $rs['docking'] == 10) ? '99' : '0';
			
			// 插入订单
			$is = $DB->query("insert into qingka_wangke_order (
				uid, cid, hid, ptname, school, name, user, pass,
				kcid, kcname, courseEndTime, fees, noun,
				addtime, ip, dockstatus
			) values (
				'{$userrow['uid']}', '{$rs['cid']}', '{$rs['docking']}',
				'{$rs['name']}', '{$school}', '$userName', '$user', '$pass',
				'$kcid', '$kcname', '$kcjs', '$danjia', '{$rs['noun']}',
				'$date', '$clientip', '$dockstatus'
			)");
			
			if($is) {
				// 扣除余额
				$DB->query("update qingka_wangke_user set money=money-'{$danjia}' where uid='{$userrow['uid']}' limit 1");
				wlog($userrow['uid'], "添加任务", "{$rs['name']} {$user} {$pass} {$kcname} 扣除{$danjia}积分！", -$danjia);
				$success_count++;
			} else {
				$fail_count++;
				$error_msgs[] = "{$user} - {$kcname}：订单创建失败";
			}
		}
		
		// 返回结果
		if($success_count > 0) {
			$msg = "成功提交{$success_count}个订单";
			if($fail_count > 0) {
				$msg .= "，失败{$fail_count}个\n";
				$msg .= implode("\n", $error_msgs);
			}
			jsonReturn(1, $msg);
		} else {
			jsonReturn(-1, "提交失败：\n" . implode("\n", $error_msgs));
		}
	break;  
	# 订单列表
	case 'orderlist':
	    if ($userrow['active'] == 0) {  
        	jsonReturn(-1, "账号已被封禁！");  
    	}  
		$cx=daddslashes($post_data['cx']);
	    $page=trim(strip_tags(daddslashes($post_data['page'])));
	    $pagesize = trim(strip_tags($cx['pagesize']));
	    $pageu = ($page - 1) * $pagesize;
	    $qq=trim(strip_tags($cx['qq']));
	    $status_text=trim(strip_tags($cx['status_text']));
	    $dock=trim(strip_tags($cx['dock']));
	    $cid=trim(strip_tags($cx['cid']));
	    $oid=trim(strip_tags($cx['oid']));
	    $uid=trim(strip_tags($cx['uid']));
	    $kcname=trim(strip_tags($cx['kcname']));
	    if($userrow['uid']!='1'){
          	$sql1="where uid='{$userrow['uid']}'"; 
		}else{
			$sql1="where 1=1"; 
		}
		if($kcname!=''){
	    	//$sql2=" and kcname='{$kcname}'";
	    	$sql2=" and kcname like '%".$kcname."%' ";
	    }
		if($cid!=''){
	    	$sql3=" and cid='{$cid}'";
	    }
	    if($qq!=''){
	    	$sql4=" and user='{$qq}'";
	    }
	    if($oid!=''){
	    	$sql5=" and oid='{$oid}'";
	    }
	    if($uid!=''){
	    	$sql6=" and uid='{$uid}'";
	    }
	   	if($status_text!=''){
	    	$sql7=" and status='{$status_text}'";
	    }
	   	if($dock!=''){
	    	$sql8=" and dockstatus='{$dock}'";
	    }
        $sql=$sql1.$sql2.$sql3.$sql4.$sql5.$sql6.$sql7.$sql8;
		$a=$DB->query("select * from qingka_wangke_order {$sql} order by oid desc limit $pageu,$pagesize ");
	    $count1=$DB->count("select count(*) from qingka_wangke_order {$sql} ");	
	    while($row=$DB->fetch($a)){
	       if($row['name']=='' || $row['name']=='undefined'){
	       	  $row['name']='null';
	       }
	   	   $data[]=$row;
	    }
	    $last_page=ceil($count1/$pagesize);//取最大页数
	    $data=array(
	        'code'=>1,
	        'data'=>$data,
	        "current_page"=>(int)$page,
	        "last_page"=>$last_page,
	        "total"=>$count1, // 添加总条数
	        "uid"=>(int)$userrow['uid']
	    );
	    exit(json_encode($data));
	break;
	# 订单补刷
	case 'bs':
		if ($userrow['active'] == 0) {  
        	jsonReturn(-1, "账号已被封禁！");  
    	}  
		$oid=trim(strip_tags(daddslashes($_GET['oid'])));
		$b=$DB->get_row("select hid,cid,dockstatus,status from qingka_wangke_order where oid='{$oid}' "); 
		
		if($b['dockstatus']=='99'){
				$DB->query("update qingka_wangke_order set status='补刷中',`process`='',`remarks`='',`bsnum`=bsnum+1 where oid='{$oid}' ");
				jsonReturn(1,"成功加入线程，排队补刷中");       
		}
		if($b['hid']=='11' || $b['hid']=='12'){
			$DB->query("update qingka_wangke_order set dockstatus='0',status='待重刷',`process`='',`remarks`='',`bsnum`=bsnum+1 where oid='{$oid}' ");
			jsonReturn(1,"补刷成功等待重新上号！");
		}if($b['status']=="已退款"){
			jsonReturn(1,"已退款订单无法补刷！");
		}else{
				$b=budanWk($oid);
				if($b['code']==1){
				$DB->query("update qingka_wangke_order set status='补刷中',`bsnum`=bsnum+1 where oid='{$oid}' ");
				jsonReturn(1,$b['msg']);
				}else{
				jsonReturn(-1,$b['msg']);
				}          
	    }  
    break;
	# 批量补刷  
	case 'plbs':
		$sex=daddslashes($post_data['sex']); 
		$redis=new Redis();
		$redis->connect("127.0.0.1","6379");
		$rediscode=$redis->ping();
		if ($rediscode==true) {
			for($i=0;$i<count($sex);$i++){
				$oid=$sex[$i];
				$redis->lPush("plbsoid",$oid);
				$DB->query("update qingka_wangke_order set status='待重刷' where oid='{$oid}' ");
			}       
			wlog($userrow['uid'], "批量补刷", "批量补刷入队成功，共入队{$i}条",0);
			jsonReturn(1,"批量同步状态入队成功，共入队{$i}条，请耐心等待补刷成功");
		}else {
			jsonReturn(-1,"入队失败");
		}
	break;
	case 'pltb':
        if ($userrow['active'] == 0) {  
            jsonReturn(-1, "账号已被封禁！");  
        }
        $sex=daddslashes($post_data['sex']); 
        $redis=new Redis();
        $redis->connect("127.0.0.1","6379");
        $rediscode=$redis->ping();
        if ($rediscode==true) {
            for($i=0;$i<count($sex);$i++){
                $oid=$sex[$i];
                $redis->lPush("pltboid",$oid);
                $DB->query("update qingka_wangke_order set status='同步中' where oid='{$oid}' ");
            }       
            wlog($userrow['uid'], "批量同步", "批量同步入队成功，共入队{$i}条",0);
            jsonReturn(1,"批量同步状态入队成功，共入队{$i}条，请耐心等待同步完成");
        }else {
            jsonReturn(-1,"入队失败");
        }
    break;
	# 订单同步
    case 'uporder':
		if ($userrow['active'] == 0) {  
			jsonReturn(-1, "账号已被封禁！");  
		}  
		$oid=trim(strip_tags(daddslashes($_GET['oid'])));
		$row=$DB->get_row("select * from qingka_wangke_order where oid='$oid'");
		if($row['dockstatus']=='99'){
			jsonReturn(1,'实时进度无需更新');
		}       	     
		$result=processCx($oid);
		for($i=0;$i<count($result);$i++){
			$DB->query("update qingka_wangke_order set `name`='{$result[$i]['name']}',`yid`='{$result[$i]['yid']}',`status`='{$result[$i]['status_text']}',`courseStartTime`='{$result[$i]['kcks']}',`courseEndTime`='{$result[$i]['kcjs']}',`examStartTime`='{$result[$i]['ksks']}',`examEndTime`='{$result[$i]['ksjs']}',`process`='{$result[$i]['process']}',`remarks`='{$result[$i]['remarks']}' where `user`='{$result[$i]['user']}' and `kcname`='{$result[$i]['kcname']}' and `oid`='{$oid}'");
		}
		exit('{"code":1,"msg":"同步成功"}');
	break;
	# 订单取消
    case 'qx_order':
		if ($userrow['active'] == 0) {  
			jsonReturn(-1, "账号已被封禁！");  
		}  
		$oid=trim(strip_tags(daddslashes($_GET['oid'])));
		$row=$DB->get_row("select * from qingka_wangke_order where oid='{$oid}' ");
		if($row['uid']!=$userrow['uid'] && $userrow['uid']!=1){
			jsonReturn(-1,"无权限");
		}else{
			$DB->query("update qingka_wangke_order set `status`='已取消',`dockstatus`=4 where oid='$oid' ");  
			jsonReturn(1,"取消成功");
		} 
    break;
	# 订单状态修改
	case 'status_order':
		if($userrow['uid']!=1){
			jsonReturn(-1,"您暂无此权限");
		}
		$a=trim(strip_tags(daddslashes($post_data['a'])));
		$sex=daddslashes($post_data['sex']); 
		$type=trim(strip_tags(daddslashes($post_data['type'])));  
		if($a==" " or empty($sex)){
			jsonReturn(-1,"请先选择订单");
		}
		if($type==1){
			$sql="`status`='$a'";
		}elseif($type==2){
			$sql="`dockstatus`='$a'";
		}
		for($i=0;$i<count($sex);$i++){
			$oid=$sex[$i];
			$b=$DB->query("update qingka_wangke_order set {$sql} where oid='{$oid}' ");   	
		}        
		if($b){
			jsonReturn(1,"修改成功");
		}else{
			jsonReturn(-1,"未知异常");
		}
	break; 
	# 订单退款
	case 'tk':
		if($userrow['uid']!=1){
			jsonReturn(-1,"您暂无此权限");
		}
        $sex=daddslashes($post_data['sex']); 
		for($i=0;$i<count($sex);$i++){
			$oid=$sex[$i];
			$order = $DB->get_row("select * from qingka_wangke_order where oid='{$oid}' ");
			$user = $DB->get_row("select * from qingka_wangke_user where uid='{$order['uid']}' ");
			$DB->query("update qingka_wangke_user set money=money+'{$order['fees']}' where uid='{$user['uid']}'");
			$DB->query("update qingka_wangke_order set status='已退款',dockstatus='4' where oid='{$oid}'");
			wlog($user['uid'], "订单退款", "订单ID：{$order['oid']} 订单信息：{$order['user']} {$order['pass']} {$order['kcname']}被管理员退款", "+{$order['fees']}");
		}        
		exit('{"code":1,"msg":"选择的订单已批量退款！可在日志中查看！"}');     
    break; 
	# 订单删除  
    case 'sc':
		if($userrow['uid']!=1){
			jsonReturn(-1,"您暂无此权限");
		}
        $sex=daddslashes($post_data['sex']); 
		for($i=0;$i<count($sex);$i++){
			$oid=$sex[$i];
			$order = $DB->get_row("select * from qingka_wangke_order where oid='{$oid}' ");
			$user = $DB->get_row("select * from qingka_wangke_user where uid='{$order['uid']}' ");
			$DB->query("delete from qingka_wangke_order where oid='{$oid}'");
			wlog($user['uid'], "删除订单信息", "订单ID：{$order['oid']} 订单信息：{$order['user']} {$order['pass']} {$order['kcname']}被管理员删除", "+0");
		}        
		exit('{"code":1,"msg":"选择的订单已批量删除！"}');     
    break;  
	# 订单对接
	case 'duijie':
		if ($userrow['active'] == 0) {  
			jsonReturn(-1, "账号已被封禁！");  
		}  
		$oid = trim(strip_tags(daddslashes($_GET['oid'])));
		// 获取订单信息
		$b = $DB->get_row("select * from qingka_wangke_order where oid='$oid' limit 1");
		if(!$b) {
			jsonReturn(-1, "订单不存在");
		}
		// 权限检查
		if($userrow['uid'] != 1) {
			jsonReturn(-1, "无权限");
		}
		// 检查订单是否已对接
		if($b['dockstatus'] == 1) {
			jsonReturn(-1, "该订单已成功对接,请勿重复操作");
		}
		// 获取课程信息
		$d = $DB->get_row("select * from qingka_wangke_class where cid='{$b['cid']}'");  
		// 执行对接
		$result = addWk($oid);      
		if($result['code'] == '1'){ 	    
			$DB->query("update qingka_wangke_order set `hid`='{$d['docking']}',`status`='进行中',`dockstatus`=1,`yid`='{$result['yid']}' where oid='{$oid}' ");//对接成功           
		} else {
			$DB->query("update qingka_wangke_order set `dockstatus`=2 where oid='{$oid}' ");
		}
		exit(json_encode($result, true));
	break;
	# 订单改密
    case 'xgmm':
		// 参数处理和安全过滤
		$xgmm = trim(strip_tags(daddslashes($_GET['xgmm'])));
		$oid = intval($_GET['oid']);
		// 参数验证
		if(empty($xgmm)) {
			jsonReturn(-1, "密码不能为空");
		}
		if(strlen($xgmm) < 3) {
			jsonReturn(-1, "密码长度至少为3位");
		}	
		// 获取订单信息
		$order = $DB->get_row("SELECT * FROM qingka_wangke_order WHERE oid = '{$oid}' LIMIT 1");
		if(!$order) {
			jsonReturn(-1, "订单不存在");
		}
		// 权限验证: 管理员可以修改所有,普通用户只能改自己的
		if($userrow['uid'] != 1 && $order['uid'] != $userrow['uid']) {
			jsonReturn(-1, "无权修改他人订单密码");
		}
		// 执行密码修改
		$b = xgmm($oid, $xgmm);
		if($b['code'] == 1) {
			// 更新订单密码
			$DB->query("UPDATE qingka_wangke_order SET pass = '{$xgmm}' WHERE oid = '{$oid}'");
			// 非管理员需要扣费
			if($userrow['uid'] != 1) {
				$DB->query("UPDATE qingka_wangke_user SET money=money-0.01 WHERE uid='{$userrow['uid']}' LIMIT 1");
				wlog($userrow['uid'], "修改密码", "订单{$oid}修改密码成功扣除0.01", -0.01);
			} else {
				wlog($userrow['uid'], "修改密码", "管理员修改订单{$oid}密码", 0);
			}
			
			jsonReturn(1, $b['msg']);
		} else {
			jsonReturn(-1, $b['msg']);
		}
	break; 
	
	# 下单页获取分类列表
	case 'getclassfl':
	    if ($userrow['active'] == 0) {  
			jsonReturn(-1, "账号已被封禁！");  
		}  
	    $fenlei=trim(strip_tags(daddslashes($post_data['id'])));
	    if ($fenlei=="") {
	        $a=$DB->query("select * from qingka_wangke_class where status=1 order by sort desc");
	    }else{
	        $a=$DB->query("select * from qingka_wangke_class where status=1 and fenlei='$fenlei' order by sort desc");
	    }
	   
	    while($row=$DB->fetch($a)){
	        // 秒刷判断
	        if($row['docking']=='nana'){
	            $miaoshua=1;
	        }else{
	            $miaoshua=0;
	        }
	        
	        // 1. 基础价格计算
	        if($row['yunsuan']=="*"){
	            $price=round($row['price']*$userrow['addprice'],2);
	            $price1=$price;
	        }elseif($row['yunsuan']=="+"){
	            $price=round($row['price']+$userrow['addprice'],2);
	            $price1=$price;
	        }else{
	            $price=round($row['price']*$userrow['addprice'],2);
	            $price1=$price;
	        }
	        
	        // 2. 密价计算
	        $mijia_price = $price;
	        $mijia=$DB->get_row("select * from qingka_wangke_mijia where uid='{$userrow['uid']}' and cid='{$row['cid']}' ");
	        if($mijia){
	            if ($mijia['mode']==0) {
	                $mijia_price=round($price-$mijia['price'],2);
	            }elseif ($mijia['mode']==1) {
	                $mijia_price=round(($row['price']-$mijia['price'])*$userrow['addprice'],2);
	            }elseif ($mijia['mode']==2) {
	                $mijia_price=$mijia['price'];
	            }
	            if ($mijia_price<=0) {
	                $mijia_price=0;
	            }
	        }
	        
	        // 3. 质押价格计算
	        $zhiya_price = $price;
            $zhiya = $DB->get_row("SELECT zr.*, zc.discount_rate 
                FROM qingka_wangke_zhiya_records zr 
                LEFT JOIN qingka_wangke_zhiya_config zc ON zc.id=zr.config_id 
                WHERE zr.uid='{$userrow['uid']}' 
                AND zc.category_id='{$row['fenlei']}' 
                AND zr.status=1
                ORDER BY zr.id DESC LIMIT 1");
	        if($zhiya && $zhiya['discount_rate'] > 0) {
	            $zhiya_price = round($price * $zhiya['discount_rate'], 2);
	        }
	        
	        // 4. 比较密价和质押价格，选择较低的价格
	        if($mijia && $zhiya && $zhiya['discount_rate'] > 0) {
	            if($mijia_price <= $zhiya_price) {
	                $price = $mijia_price;
	                $row['name'] = "【密价】{$row['name']}";
	            } else {
	                $price = $zhiya_price;
	                $row['name'] = "【质押优惠】{$row['name']}";
	            }
	        } else if($mijia) {
	            $price = $mijia_price;
	            $row['name'] = "【密价】{$row['name']}";
	        } else if($zhiya && $zhiya['discount_rate'] > 0) {
	            $price = $zhiya_price;
	            $row['name'] = "【质押优惠】{$row['name']}";
	        }
	        
	        // 5. 最后判断是否需要恢复原价
	        if ($price >= $price1) {
	            $price = $price1;
	            // 如果恢复原价，移除价格标记
	            $row['name'] = str_replace(['【密价】', '【质押优惠】'], '', $row['name']);
	        }
	        
	        // 添加到数据数组
	        $data[]=array(
	            'sort'=>$row['sort'],
	            'cid'=>$row['cid'],
	            'name'=>$row['name'],
	            'noun'=>$row['noun'],
	            'price'=>$price,
	            'content'=>$row['content'],
	            'status'=>$row['status'],
	            'miaoshua'=>$miaoshua
	        );
	    }
	    foreach ($data as $key => $row)
            {
                $sort[$key]  = $row['sort'];
                $cid[$key] = $row['cid'];
                $name[$key] = $row['name'];
                $noun[$key] = $row['noun'];
                $price[$key] = $row['price'];
                $info[$key] = $row['info'];
                $content[$key] = $row['content'];
                $status[$key] = $row['status'];
                $miaoshua[$key] = $row['miaoshua'];
            }
	    array_multisort($sort, SORT_ASC, $cid, SORT_DESC, $data);
	    $data=array('code'=>1,'data'=>$data);
	    exit(json_encode($data));
	break;
}
# 货源 分类 网课
switch($act){
	# 货源列表
	case 'huoyuanlist':
	    if($userrow['uid'] != '1'){
	        exit(json_encode(['code' => -1, 'msg' => '无权限']));
	    }
	    
	    $page = isset($post_data['page']) ? intval($post_data['page']) : 1;
	    $limit = isset($post_data['limit']) ? intval($post_data['limit']) : 10;
	    $offset = ($page - 1) * $limit;
	    
	    // 获取总数
	    $total = $DB->count("SELECT COUNT(*) FROM qingka_wangke_huoyuan");
	    
	    // 获取分页数据
	    $data = [];
	    $query = $DB->query("SELECT * FROM qingka_wangke_huoyuan ORDER BY hid asc LIMIT $offset,$limit");
	    while($row = $DB->fetch($query)){
	        $data[] = $row;
	    }
	    
	    exit(json_encode([
	        'code' => 1,
	        'data' => $data,
	        'current_page' => intval($page),
	        'last_page' => ceil($total / $limit),
	        'total' => intval($total),
	        'per_page' => intval($limit)
	    ]));
	break;
	# 修改货源
	case 'uphuoyuan':
		if($userrow['uid'] != 1) {
			jsonReturn(-1, "无权限");
		}
	    // 必填字段验证
	    if(empty($post_data['name']) || empty($post_data['pt'])){
	        exit(json_encode(['code' => -1, 'msg' => '名称和平台不能为空']));
	    }
	    
	    // 安全过滤
	    $data = array_map('daddslashes', $post_data);
	    
	    if($data['action'] == 'add'){
	        $sql = "INSERT INTO qingka_wangke_huoyuan (
	            pt, name, url, user, pass, token, cookie, addtime
	        ) VALUES (
	            '{$data['pt']}',
	            '{$data['name']}',
	            '{$data['url']}',
	            '{$data['user']}',
	            '{$data['pass']}',
	            '{$data['token']}',
	            '{$data['cookie']}',
	            NOW()
	        )";
	    } else {
	        $sql = "UPDATE qingka_wangke_huoyuan SET 
	            pt = '{$data['pt']}',
	            name = '{$data['name']}',
	            url = '{$data['url']}',
	            user = '{$data['user']}',
	            pass = '{$data['pass']}',
	            token = '{$data['token']}',
	            cookie = '{$data['cookie']}',
	            endtime = NOW()
	            WHERE hid = '{$data['hid']}'";
	    }
	    
	    if($DB->query($sql)){
	        exit(json_encode(['code' => 1, 'msg' => '操作成功']));
	    } else {
	        exit(json_encode(['code' => -1, 'msg' => '操作失败']));
	    }
	break;
	# 删除货源
	case 'del_huoyuan':
		if($userrow['uid'] != 1){
			jsonReturn(-1, "无权限");
		}
		$hid = intval($post_data['hid']);
		
		// 保护ID=1的记录
		if($hid == 1){
			jsonReturn(-1, "系统默认平台不能删除");
		}
		// 开始事务
		$DB->query("START TRANSACTION");
		try {
			// 获取该平台下所有分类ID
			$fenleis = $DB->query("SELECT id FROM qingka_wangke_fenlei WHERE name IN (SELECT name FROM qingka_wangke_huoyuan WHERE hid='$hid')");
			while($row = $DB->fetch($fenleis)) {
				// 删除分类下的所有网课
				$DB->query("DELETE FROM qingka_wangke_class WHERE fenlei='{$row['id']}'");
				// 删除分类
				$DB->query("DELETE FROM qingka_wangke_fenlei WHERE id='{$row['id']}'");
			}
			// 删除平台
			$DB->query("DELETE FROM qingka_wangke_huoyuan WHERE hid='$hid'");
			
			$DB->query("COMMIT");
			jsonReturn(1, "删除成功");
		} catch (Exception $e) {
			$DB->query("ROLLBACK");
			jsonReturn(-1, "删除失败:".$e->getMessage());
		}
	break;
	# 一键对接
	case 'yjdj':
		if ($userrow['uid'] != 1) {
			jsonReturn(-1, "无权限");
		}
		$hid = trim(strip_tags(daddslashes($_GET['hid'])));
		$rate = trim(strip_tags(daddslashes($_GET['price'])));
		$categoryId = trim(strip_tags(daddslashes($_GET['categoryId'])));
		$categoryName = trim(strip_tags(daddslashes($_GET['categoryName'])));
		
		// 获取货源信息
		$huoyuan = $DB->get_row("select * from qingka_wangke_huoyuan where hid='{$hid}' ");
		if(!$huoyuan) {
			jsonReturn(-1, "货源不存在");
		}
		// 调用API获取课程列表
		$data = array(
			"uid" => $huoyuan["user"], 
			"key" => $huoyuan["pass"],
			"token" => $huoyuan["token"]
		);
		// 尝试第一个接口
		$result1 = null;
		$er_url = "{$huoyuan["url"]}/api/getclass";
		$result = get_url($er_url, $data);
		$result1 = json_decode($result, true);
		
		// 如果第一个接口失败，尝试第二个接口
		if(!$result1 || !isset($result1['data'])) {
			$er_url = "{$huoyuan["url"]}/api.php?act=getclass";
			$result = get_url($er_url, $data);
			$result1 = json_decode($result, true);
		}
		// 两个接口都失败
		if(!$result1 || !isset($result1['data'])) {
			jsonReturn(-1, "获取分类列表失败，请检查接口配置");
		}
		// 检查分类是否存在
		$fenlei = $DB->get_row("select * from qingka_wangke_fenlei where name='{$categoryName}'");
		if(!$fenlei) {
			// 分类不存在,创建新分类
			$DB->query("insert into qingka_wangke_fenlei (sort,name,status,time) values ('0','{$categoryName}','1',NOW())");
			$fenlei = $DB->get_row("select * from qingka_wangke_fenlei where name='{$categoryName}' ORDER BY id DESC LIMIT 0,1");
		}
		$i = 0; // 计数器
		$update = 0; // 更新计数
		$insert = 0; // 新增计数
		
		foreach ($result1["data"] as $value) {
			if ($value['fenlei'] == $categoryId) {
				// 使用原始rate计算每个商品的价格,避免累加
				$price = round($value['price'] * $rate / 0.2, 2);
				$sort = $i + 1;
				// 检查网课是否存在
				$exists = $DB->get_row("select * from qingka_wangke_class where getnoun='{$value['cid']}' and fenlei='{$fenlei["id"]}'");
				if($exists) {
					// 更新已存在的网课
					$DB->query("update qingka_wangke_class set 
						name='{$value['name']}',
						noun='{$value['cid']}',
						queryplat='{$hid}',
						docking='{$hid}',
						price='{$price}',
						sort='{$sort}',
						content='{$value['content']}'
						where getnoun='{$value['cid']}' and fenlei='{$fenlei["id"]}'");
					$update++;
				} else {
					// 添加新网课
					$DB->query("insert into qingka_wangke_class 
						(name, getnoun, noun, fenlei, queryplat, docking, price, sort, content) 
						values 
						('{$value['name']}', '{$value['cid']}', '{$value['cid']}', '{$fenlei["id"]}', '{$hid}', '{$hid}', '{$price}', '{$sort}', '{$value['content']}')");
					$insert++;
				}
				$i++;
			}
		}
		
		$DB->query("COMMIT");
		
		// 组装返回消息
		$msg = "已上架{$categoryName}分类的项目，";
		if($insert > 0) {
			$msg .= "新增{$insert}个，";
		}
		if($update > 0) {
			$msg .= "更新{$update}个，";
		}
		$msg .= "共计".($insert + $update)."个，";
		$msg .= "并自动".($categoryName ? "使用" : "新建")."分类【{$categoryName}】，";
		$msg .= "价格、排序和内容已更新";
		jsonReturn(1, $msg);
	break;
	# 分类列表
	case 'fllist':
	    $page = isset($post_data['page']) ? intval($post_data['page']) : 1;
	    $limit = isset($post_data['limit']) ? intval($post_data['limit']) : 10;
	    $offset = ($page - 1) * $limit;
	    
	    // 获取总数
	    $total = $DB->count("SELECT COUNT(*) FROM qingka_wangke_fenlei");
	    
	    // 获取分页数据
	    $data = [];
	    $query = $DB->query("SELECT * FROM qingka_wangke_fenlei ORDER BY id asc LIMIT $offset,$limit");
	    while($row = $DB->fetch($query)){
	        $data[] = $row;
	    }
	    
	    exit(json_encode([
	        'code' => 1,
	        'data' => $data,
	        'current_page' => intval($page),
	        'last_page' => ceil($total / $limit),
	        'total' => intval($total),
	        'per_page' => intval($limit)
	    ]));
	break;
	# 获取分类列表
	case 'get_categories':
		$query = $DB->query("SELECT id,name FROM qingka_wangke_fenlei WHERE status=1 ORDER BY sort ASC");
		$data = array();
		while($row = $DB->fetch($query)) {
			$data[] = $row;
		}
		exit(json_encode([
			'code' => 1,
			'msg' => 'success',
			'data' => $data
		]));
	break;
	# 添加分类
	case 'fl':
		if($userrow['uid'] != 1){
			jsonReturn(-1, "无权限");
		}
	    $data=daddslashes($post_data['data']);
	    $active=trim(strip_tags(daddslashes(trim($post_data['active']))));
	    $id=trim(strip_tags(daddslashes(trim($data['id']))));
	    $sort=trim(strip_tags(daddslashes(trim($data['sort']))));
	    $name=trim(strip_tags(daddslashes(trim($data['name']))));  
	    $status=trim(strip_tags(daddslashes(trim($data['status']))));
		if($userrow['uid']!='1'){jsonReturn(-1,"滚！");}
        if($active=='1'){//添加
        	$DB->query("insert into qingka_wangke_fenlei (sort,name,status,time) values ('$sort','$name','1',NOW())");
        	jsonReturn(1,"添加成功");
        }elseif($active=='2'){//修改 
        	$DB->query("update qingka_wangke_fenlei set `sort`='$sort',`name`='$name',`status`='$status' where id='$id'");
        	jsonReturn(1,"修改成功");
        }else{
        	jsonReturn(-1,"不知道你在干什么");
        }
	break;
	# 删除分类
	case 'fl_del':
		if($userrow['uid'] != 1){
			jsonReturn(-1, "无权限");
		}
	    $id = daddslashes($post_data['id']);
	    // 检查分类下是否有网课
	    $count = $DB->count("SELECT COUNT(*) FROM qingka_wangke_class WHERE fenlei='$id'");
	    if($count > 0) {
	        jsonReturn(-1, "该分类下还有{$count}个网课,请先删除或转移网课后再删除分类");
	    }
	    
	    // 执行删除操作
	    if($DB->query("DELETE FROM qingka_wangke_fenlei WHERE id='$id'")) {
	        jsonReturn(1, "删除成功");
	    } else {
	        jsonReturn(-1, "删除失败,请重试");
	    }
	break;
	# 网课列表
	case 'classlist':
		if ($userrow['active'] == 0) {
			jsonReturn(-1, "账号已被封禁！");  
		}
		if($userrow['uid'] != 1){
			jsonReturn(-1, "无权限");
		}
		$page = isset($post_data['page']) ? intval($post_data['page']) : 1;
		$limit = isset($post_data['limit']) ? intval($post_data['limit']) : 10;
		$offset = ($page - 1) * $limit;
		
		// 获取搜索参数
		$searchType = isset($post_data['type']) ? trim($post_data['type']) : '';
		$keyword = isset($post_data['keyword']) ? trim($post_data['keyword']) : '';
		$status = isset($post_data['status']) ? trim($post_data['status']) : '';
		
		// 构建WHERE条件
		$where = "1=1";
		
		// 根据搜索类型和关键词构建查询条件
		if($searchType && $keyword) {
			switch($searchType) {
				case 'name':
					$where .= " AND name LIKE '%".daddslashes($keyword)."%'";
					break;
				case 'cx_name':
					$where .= " AND queryplat IN (SELECT hid FROM qingka_wangke_huoyuan WHERE name LIKE '%".daddslashes($keyword)."%')";
					break;
				case 'add_name':
					$where .= " AND docking IN (SELECT hid FROM qingka_wangke_huoyuan WHERE name LIKE '%".daddslashes($keyword)."%')";
					break;
				case 'fenlei':
					$where .= " AND fenlei IN (SELECT id FROM qingka_wangke_fenlei WHERE name LIKE '%".daddslashes($keyword)."%')";
					break;
			}
		}
		
		// 状态筛选
		if($status !== '') {
			$where .= " AND status='".daddslashes($status)."'";
		}
		
		// 获取总记录数
		$total = $DB->count("SELECT count(*) FROM qingka_wangke_class WHERE {$where}");
		
		if($userrow['uid'] == '1'){
			// 使用 LIMIT 进行分页查询
			$query = $DB->query("SELECT * FROM qingka_wangke_class WHERE {$where} ORDER BY sort ASC LIMIT $offset,$limit");
			$data = array();
			while($row = $DB->fetch($query)){
				$c = $DB->get_row("SELECT * FROM qingka_wangke_huoyuan WHERE hid='{$row['queryplat']}'");
				$d = $DB->get_row("SELECT * FROM qingka_wangke_huoyuan WHERE hid='{$row['docking']}'");
				// 联查分类名称
				$f = $DB->get_row("SELECT name FROM qingka_wangke_fenlei WHERE id='{$row['fenlei']}'");
				$row['cx_name'] = $c ? $c['name'] : ($row['queryplat'] == '0' ? '自营' : '');
				$row['add_name'] = $d ? $d['name'] : ($row['docking'] == '0' ? '自营' : '');
				$row['fenlei_name'] = $f ? $f['name'] : '未分类'; // 添加分类名称
				$data[] = $row;
			}
			
			// 计算总页数
			$last_page = ceil($total / $limit);
			
			$result = array(
				'code' => 1,
				'msg' => 'success',
				'data' => $data,
				'total' => intval($total),
				'per_page' => intval($limit),
				'current_page' => intval($page),
				'last_page' => intval($last_page)
				
			);
			exit(json_encode($result));
		} else {
			exit('{"code":-2,"msg":"无权限"}');
		}
	break;
	# 修改网课
	case 'upclass':
		if($userrow['uid'] != 1) {
			jsonReturn(-1, "无权限");
		}
		if ($userrow['active'] == 0) {
			jsonReturn(-1, "账号已被封禁！");  
		}   
		parse_str(daddslashes($post_data['data']),$row);
		if($userrow['uid']==1){
		if($row['action']=='add'){
			$DB->query("insert into qingka_wangke_class (sort,name,getnoun,noun,price,queryplat,docking,content,addtime,status,fenlei) values ('{$row['sort']}','{$row['name']}','{$row['getnoun']}','{$row['noun']}','{$row['price']}','{$row['queryplat']}','{$row['docking']}','{$row['content']}','{$date}','{$row['status']}','{$row['fenlei']}')");
			exit('{"code":1,"msg":"操作成功"}');
		}else{		   
			$DB->query("update `qingka_wangke_class` set `sort`='{$row['sort']}',`name`='{$row['name']}',`getnoun`='{$row['getnoun']}',`noun`='{$row['noun']}',`price`='{$row['price']}',`queryplat`='{$row['queryplat']}',`docking`='{$row['docking']}',`yunsuan`='{$row['yunsuan']}',`content`='{$row['content']}',`status`='{$row['status']}',`fenlei`='{$row['fenlei']}' where cid='{$row['cid']}' ");	        
			exit('{"code":1,"msg":"操作成功"}');
		}
		}else{
			exit('{"code":-2,"msg":"无权限"}');
		}
	break;
	# 批量删除平台
	case 'delclass':
		if($userrow['uid'] != 1) {
			jsonReturn(-1, "无权限");
		}
		$ids = isset($post_data['ids']) ? $post_data['ids'] : [];
		$type = isset($post_data['type']) ? $post_data['type'] : 'single';
		if(empty($ids)) {
			jsonReturn(-1, "参数错误");
		}
		// 将单个ID转换为数组格式
		if(!is_array($ids)) {
			$ids = [$ids];
		}
		// 验证所有ID是否为数字
		foreach($ids as $id) {
			if(!is_numeric($id)) {
				jsonReturn(-1, "ID格式错误");
			}
		}
		$id_str = implode(',', $ids);
		// 删除平台
		$DB->query("DELETE FROM qingka_wangke_class WHERE cid IN ($id_str)");
		
		// 删除相关的密价设置
		$DB->query("DELETE FROM qingka_wangke_mijia WHERE cid IN ($id_str)");
		
		$msg = $type == 'batch' ? "批量删除成功" : "删除成功";
		wlog($userrow['uid'], "删除平台", "删除平台ID: {$id_str}", 0);
		jsonReturn(1, $msg);
	break;
	# 删除课程或平台
	case 'cl_del':
		if ($userrow['uid'] != 1) {
			jsonReturn(-1, "无权限");
		}
		$ids = isset($post_data['ids']) ? $post_data['ids'] : [];
		if (empty($ids)) {
			jsonReturn(-1, "参数错误");
		}
		$id_str = implode(',', $ids);
		
		// 执行删除操作
		$result = $DB->query("DELETE FROM qingka_wangke_class WHERE cid IN ($id_str)");
		
		if ($result) {
			jsonReturn(1, "删除成功");
		} else {
			jsonReturn(-1, "删除失败");
		}
		break;
	# 一键上下架
	case 'toggleStatus':
		if($userrow['uid'] != 1) {
			jsonReturn(-1, "无权限");
		}
		$ids = isset($post_data['ids']) ? $post_data['ids'] : [];
		if(empty($ids)) {
			jsonReturn(-1, "参数错误");
		}
		$id_str = implode(',', $ids);
		// 切换状态
		$DB->query("UPDATE qingka_wangke_class SET status = CASE WHEN status = 1 THEN 0 ELSE 1 END WHERE cid IN ($id_str)");
		jsonReturn(1, "状态已切换成功");
		break;

	# 一键修改价格
	case 'updatePrice':
		if($userrow['uid'] != 1) {
			jsonReturn(-1, "无权限");
		}
		$ids = isset($post_data['ids']) ? $post_data['ids'] : [];
		$percentage = isset($post_data['percentage']) ? floatval($post_data['percentage']) : 1; // 默认值为1
		if(empty($ids) || $percentage < 1) { // 修改条件，允许1
			jsonReturn(-1, "参数错误");
		}
		$id_str = implode(',', $ids);
		// 更新价格
		$DB->query("UPDATE qingka_wangke_class SET price = price * $percentage WHERE cid IN ($id_str)");
		jsonReturn(1, "价格已更新成功");
	break;
	case 'getCourseList':{
		$searchType = isset($post_data['search']) ? trim($post_data['search']) : '1'; // 获取搜索类型
		$keyword = isset($post_data['keyword']) ? trim($post_data['keyword']) : ''; // 获取搜索内容
		$page = isset($post_data['page']) ? intval($post_data['page']) : 1;
		$limit = isset($post_data['limit']) ? intval($post_data['limit']) : 10;

		// 构建查询条件
		$where = "WHERE c.status=1";
		if ($keyword) {
			if ($searchType == '1') {
				// 按分类ID搜索
				$where .= " AND c.cid = '" . $DB->escape($keyword) . "'";
			} else {
				// 按平台名称搜索
				$where .= " AND c.name LIKE '%" . $DB->escape($keyword) . "%'";
			}
		}

		// 获取总记录数
		$totalResult = $DB->query("SELECT COUNT(*) as total FROM qingka_wangke_class c $where");
		$totalRow = $DB->fetch($totalResult);
		$total = intval($totalRow['total']);

		// 获取分页数据（包含分类信息）
		$rs = $DB->query("SELECT c.cid, c.name, c.price, c.sort, c.fenlei, f.name as fenlei_name 
						  FROM qingka_wangke_class c 
						  LEFT JOIN qingka_wangke_fenlei f ON c.fenlei = f.id 
						  $where 
						  ORDER BY c.sort ASC 
						  LIMIT " . ($page - 1) * $limit . ", $limit");
		$courses = array();
		while($row = $DB->fetch($rs)){
			$courses[] = array(
				'cid' => $row['cid'],
				'name' => $row['name'],
				'price' => $row['price'],
				'sort' => $row['sort'],
				'fenlei' => $row['fenlei'],
				'fenlei_name' => $row['fenlei_name'] ? $row['fenlei_name'] : '未分类'
			);
		}

		exit(json_encode(array('code'=>1, 'msg'=>'获取成功', 'data'=>array('courses' => $courses, 'total' => $total))));
	}
}
# 代理 日志	 密价
switch($act){
	# 代理列表
	case 'userlist':
	    if ($userrow['active'] == 0) {  
	        jsonReturn(-1, "账号已被封禁！");  
	    }
	    $type = intval($post_data['type']);
	    $keyword = trim(strip_tags(daddslashes($post_data['keyword'])));
	    $page = intval($post_data['page']);
	    if($page < 1) $page = 1;
	    $limit = 10;
	    $start = ($page-1) * $limit;
	    
	    if($userrow['uid'] == 1) {
	        $where = "1=1"; // 管理员可以看所有
	    } else {
	        $where = "uuid='{$userrow['uid']}'"; // 普通用户只能看自己的下级
	    }
	    
	    // 搜索条件
	    if(!empty($keyword)){
	        switch($type){
	            case 1: $where .= " AND uid='$keyword'"; break;
	            case 2: $where .= " AND user LIKE '%$keyword%'"; break;
	            case 3: $where .= " AND yqm='$keyword'"; break;
	            case 4: $where .= " AND name LIKE '%$keyword%'"; break;
	            case 5: $where .= " AND addprice='$keyword'"; break;
	        }
	    }
	    
	    // 获取总数
	    $total = $DB->count("SELECT count(*) from qingka_wangke_user WHERE {$where}");
	    
	    // 获取当前页数据
	    $data = array();
	    $rs = $DB->query("SELECT * FROM qingka_wangke_user WHERE {$where} ORDER BY uid DESC LIMIT $start,$limit");
	    while($row = $DB->fetch($rs)){
	        $data[] = array(
	            'uid' => $row['uid'],
	            'name' => $row['name'],
	            'user' => $row['user'],
	            'money' => $row['money'],
	            'zcz' => $row['zcz'],
	            'addprice' => $row['addprice'],
	            'active' => $row['active'],
	            'yqm' => $row['yqm'],
	            'kuahu' => $row['kuahu']
	        );
	    }
	    
	    $result = array(
	        'code' => 1,
	        'msg' => 'success',
	        'data' => $data,
	        'total' => intval($total),
	        'current_page' => intval($page),
	        'per_page' => intval($limit)
	    );
	    exit(json_encode($result));
	break;
	# 代理添加
    case 'adduser':
	    if($conf['user_htkh']=='0'){
	    	jsonReturn(-1,"暂停开户，具体开放时间等通知！");
	    }
        parse_str(daddslashes($post_data['data']),$row);//将字符串解析成多个变量
        $type=daddslashes($post_data['type']);
        $row['user'] = trim($row['user']); 
        $row['pass'] = trim($row['pass']); 
        if($row['name']=='' || $row['user']==''|| $row['pass']==''||$row['addprice']==''){
        	exit('{"code":-2,"msg":"所有项目不能为空"}');
        }
        if(!preg_match('/[1-9]([0-9]{4,10})/', $row['user']))exit('{"code":-1,"msg":"账号必须为QQ号"}');
        if($DB->get_row("select * from qingka_wangke_user where user='{$row['user']}' ")){
	  	    exit('{"code":-1,"msg":"该账号已存在"}');
	    }
	    if($DB->get_row("select * from qingka_wangke_user where name='{$row['name']}' ")){
	  	    exit('{"code":-1,"msg":"该昵称已存在"}');
	    }		

		if($row['addprice']<$userrow['addprice']){
			exit('{"code":-1,"msg":"费率不能比自己低哦"}');
		}
		
		if($row['addprice']*100 % 5 !=0){
    		jsonReturn(-1,"请输入单价为0.05的倍数");
	    }
	    if($row['addprice']<0.2){
    		jsonReturn(-1,"费率不合法！");
	    }

		$cz=0;
		$h=$DB->query("select * from qingka_wangke_dengji");
		while($row1=$DB->fetch($h)){
			if($row['addprice']==$row1['rate']){
				if ($row1['addkf']==1) {
				$cz=$row1['money'];
				}
			}
			
		}
		$kochu=round($cz*($userrow['addprice']/$row['addprice']),2);//充值 	
		$kochu2=$kochu+$conf['user_ktmoney'];
		if($type!=1){
			jsonReturn(1,"开通扣{$conf['user_ktmoney']}积分开户费，并自动给下级充值{$cz}积分，将扣除{$kochu}余额");
		}
		if($userrow['money']>=$kochu2){
			$DB->query("insert into qingka_wangke_user (uuid,user,pass,name,addprice,addtime) values ('{$userrow['uid']}','{$row['user']}','{$row['pass']}','{$row['name']}','{$row['addprice']}','$date') ");
			$DB->query("update qingka_wangke_user set `money`=`money`-'{$conf['user_ktmoney']}' where uid='{$userrow['uid']}' ");
			wlog($userrow['uid'],"添加商户","添加商户{$row['user']}成功!扣费{$conf['user_ktmoney']}积分!","-{$conf['user_ktmoney']}");          
			if($cz!=0){
				$DB->query("update qingka_wangke_user set money='$cz',zcz=zcz+'$cz' where user='{$row['user']}' ");
				$DB->query("update qingka_wangke_user set `money`=`money`-'$kochu' where uid='{$userrow['uid']}' ");
				wlog($userrow['uid'],"代理充值","成功给账号为[{$row['user']}]的靓仔充值{$cz}积分,扣除{$kochu}积分",-$kochu);
				$is=$DB->get_row("select uid from qingka_wangke_user where user='{$row['user']}' limit 1");
				wlog($is['uid'],"上级充值","你上面的靓仔[{$userrow['name']}]成功给你充值{$cz}积分",+$cz);
			}
			exit('{"code":1,"msg":"添加成功"}');
		}else{ 
			jsonReturn(-1,"余额不足开户，开户需扣除开户费{$conf['user_ktmoney']}积分，及余额{$kochu}积分");		    	
		}
		
    break;
	# 代理充值
	case 'userjk':
		// 参数处理
		$uid = trim(strip_tags(daddslashes($post_data['uid'])));
		$money = trim(strip_tags(daddslashes($post_data['money'])));
		
		// 获取目标用户信息
		$row = $DB->get_row("select * from qingka_wangke_user where uid='$uid' limit 1");
		if(!$row) {
			jsonReturn(-1, "充值用户不存在");
		}
		
		// 基础验证
		if(!preg_match('/^[0-9.]+$/', $money)) {
			jsonReturn(-1, "请输入正确的充值金额");
		}
		
		if($userrow['uid'] == $uid) {
			jsonReturn(-1, "不能给自己充值");
		}
		
		// 权限验证
		if($row['uuid'] != $userrow['uid'] && $userrow['uid'] != 1) {
			jsonReturn(-1, "只能给自己的下级用户充值");
		}
		
		// 金额验证
		if($money < 10 && $userrow['uid'] != 1) {
			jsonReturn(-1, "最低充值金额为10积分");
		}
		
		// 计算实际扣费金额
		$kochu = round($money * ($userrow['addprice'] / $row['addprice']), 2);
		if($kochu == 0) {
			jsonReturn(-1, "计算扣费金额有误,请重试");
		}
		
		// 余额验证
		if($userrow['money'] < $kochu) {
			jsonReturn(-1, "您的余额不足,需要 {$kochu} 积分");
		}
		
		// 执行充值
		$wdkf = round($userrow['money'] - $kochu, 2); // 我的余额
		$xjkf = round($row['money'] + $money, 2);     // 下级余额
		
		// 数据库操作
		$DB->query("update qingka_wangke_user set money='$wdkf' where uid='{$userrow['uid']}' ");
		$DB->query("update qingka_wangke_user set money='$xjkf',zcz=zcz+'$money' where uid='$uid' ");
		
		// 记录日志
		wlog($userrow['uid'], "代理充值", "成功给用户 [{$row['user']}] 充值 {$money} 积分,扣除 {$kochu} 积分", -$kochu);
		wlog($row['uid'], "收到充值", "用户 {$userrow['name']} 给您充值了 {$money} 积分", +$money);
		
		jsonReturn(1, "充值成功,实际扣除 {$kochu} 积分");
	break;
	# 代理扣款
	case 'userkc':
	    // 权限验证 - 必须是管理员
	    if($userrow['uid'] != 1) {
	        jsonReturn(-1, "此功能仅管理员可使用");
	    } 
	    // 参数处理
	    $uid = trim(strip_tags(daddslashes($post_data['uid'])));
	    $money = trim(strip_tags(daddslashes($post_data['money'])));  
	    // 获取目标用户信息
	    $row = $DB->get_row("select * from qingka_wangke_user where uid='$uid' limit 1");
	    if(!$row) {
	        jsonReturn(-1, "扣款用户不存在");
	    }
	    
	    // 基础验证
	    if(!preg_match('/^[0-9.]+$/', $money)) {
	        jsonReturn(-1, "请输入正确的扣款金额");
	    }
	    
	    if($money <= 0) {
	        jsonReturn(-1, "扣款金额必须大于0");
	    }
	    
	    if($userrow['uid'] == $uid) {
	        jsonReturn(-1, "不能给自己扣款");
	    }
	    
	    // 验证用户余额是否足够
	    if($row['money'] < $money) {
	        jsonReturn(-1, "用户余额不足,当前余额: {$row['money']} 积分");
	    }
	    
	    // 计算扣款金额
	    $kochu = $money;
	    
	    // 计算新余额
	    $wdkf = round($userrow['money'] + $kochu, 2);  // 管理员余额增加
	    $xjkf = round($row['money'] - $money, 2);      // 用户余额减少
	    
	    // 更新管理员余额
	    $DB->query("UPDATE qingka_wangke_user SET money='$wdkf' WHERE uid='{$userrow['uid']}'");
	    
	    // 更新用户余额
	    $DB->query("UPDATE qingka_wangke_user SET money='$xjkf',zcz=zcz-'$money' WHERE uid='$uid'");
	    
	    // 记录日志
	    wlog($userrow['uid'], "管理员扣款", "从用户 [{$row['user']}] 扣除 {$kochu} 积分", +$kochu);
	    wlog($row['uid'], "被扣款", "管理员 {$userrow['name']} 扣除了您 {$money} 积分", -$money);
	    
	    jsonReturn(1, "成功扣除 {$money} 积分");
	break;
	# 代理改价
	case 'usergj':
	    parse_str(daddslashes($post_data['data']),$row);
	    $uid=trim(strip_tags(daddslashes(trim($row['uid']))));
	    $addprice=trim(strip_tags(daddslashes($row['addprice'])));
	    $type=trim(strip_tags(daddslashes($post_data['type'])));
	    if(!preg_match('/^[0-9.]+$/', $addprice))exit('{"code":-1,"msg":"费率不合法"}');
	    
        $row=$DB->get_row("select * from qingka_wangke_user where uid='$uid' limit 1");
	    if($row['uuid']!=$userrow['uid'] && $userrow['uid']!=1){
	    	exit('{"code":-1,"msg":"该用户你的不是你的下级,无法修改价格！"}');
	    }
	    if($userrow['uid']==$uid){
	    	exit('{"code":-1,"msg":"自己不能给自己改价哦！"}');
	    }
	    if($userrow['addprice']>$addprice){
	    	exit('{"code":-1,"msg":"你下级的费率不能低于你哦！"}');
	    }


    	if($addprice*100 % 5 !=0){
    		jsonReturn(-1,"请输入单价为0.05的倍数");
	    }
  
		if($addprice==$row['addprice']){
			jsonReturn(-1,"该商户已经是{$addprice}费率了，你还修改啥");
		}				
		if($addprice>$row['addprice'] && $userrow['uid']!=1){
			jsonReturn(-1,"下调费率，请联系管理员！");
		}
		if($addprice<'0.2' && $userrow['uid']!=1){
			exit('{"code":-1,"msg":"你在干什么？"}');
		}
		
		//降价扣费计算：下级余额 /当前费率 *修改费率 ；
		$money=round($row['money']/$row['addprice']*$addprice,2);//涨降价余额变动,,自动调费
        $money1=$money-$row['money'];//日志显示变动余额
		$cz=0;
		$h=$DB->query("select * from qingka_wangke_dengji");
		while($row1=$DB->fetch($h)){
		    if($addprice==$row1['rate']){
		        if ($row1['gjkf']==1) {
			        $cz=$row1['money'];
		        }
		    }
		}
		$kochu=round($cz*($userrow['addprice']/$addprice),2);//充值	
		$kochu2=$kochu+$money+0;
        if($type!=1){
        	jsonReturn(1,"改价手续费0积分，并自动给下级[UID:{$uid}]充值{$cz}积分，将扣除{$kochu}余额");
        }

		if($userrow['money']<$kochu2){
           jsonReturn(-1,"余额不足,改价需扣0积分手续费,及余额{$kochu}积分");	
	    }else{
	       $DB->query("update qingka_wangke_user set money=money-0 where uid='{$userrow['uid']}' ");	          
           $DB->query("update qingka_wangke_user set money='$money',addprice='$addprice' where uid='$uid' ");//调费       
		   wlog($userrow['uid'],"修改费率","修改代理{$row['name']},费率：{$addprice},扣除手续费0积分","-0");
           wlog($uid,"修改费率","{$userrow['name']}修改你的费率为：{$addprice},系统根据比例自动调整价格",$money1);
          if($cz!=0){
          	$DB->query("update qingka_wangke_user set money=money-'{$kochu}' where uid='{$userrow['uid']}' ");//我的扣费
		    $DB->query("update qingka_wangke_user set money=money+'{$cz}',zcz=zcz+'$cz' where uid='$uid' ");//下级增加	    
		    wlog($userrow['uid'],"代理充值","成功给账号为[{$row['user']}]的靓仔充值{$cz}积分,扣除{$kochu}积分",-$kochu);
		    wlog($uid,"上级充值","{$userrow['name']}成功给你充值{$cz}积分",+$cz);
          }
          exit('{"code":1,"msg":"改价成功"}');	    	
	    }  
	break;
	# 重置密码
	case 'user_czmm':
	    $uid=trim(strip_tags(daddslashes($post_data['uid'])));
	    if($userrow['uid']==$uid){
	    	jsonReturn(-1,"自己不能给自己重置哦！");
	    }
	    $row=$DB->get_row("select * from qingka_wangke_user where uid='$uid' limit 1");
	    if($row['uuid']!=$userrow['uid'] && $userrow['uid']!=1){
	    	exit('{"code":-1,"msg":"该用户你的不是你的下级,无法修改价格！"}');
	    }else{
	    	$DB->query("update qingka_wangke_user set pass='123456' where uid='{$uid}' ");
	    	wlog($row['uid'],"重置密码","成功重置UID为{$uid}的密码为123456",0);
	    	jsonReturn(1,"成功重置密码为123456");
	    }  
	break;
	case 'khcz':
	    $uid=trim(strip_tags(daddslashes($post_data['uid'])));
	    $money=trim(strip_tags(daddslashes($post_data['money'])));
	    if(!preg_match('/^[0-9.]+$/', $money)){
	        exit('{"code":-1,"msg":"充值金额不合法"}');
	    }
	    if($conf['khkg'] !='1' || $userrow['money'] < $conf['khyue'] || $userrow['addprice']!=0.2){
	    	exit('{"code":-1,"msg":"跨户未开启或当前不符合要求"}');
	    }
	    if($money<10 && $userrow['uid']!=1){
	    	exit('{"code":-1,"msg":"最低充值10元"}');
	    }
        $row=$DB->get_row("select * from qingka_wangke_user where uid='$uid' limit 1");
	    if($userrow['uid']==$uid){
	    	exit('{"code":-1,"msg":"自己不能给自己充值哦"}');
	    }
	    $kochu=round($money*($userrow['addprice']/$row['addprice']),2);	
	    if($userrow['money']<$kochu){
	    	exit('{"code":-1,"msg":"您当前余额不足,无法充值"}');
	    }
	    if($kochu==0){
	    	exit('{"code":-1,"msg":""}');
	    }
	    $wdkf=round($userrow['money']-$kochu,2);
	    $xjkf=round($row['money']+$money,2); 
	    $DB->query("update qingka_wangke_user set money='$wdkf' where uid='{$userrow['uid']}' ");//我的扣费
	    $DB->query("update qingka_wangke_user set money='$xjkf',zcz=zcz+'$money' where uid='$uid' ");//下级增加	    
	    wlog($userrow['uid'],"跨户充值","成功给账号为[{$row['user']}]的靓仔充值{$money}元,扣除{$kochu}元",-$kochu);
	    wlog($row['uid'],"跨户充值","{$userrow['name']}成功给你充值{$money}元",+$money);
	    exit('{"code":1,"msg":"跨户充值'.$money.'元成功,实际扣费'.$kochu.'元"}');
	break;
	# 代理封禁
	case 'user_ban':
		if($userrow['uid']!=1){
			jsonReturn(-1,"无权限");
		 }
	    $uid=trim(strip_tags(daddslashes($post_data['uid'])));
	    $active=trim(strip_tags(daddslashes($post_data['active'])));
	    if ($uid == 1) {  
			jsonReturn(-1, "无权限");
		}  
         if($active==1){
         	$a=0;
         	$b="封禁商户";
         }else{
         	$a=1;
         	$b="解封商户";
         }
    	$DB->query("update qingka_wangke_user set active='$a' where uid='{$uid}' ");
    	wlog($userrow['uid'],$b,"{$b}[UID {$uid}]成功",0);
    	jsonReturn(1,"操作成功");
	break;
	# 日志列表
	# 日志列表
	case 'loglist':
	    // 分页参数处理
	    $page = isset($post_data['page']) ? intval($post_data['page']) : 1;
	    $limit = isset($post_data['limit']) ? intval($post_data['limit']) : 10;
	    $offset = ($page - 1) * $limit;
	    
	    // 搜索参数处理和过滤
	    $type = isset($post_data['type']) ? daddslashes(trim($post_data['type'])) : '';
	    $types = isset($post_data['types']) ? daddslashes(trim($post_data['types'])) : '';
	    $qq = isset($post_data['qq']) ? daddslashes(trim($post_data['qq'])) : '';
		if($userrow['uid'] !=1 ){
    	    // 基础查询条件
    	    $where = ["uid='" . $userrow['uid'] . "'"];
		}else{
   	        $where = ["1=1"];
		}
	    
	    // 类型筛选
	    if($type && $type != '所有') {
	        $where[] = "type='" . $type . "'";
	    }
	    
	    // 搜索条件构建
	    if($types && $qq) {
	        switch($types) {
	            case '1':
	                if(is_numeric($qq)) {
	                    $where[] = "uid='" . intval($qq) . "'";
	                }
	                break;
	            case '2':
	                $where[] = "text LIKE '%" . $qq . "%'";
	                break;
	            case '3':
	                if(is_numeric($qq)) {
	                    $where[] = "money='" . floatval($qq) . "'";
	                }
	                break;
	            case '4':
	                if(preg_match('/^\d{4}-\d{2}-\d{2}/', $qq)) {
	                    $where[] = "addtime LIKE '" . $qq . "%'";
	                }
	                break;
	        }
	    }
	    
	    // 组合WHERE条件
	    $whereStr = implode(' AND ', $where);
	    
	    // 获取总数
	    $total = $DB->count("SELECT COUNT(*) FROM qingka_wangke_log WHERE {$whereStr}");
	    
	    // 获取分页数据
	    $data = [];
	    $query = $DB->query("SELECT * FROM qingka_wangke_log WHERE {$whereStr} ORDER BY id DESC LIMIT {$offset},{$limit}");
	    while($row = $DB->fetch($query)) {
	        $data[] = $row;
	    }
	    
	    exit(json_encode([
	        'code' => 1,
	        'data' => $data,
	        'current_page' => intval($page),
	        'last_page' => ceil($total / $limit),
	        'total' => intval($total),
	        'per_page' => intval($limit)
	    ]));
	break;
	
	# 等级列表
	case 'adddjlist':
	    $a=$DB->query("select * from qingka_wangke_dengji where status=1 and rate>='{$userrow['addprice']}' order by sort desc");
	    while($row=$DB->fetch($a)){
	   	   $data[]=array(
	   	        'sort'=>$row['sort'],
   	            'name'=>$row['name'],
	   	        'rate'=>$row['rate'],
	   	   );
	    }
	    foreach ($data as $key => $row)
            {
                $sort[$key]  = $row['sort'];
                $name[$key] = $row['name'];
                $rate[$key] = $row['rate'];
            }
	    array_multisort($sort, SORT_ASC, $rate, SORT_ASC, $data);
	    $data=array('code'=>1,'data'=>$data);
	    exit(json_encode($data));
	break;
	# 等级列表
	case 'djlist':
	    if($userrow['uid']!=1){
			jsonReturn(-1,"无权限");
		 }
	    $page = isset($post_data['page']) ? intval($post_data['page']) : 1;
	    $limit = isset($post_data['limit']) ? intval($post_data['limit']) : 10;
	    $offset = ($page - 1) * $limit;
	    
	    // 获取总数
	    $total = $DB->count("SELECT COUNT(*) FROM qingka_wangke_dengji");
	    
	    // 获取分页数据
	    $data = [];
	    $query = $DB->query("SELECT * FROM qingka_wangke_dengji ORDER BY sort asc LIMIT $offset,$limit");
	    while($row = $DB->fetch($query)){
	        $data[] = $row;
	    }
	    
	    exit(json_encode([
	        'code' => 1,
	        'data' => $data,
	        'current_page' => intval($page),
	        'last_page' => ceil($total / $limit),
	        'total' => intval($total),
	        'per_page' => intval($limit)
	    ]));
	break;
	# 添加等级
	case 'dj':
		if($userrow['uid']!=1){
			jsonReturn(-1,"无权限");
		 }
	    $data=daddslashes($post_data['data']);
	    $active=trim(strip_tags(daddslashes(trim($post_data['active']))));
	    $id=trim(strip_tags(daddslashes(trim($data['id']))));
	    $sort=trim(strip_tags(daddslashes(trim($data['sort']))));
	    $name=trim(strip_tags(daddslashes(trim($data['name']))));  
	    $rate=trim(strip_tags(daddslashes(trim($data['rate']))));
	    $money=trim(strip_tags(daddslashes(trim($data['money']))));
	    $status=trim(strip_tags(daddslashes(trim($data['status']))));
	    $addkf=trim(strip_tags(daddslashes(trim($data['addkf']))));
	    $gjkf=trim(strip_tags(daddslashes(trim($data['gjkf']))));
		if($userrow['uid']!='1'){jsonReturn(-1,"滚！");}
        if($active=='1'){//添加
        	$DB->query("insert into qingka_wangke_dengji (sort,name,rate,money,addkf,gjkf,status,time) values ('$sort','$name','$rate','$money','$addkf','$gjkf','1',NOW())");
        	jsonReturn(1,"添加成功");
        }elseif($active=='2'){//修改 
        	$DB->query("update qingka_wangke_dengji set `sort`='$sort',`name`='$name',`rate`='$rate',`money`='$money',`addkf`='$addkf',`gjkf`='$gjkf',`status`='$status' where id='$id'");
        	jsonReturn(1,"修改成功");
        }else{
        	jsonReturn(-1,"不知道你在干什么");
        }
	break;
	# 删除等级
	case 'dj_del':
		if($userrow['uid']!=1){
			jsonReturn(-1,"无权限");
		 }
	    $id=daddslashes($post_data['id']);
    	$DB->query("delete from qingka_wangke_dengji where id='$id' ");
    	jsonReturn(1,"删除成功");
	break;
	# 密价列表
	case 'mijialist':
	    if($userrow['uid']!=1){
			jsonReturn(-1,"无权限");
		 }  
	    $page = isset($post_data['page']) ? intval($post_data['page']) : 1;
	    $limit = isset($post_data['limit']) ? intval($post_data['limit']) : 10;
	    $type = isset($post_data['type']) ? intval($post_data['type']) : 0;
	    $keyword = isset($post_data['keyword']) ? trim($post_data['keyword']) : '';
	    $uid = isset($post_data['uid']) && !empty($post_data['uid']) ? intval($post_data['uid']) : 0;
	    
	    $where = "1=1";
	    
	    // 搜索条件
	    if($keyword != '') {
	        switch($type) {
	            case 1: // 按用户ID搜索
	                $where .= " AND a.uid='$keyword'";
	                break;
	            case 2: // 按课程名称搜索
	                $where .= " AND b.name LIKE '%$keyword%'";
	                break;
	        }
	    }
	    
	    // UID筛选 - 如果uid存在且大于0则添加条件,否则查询所有
	    if($uid > 0) {
	        $where .= " AND a.uid='$uid'";
	    }
	    
	    $offset = ($page - 1) * $limit;
	    
	    // 获取总数
	    $total = $DB->count("SELECT COUNT(*) FROM qingka_wangke_mijia a LEFT JOIN qingka_wangke_class b ON b.cid=a.cid WHERE {$where}");
	    
	    // 获取分页数据
	    $data = [];
	    $query = $DB->query("SELECT a.*,b.name FROM qingka_wangke_mijia a LEFT JOIN qingka_wangke_class b ON b.cid=a.cid WHERE {$where} ORDER BY a.mid DESC LIMIT $offset,$limit");
	    while($row = $DB->fetch($query)){
	        $data[] = $row;
	    }
	    
	    exit(json_encode([
	        'code' => 1,
	        'data' => $data,
	        'current_page' => intval($page),
	        'last_page' => ceil($total / $limit),
	        'total' => intval($total),
	        'per_page' => intval($limit)
	    ]));
	break;
	# 添加密价
	case 'mijia':
		if($userrow['uid']!=1){
			jsonReturn(-1,"无权限");
		 }
	    $data=daddslashes($post_data['data']);
	    $active=trim(strip_tags(daddslashes(trim($post_data['active']))));
	    $uid=trim(strip_tags(daddslashes(trim($data['uid']))));  
	    $mid=trim(strip_tags(daddslashes(trim($data['mid']))));
	    $mode=trim(strip_tags(daddslashes(trim($data['mode']))));
	    $cid=trim(strip_tags(daddslashes(trim($data['cid']))));
	    $price=trim(strip_tags(daddslashes(trim($data['price']))));
		if($userrow['uid']!='1'){jsonReturn(-1,"不知道你在干什么");}
        if($active=='1'){//添加
        	$DB->query("insert into qingka_wangke_mijia (uid,cid,mode,price,addtime) values ('$uid','$cid','$mode','$price',NOW())");
        	jsonReturn(1,"添加成功");
        }elseif($active=='2'){//修改
        	$DB->query("update qingka_wangke_mijia set `price`='$price',`mode`='$mode',`uid`='$uid',`cid`='$cid' where mid='$mid' ");
        	jsonReturn(1,"修改成功");
        }else{
        	jsonReturn(-1,"不知道你在干什么");
        }
	break;
	# 删除密价
	case 'mijia_del':
		if($userrow['uid']!=1){
			jsonReturn(-1,"无权限");
		}
	    $mid=daddslashes($post_data['mid']);
        if($userrow['uid']!='1'){jsonReturn(-1,"滚");}
    	$DB->query("delete from qingka_wangke_mijia where mid='$mid' ");
    	jsonReturn(1,"删除成功");
	break;
}

# 公告管理
switch($act){
    # 公告列表
    case 'gonggao_list':
        $page = isset($post_data['page']) ? intval($post_data['page']) : 1;
        $limit = isset($post_data['limit']) ? intval($post_data['limit']) : 10;
        $offset = ($page - 1) * $limit;
        
        // 获取查询条件
        $keyword = isset($post_data['keyword']) ? trim(daddslashes($post_data['keyword'])) : '';
        $status = isset($post_data['status']) ? trim(daddslashes($post_data['status'])) : '';
        
        // 构建查询条件
        $where = "1=1";
        if(!empty($keyword)) {
            $where .= " AND title LIKE '%$keyword%'";
        }
        if($status !== '') {
            $where .= " AND status='$status'";
        }
        
        // 获取总记录数
        $total = $DB->count("SELECT COUNT(*) FROM qingka_wangke_gonggao WHERE $where");
        
        // 获取分页数据
        $data = [];
        $query = $DB->query("SELECT g.*, u.name AS username 
                           FROM qingka_wangke_gonggao g 
                           LEFT JOIN qingka_wangke_user u ON g.uid=u.uid 
                           WHERE $where 
                           ORDER BY g.zhiding DESC, g.id DESC 
                           LIMIT $offset,$limit");
        
        while($row = $DB->fetch($query)){
            $data[] = $row;
        }
        
        exit(json_encode([
            'code' => 1,
            'data' => $data,
            'total' => intval($total),
            'current_page' => intval($page),
            'per_page' => intval($limit)
        ]));
    break;
    
    # 添加或修改公告
    case 'gonggao_save':
        if($userrow['uid'] != 1) {
            jsonReturn(-1, "无权限");
        }
        
        $id = isset($post_data['id']) ? intval($post_data['id']) : 0;
        $title = trim(strip_tags(daddslashes($post_data['title'])));
        $content = trim(daddslashes($post_data['content']));
        $status = isset($post_data['status']) ? intval($post_data['status']) : 0;
        $zhiding = isset($post_data['zhiding']) ? intval($post_data['zhiding']) : 0;
        
        if(empty($title)) {
            jsonReturn(-1, "标题不能为空");
        }
        
        if(empty($content)) {
            jsonReturn(-1, "内容不能为空");
        }
        
        if($id > 0) { // 修改
            $DB->query("UPDATE qingka_wangke_gonggao SET 
                title='$title', 
                content='$content', 
                time=NOW(), 
                status='$status', 
                zhiding='$zhiding' 
                WHERE id='$id'");
            wlog($userrow['uid'], "修改公告", "修改公告ID: {$id}", 0);
            jsonReturn(1, "修改成功");
        } else { // 新增
            $DB->query("INSERT INTO qingka_wangke_gonggao (title, content, time, uid, status, zhiding) 
                VALUES ('$title', '$content', NOW(), '{$userrow['uid']}', '$status', '$zhiding')");
            wlog($userrow['uid'], "添加公告", "添加公告: {$title}", 0);
            jsonReturn(1, "添加成功");
        }
    break;
    
    # 删除公告
    case 'gonggao_delete':
        if($userrow['uid'] != 1) {
            jsonReturn(-1, "无权限");
        }
        
        $id = isset($post_data['id']) ? intval($post_data['id']) : 0;
        
        if($id <= 0) {
            jsonReturn(-1, "参数错误");
        }
        
        $DB->query("DELETE FROM qingka_wangke_gonggao WHERE id='$id'");
        wlog($userrow['uid'], "删除公告", "删除公告ID: {$id}", 0);
        jsonReturn(1, "删除成功");
    break;
    
    # 更新公告状态
    case 'gonggao_status':
        if($userrow['uid'] != 1) {
            jsonReturn(-1, "无权限");
        }
        
        $id = isset($post_data['id']) ? intval($post_data['id']) : 0;
        $status = isset($post_data['status']) ? intval($post_data['status']) : 0;
        
        if($id <= 0) {
            jsonReturn(-1, "参数错误");
        }
        
        $DB->query("UPDATE qingka_wangke_gonggao SET status='$status' WHERE id='$id'");
        wlog($userrow['uid'], "更新公告状态", "更新公告ID: {$id}, 状态: {$status}", 0);
        jsonReturn(1, "更新成功");
    break;
    
    # 更新公告置顶状态
    case 'gonggao_zhiding':
        if($userrow['uid'] != 1) {
            jsonReturn(-1, "无权限");
        }
        
        $id = isset($post_data['id']) ? intval($post_data['id']) : 0;
        $zhiding = isset($post_data['zhiding']) ? intval($post_data['zhiding']) : 0;
        
        if($id <= 0) {
            jsonReturn(-1, "参数错误");
        }
        
        $DB->query("UPDATE qingka_wangke_gonggao SET zhiding='$zhiding' WHERE id='$id'");
        wlog($userrow['uid'], "更新公告置顶", "更新公告ID: {$id}, 置顶: {$zhiding}", 0);
        jsonReturn(1, "更新成功");
    break;
    
    # 获取前台公告列表（用于首页展示）
    case 'get_gonggao':
        $limit = isset($post_data['limit']) ? intval($post_data['limit']) : 5;
        
        // 只查询状态为启用的公告
        $query = $DB->query("SELECT id, title, time, zhiding FROM qingka_wangke_gonggao 
                           WHERE status=1 
                           ORDER BY zhiding DESC, id DESC 
                           LIMIT $limit");
        $data = [];
        while($row = $DB->fetch($query)){
            $data[] = $row;
        }
        
        jsonReturn(1, "获取成功", $data);
    break;
    
    # 获取公告详情
    case 'gonggao_detail':
        $id = isset($post_data['id']) ? intval($post_data['id']) : 0;
        
        if($id <= 0) {
            jsonReturn(-1, "参数错误");
        }
        
        $gonggao = $DB->get_row("SELECT * FROM qingka_wangke_gonggao WHERE id='$id'");
        if(!$gonggao) {
            jsonReturn(-1, "公告不存在");
        }
        
        jsonReturn(1, "获取成功", $gonggao);
    break;
}

# 后台管理
switch($act){
	# 获取上级信息
	case 'upinfo':
		$sjid = $userrow['uuid'];
		if(empty($sjid)) {
			exit(json_encode(['code' => -1, 'msg' => '暂无上级信息']));
		}
		
		$sj = $DB->get_row("select * from qingka_wangke_user where uid='$sjid' limit 1");
		if(!$sj) {
			exit(json_encode(['code' => -1, 'msg' => '上级信息不存在']));
		}
		
		$data = [
			'user' => $sj['user'],
			'yqm' => $sj['yqm'],
			'money' => $sj['money'],
			'notice' => $sj['notice']
		];
		
		exit(json_encode([
			'code' => 1,
			'msg' => 'success',
			'data' => $data,
			'myNotice' => $userrow['notice']
		]));
	break;
	# 修改密码
	case 'passwd':
		if ($userrow['active'] == 0) {  
			jsonReturn(-1, "账号已被封禁！");  
		}  
		$oldpass=trim(strip_tags(daddslashes($post_data['oldpass'])));
		$newpass=trim(strip_tags(daddslashes($post_data['newpass'])));  
		if($oldpass!=$userrow['pass']) {
		exit('{"code":-1,"msg":"原密码错误"}');
		}
		if($newpass==''){
			exit('{"code":-1,"msg":"新密码不能为空"}');
		}
		$sql="update `qingka_wangke_user` set `pass` ='{$newpass}' where `uid`='{$userrow['uid']}'";
		if($DB->query($sql)){
			exit('{"code":1,"msg":"修改成功,请牢记密码"}');
		}else{
			exit('{"code":-1,"msg":"修改失败"}');
		}
	break;
	# 修改配置
	case 'webset':
		if ($userrow['active'] == 0) {  
			jsonReturn(-1, "账号已被封禁！");  
		}  
		
		if ($userrow['uid'] != 1) {
			jsonReturn(-1, "无权限操作");
		}
		$data = $post_data;
		if(empty($data)) {
			jsonReturn(-1, "提交数据不能为空");
		}
		
		foreach($data as $k => $value){
			// 特殊字段加密处理
			if(in_array($k, ['dklcookie', 'nanatoken', 'akcookie', 'vpercookie'])){
				$value = authcode($value, 'ENCODE', 'qingka');
			}
			// 防SQL注入
			$k = daddslashes($k);
			$value = daddslashes($value);
			// 更新配置
			$DB->query("UPDATE `qingka_wangke_config` SET k='{$value}' WHERE v='{$k}'");
		}
		
		jsonReturn(1, "修改成功");
	break;
	# 设置邀请码
	case 'szyqm':
		if ($userrow['active'] == 0) {  
			jsonReturn(-1, "账号已被封禁！");  
		}  
		$uid=trim(strip_tags(daddslashes($post_data['uid'])));  
		$yqm=trim(strip_tags(daddslashes($post_data['yqm'])));	   
		if(strlen($yqm)<4){
			jsonReturn(-1,"邀请码最少4位，且必须为数字！");
		}
		if(!is_numeric($yqm)){
				jsonReturn(-1,"请正确输入邀请码，必须为数字");
		}
		if($DB->get_row("select * from qingka_wangke_user where yqm='$yqm' ")){
				jsonReturn(-1,"该邀请码已被使用，请换一个");
		}	   
		$a=$DB->get_row("select * from qingka_wangke_user where uid='$uid' ");
		if($userrow['uid']=='1'){
				$DB->query("update qingka_wangke_user set yqm='{$yqm}' where uid='$uid' ");
				wlog($userrow['uid'],"设置邀请码","给下级设置邀请码{$yqm}成功",'0');
				jsonReturn(1,"设置成功");
			//}elseif($userrow['uid']==$a['uuid'] && $userrow['addprice']=='1'){
		}elseif($userrow['uid']==$a['uuid']){
				$DB->query("update qingka_wangke_user set yqm='{$yqm}' where uid='$uid' ");
				wlog($userrow['uid'],"设置邀请码","给下级设置邀请码{$yqm}成功",'0');
				jsonReturn(1,"设置成功");
		}else{
				jsonReturn(-1,"无权限");
		}
	break;
	# 设置邀请费率
	case 'yqprice': 
		if ($userrow['active'] == 0) {  
			jsonReturn(-1, "账号已被封禁！");  
		}   
		$yqprice=trim(strip_tags(daddslashes($post_data['yqprice'])));  
			if(!is_numeric($yqprice)){
				jsonReturn(-1,"请正确输入费率，必须为数字");
			}
		if($yqprice<$userrow['addprice']){
			jsonReturn(-1,"下级默认费率不能比你低哦");
		}
		if($yqprice<0.2){
			jsonReturn(-1,"邀请费率最低设置为0.2");
		}	 
		if($yqprice*100 % 5 !=0){
			jsonReturn(-1,"邀请费率必须为0.05的倍数");
		}
		if($userrow['yqm']==""){
			$yqm=random(5,5);
			if($DB->get_row("select uid from qingka_wangke_user where yqm='$yqm' ")){
				$yqm=random(6,5);
			}
			$sql="yqm='{$yqm}',yqprice='$yqprice'";
		}else{
			$sql="yqprice='$yqprice'";
		}
		$DB->query("update qingka_wangke_user set {$sql} where uid='{$userrow['uid']}' ");
		jsonReturn(1,"设置成功");
	break;
	# 查询用户信息
	case 'userinfo':
		if ($userrow['active'] == 0) {  
			jsonReturn(-1, "账号已被封禁！");  
		}   
		if($islogin!=1){exit('{"code":-10,"msg":"请先登录"}');}
	    $a = $DB->get_row("select * from qingka_wangke_user where uid='{$userrow['uuid']}' limit 1");
	   
		$data=array(
			'code'=>1,
			'msg'=>'查询成功',
			'uid'=>$userrow['uid'],
			'user'=>$userrow['user'],
			'qq_openid'=>$userrow['qq_openid'],
			'nickname'=>$userrow['nickname'],
			'faceimg'=>$userrow['faceimg'],
			'money'=>round($userrow['money'],2),
			'addprice'=>$userrow['addprice'],
			'key'=>$userrow['key'],
			'dd'=>$dd,
			'zcz'=>$userrow['zcz'],
			'yqm'=>$userrow['yqm'],
			'yqprice'=>$userrow['yqprice'],
			'notice'=>$userrow['notice'],
			'sjuser'=>$a['user'],
			'sjnotice'=>$a['notice'],
			'dailitongji'=>$dailitongji,
			'last_sign_in_date' => $userrow['last_sign_in_date'],
			'conf' => array(
				'sign_in_switch' => $conf['sign_in_switch'],
				'sign_in_limit' => $conf['sign_in_limit'],
				'sign_in_min' => $conf['sign_in_min'],
				'sign_in_max' => $conf['sign_in_max'],
				'notice' => $conf['notice']
			)         
		);
		exit(json_encode($data));
	break;
	# 开通接口
	case 'ktapi':
		if ($userrow['active'] == 0) {
			jsonReturn(-1, "账号已被封禁！");  
		}   
		$type = trim(strip_tags(daddslashes($_GET['type'])));
		$uid = trim(strip_tags(daddslashes($_GET['uid'])));
		$key = random(16);
		
		if ($type == 1) { // 自我开通
			if ($userrow['money'] < 300) {
				if ($userrow['money'] >= 10) {
					$DB->query("UPDATE qingka_wangke_user SET `key`='$key', `money`=`money`-10 WHERE uid='{$userrow['uid']}' ");
					wlog($userrow['uid'], "开通接口", "开通接口成功! 扣费10积分", '-10');
					exit('{"code":1,"msg":"花费10积分开通接口成功","key":"' . $key . '"}');
				} else {
					exit('{"code":-1,"msg":"余额不足"}');
				}
			} else {
				$DB->query("UPDATE qingka_wangke_user SET `key`='$key' WHERE uid='{$userrow['uid']}' ");
				wlog($userrow['uid'], "开通接口", "免费开通接口成功!", '0');
				exit('{"code":1,"msg":"免费开通成功","key":"' . $key . '"}');
			}
		} elseif ($type == 2) { // 给下级开通
			if ($userrow['money'] < 5) {
				wlog($userrow['uid'], "开通接口", "尝试给下级UID{$uid}开通接口失败! 原因：余额不足！", '0');
				jsonReturn(-2, "余额不足以开通");	  		
			} else {
				if ($uid == "") {
					jsonReturn(-2, "uid不能为空");
				}
				
				// 检查下级用户是否已经开通
				$result = $DB->query("SELECT `key` FROM qingka_wangke_user WHERE uid='{$uid}'");
				if ($result) {
					$subUser = $result->fetch_assoc(); // 使用 fetch_assoc() 获取结果
					if ($subUser['key'] != "0") {
						exit('{"code":-1,"msg":"该用户已开通接口，无需重复开通"}');
					}
				}

				$DB->query("UPDATE qingka_wangke_user SET `key`='$key' WHERE uid='{$uid}' ");
				$DB->query("UPDATE qingka_wangke_user SET `money`=`money`-5 WHERE uid='{$userrow['uid']}' ");		   	 
				wlog($userrow['uid'], "开通接口", "给下级代理UID{$uid}开通接口成功! 扣费5积分", '-5');
				wlog($uid, "开通接口", "你上级给你开通API接口成功!", '0');
				exit('{"code":1,"msg":"花费5积分开通成功"}');
			}  	
		} elseif ($type == 3) { // 更换接口
			if ($userrow['key'] == "0") {
				exit('{"code":-1,"msg":"请先开通key"}');
			} elseif ($userrow['key'] != "") {
				$DB->query("UPDATE qingka_wangke_user SET `key`='$key' WHERE uid='{$userrow['uid']}' ");
				wlog($userrow['uid'], "开通接口", "更换接口{$key}成功", '0');
				exit('{"code":1,"msg":"更换成功","key":"' . $key . '"}');
			}
		} elseif ($type == 4) { // 关闭接口
			if ($userrow['key'] == "0") {
				exit('{"code":-1,"msg":"请先开通key"}');
			} elseif ($userrow['key'] != "") {
				$DB->query("UPDATE qingka_wangke_user SET `key`='0' WHERE uid='{$userrow['uid']}' ");
				wlog($userrow['uid'], "关闭接口", "关闭接口{$key}成功", '0');
				exit('{"code":1,"msg":"关闭成功","key":"' . $key . '"}');
			}
		}
		jsonReturn(-2, "未知异常");
	break;	
	# 设置公告
	case 'user_notice':
		$notice=trim(strip_tags(daddslashes($post_data['notice'])));
		if($DB->query("update qingka_wangke_user set notice='{$notice}' where uid='{$userrow['uid']}' ")){
			wlog($userrow['uid'],"设置公告","设置公告: {$notice}",0);
			jsonReturn(1,"设置成功");
		}else{
			jsonReturn(-1,"未知异常");
		}  
  	break;	
}

# 工单部分
switch ($act) {
    // 添加工单
    case 'addgd':
        $title = trim(strip_tags(daddslashes($post_data['title'])));
        $region = trim(strip_tags(daddslashes($post_data['region'])));
        $content = trim(strip_tags(daddslashes($post_data['content'])));
        
        if (empty($title) || empty($region) || empty($content)) {
            exit(json_encode(['code' => -1, 'msg' => '请填写完整信息']));
        }
        
        if (strlen($title) < 2 || strlen($title) > 255) {
            exit(json_encode(['code' => -1, 'msg' => '标题长度应在2-255字符之间']));
        }
        
        if (strlen($content) < 5) {
            exit(json_encode(['code' => -1, 'msg' => '内容长度至少5个字符']));
        }
        
        $DB->query("INSERT INTO qingka_wangke_gongdan (uid, parent_id, region, title, content, state, is_admin, addtime) 
                    VALUES ('{$userrow['uid']}', 0, '$region', '$title', '$content', '待回复', 0, NOW())");
        
        exit(json_encode(['code' => 1, 'msg' => '提交成功']));
    break;
    
    // 工单列表
    case 'gdlist':
        $page = isset($post_data['page']) ? intval($post_data['page']) : 1;
        $limit = isset($post_data['limit']) ? intval($post_data['limit']) : 10;
        
        $offset = ($page - 1) * $limit;
        
        // 普通用户只能查看自己的工单，管理员可查看全部
        $where = $userrow['uid'] == 1 ? "WHERE parent_id=0" : "WHERE uid='{$userrow['uid']}' AND parent_id=0";
        
        // 统计总数
        $total_result = $DB->query("SELECT COUNT(*) as total FROM qingka_wangke_gongdan $where");
        $total_row = $DB->fetch($total_result);
        $total = intval($total_row['total']);
        
        // 查询工单
        $result = $DB->query("SELECT * FROM qingka_wangke_gongdan $where ORDER BY gid DESC LIMIT $offset, $limit");
        
        $data = [];
        while ($row = $DB->fetch($result)) {
            // 查询最新回复
            $latest_reply = $DB->get_row("SELECT content FROM qingka_wangke_gongdan 
                                       WHERE parent_id='{$row['gid']}' ORDER BY addtime DESC LIMIT 1");
            
            if ($latest_reply) {
                $row['last_reply'] = mb_substr($latest_reply['content'], 0, 30);
            }
            
            $data[] = $row;
        }
        
        exit(json_encode([
            'code' => 1,
            'data' => $data,
            'total' => $total
        ]));
    break;
    
    // 获取工单详情和回复列表
    case 'get_ticket':
        $gid = intval($post_data['gid']);
        
        if ($gid < 1) {
            exit(json_encode(['code' => -1, 'msg' => '参数错误']));
        }
        
        // 查询工单信息
        $ticket = $DB->get_row("SELECT * FROM qingka_wangke_gongdan WHERE gid='$gid' AND parent_id=0");
        
        if (!$ticket) {
            exit(json_encode(['code' => -1, 'msg' => '工单不存在']));
        }
        
        // 验证权限，普通用户只能查看自己的工单
        if ($userrow['uid'] != 1 && $userrow['uid'] != $ticket['uid']) {
            exit(json_encode(['code' => -1, 'msg' => '无权查看此工单']));
        }
        
        // 查询回复记录
        $replies = [];
        $reply_result = $DB->query("SELECT * FROM qingka_wangke_gongdan WHERE parent_id='$gid' ORDER BY addtime ASC");
        
        while ($row = $DB->fetch($reply_result)) {
            $replies[] = $row;
        }
        
        exit(json_encode([
            'code' => 1,
            'data' => [
                'ticket' => $ticket,
                'replies' => $replies
            ]
        ]));
    break;
    
    // 回复工单
    case 'reply':
        $gid = intval($post_data['gid']);
        $content = trim(strip_tags(daddslashes($post_data['content'])));
        
        if ($gid < 1 || empty($content)) {
            exit(json_encode(['code' => -1, 'msg' => '参数错误']));
        }
        
        if (strlen($content) < 5) {
            exit(json_encode(['code' => -1, 'msg' => '回复内容至少5个字符']));
        }
        
        // 获取工单信息
        $ticket = $DB->get_row("SELECT * FROM qingka_wangke_gongdan WHERE gid='$gid' AND parent_id=0");
        
        if (!$ticket) {
            exit(json_encode(['code' => -1, 'msg' => '工单不存在']));
        }
        
        // 验证权限，只有工单创建者和管理员可以回复
        if ($userrow['uid'] != 1 && $userrow['uid'] != $ticket['uid']) {
            exit(json_encode(['code' => -1, 'msg' => '无权回复此工单']));
        }
        
        $is_admin = ($userrow['uid'] == 1) ? 1 : 0;
        
        // 添加回复
        $DB->query("INSERT INTO qingka_wangke_gongdan (uid, parent_id, content, is_admin, addtime) 
                    VALUES ('{$userrow['uid']}', '$gid', '$content', '$is_admin', NOW())");
        
        // 更新工单状态
        if ($is_admin) {
            // 管理员回复，状态为已回复
            $DB->query("UPDATE qingka_wangke_gongdan SET state='已回复' WHERE gid='$gid'");
        } else {
            // 用户回复，状态为待回复
            $DB->query("UPDATE qingka_wangke_gongdan SET state='待回复' WHERE gid='$gid'");
        }
        
        exit(json_encode(['code' => 1, 'msg' => '回复成功']));
    break;
    
    // 删除工单
    case 'delete_ticket':
        $gid = intval($post_data['gid']);
        
        if ($gid < 1) {
            exit(json_encode(['code' => -1, 'msg' => '参数错误']));
        }
        
        // 获取工单信息
        $ticket = $DB->get_row("SELECT * FROM qingka_wangke_gongdan WHERE gid='$gid' AND parent_id=0");
        
        if (!$ticket) {
            exit(json_encode(['code' => -1, 'msg' => '工单不存在']));
        }
        
        // 验证权限，只有工单创建者和管理员可以删除
        if ($userrow['uid'] != 1 && $userrow['uid'] != $ticket['uid']) {
            exit(json_encode(['code' => -1, 'msg' => '无权删除此工单']));
        }
        
        // 删除工单及相关回复
        $DB->query("DELETE FROM qingka_wangke_gongdan WHERE gid='$gid' OR parent_id='$gid'");
        
        exit(json_encode(['code' => 1, 'msg' => '删除成功']));
    break;
}

# 卡密部分
switch($act){
	# 卡密列表
	case 'kmlist': 
	  if($userrow['uid']!=1){
		jsonReturn(-1,"您暂无此权限");
	  }  
	  // 获取分页参数
	  $page = isset($post_data['page']) ? intval($post_data['page']) : 1;
	  $limit = isset($post_data['limit']) ? intval($post_data['limit']) : 10;
	  $offset = ($page - 1) * $limit;
	  
	  // 获取总记录数
	  $total = $DB->count("select count(*) from qingka_wangke_km");
	  
	  // 获取分页数据
	  $query = $DB->query("SELECT * FROM qingka_wangke_km ORDER BY id DESC LIMIT $offset,$limit");
	  $data = array();
	  while($row = $DB->fetch($query)){
		  $data[] = array(
			  'id' => $row['id'],
			  'content' => $row['content'],
			  'money' => $row['money'],
			  'status' => $row['status'],
			  'uid' => $row['uid'],
			  'addtime' => $row['addtime'],
			  'usedtime' => $row['usedtime']
		  );
	  }
	  
	  // 计算总页数
	  $last_page = ceil($total / $limit);
	  
	  // 返回数据格式
	  $result = array(
		  'code' => 1,
		  'msg' => 'success',
		  'data' => $data,
		  'total' => intval($total),           // 总记录数
		  'per_page' => intval($limit),        // 每页显示数量
		  'current_page' => intval($page),     // 当前页码
		  'last_page' => intval($last_page)    // 最后一页页码
	  );
	  exit(json_encode($result));
	break;
	# 添加卡密
	case 'addkm': 
		if($userrow['uid']!=1){
			jsonReturn(-1,"您暂无此权限");
		} 
		$content=trim(strip_tags(daddslashes($post_data['content'])));
		$money=trim(strip_tags(daddslashes($post_data['money'])));
		if($content==''){
			exit('{"code":-1,"msg":"卡密不能为空"}');
		}
		if($money==''){
			exit('{"code":-1,"msg":"卡密的余额不能为空"}');
		}
		$ishas=$DB->get_row("select * from qingka_wangke_km where content='$content' limit 1");
		if($ishas) {
			exit('{"code":-1,"msg":"该卡密已存在"}');
		}
		$DB->query("insert into qingka_wangke_km (content,money,status,addtime) values ('$content','$money',0,NOW())");
		$data=array(
			'code'=>1,
			'msg'=>'添加成功',
			'content'=>$content
		);
		exit(json_encode($data));
	break;
	# 查询卡密
	case 'querykm': 
		$content=trim(strip_tags(daddslashes($post_data['content'])));
			if($userrow['uuid']!=1){
		exit('{"code":-1,"msg":"无权限使用请联系上级充值"}');
		}
		if($content==''){
		exit('{"code":-1,"msg":"卡密不能为空"}');
		}
		$a=$DB->query("select * from qingka_wangke_km where content='$content' ");
		while($row=$DB->fetch($a)){
		$data[]=array(
			'id'=>$row['id'],
			'content'=>$row['content'],
			'money'=>$row['money'],
			'status'=>$row['status'],
			'uid'=>$row['uid'],
			'addtime'=>$row['addtime'],
			'usedtime'=>$row['usedtime']
		);
		}
		if($data == null) {
		exit('{"code":-1,"msg":"卡密不存在"}');
		}
		$data=array('code'=>1,'msg'=>'查询成功','data'=>$data);
		exit(json_encode($data));
	break;
	# 使用卡密
	case 'paykm': 
		$content=trim(strip_tags(daddslashes($post_data['content'])));
		$uid=trim(strip_tags(daddslashes($post_data['uid']))) ? trim(strip_tags(daddslashes($post_data['uid']))) : $userrow['uid'];
		if($userrow['uuid']!=1){
			exit('{"code":-1,"msg":"无权限使用请联系上级充值"}');
		}
		if($content==''){
			exit('{"code":-1,"msg":"卡密不能为空"}');
		}
		if($uid==''){
			exit('{"code":-1,"msg":"给谁充值啊？"}');
		}
		$km=$DB->get_row("select * from qingka_wangke_km where content='$content' limit 1");
		if(!$km) {
			exit('{"code":-1,"msg":"卡密不存在"}');
		}
		if($km['status']!=0) {
			exit('{"code":-1,"msg":"该卡密已被使用过了"}');
		}
		$user=$DB->get_row("select * from qingka_wangke_user where uid='$uid' limit 1");
		if ($user['active']!='1') {
			exit('{"code":-1,"msg":"该用户账户状态异常，无法进行充值"}');
		}
		$kmmoney = round($km['money'],2);
		$useradd=round($user['money']+$kmmoney,2);
		$DB->query("update qingka_wangke_user set money=money-'$kmmoney' where uid='1' ");//我的扣费
		$DB->query("update qingka_wangke_user set money='$useradd',zcz=zcz+'$useradd' where uid='$uid' ");//下级增加	    
		wlog(1,"卡密充值","使用卡密成功给uid为{$uid}的靓仔充值{$kmmoney}元,扣除{$kmmoney}元",-$kmmoney);
		wlog($uid,"卡密充值","您使用站长的卡密成功充值{$kmmoney}元",+$kmmoney);
		
		// 设置卡密状态
		$DB->query("update qingka_wangke_km set `status`=1, `uid`='$uid', `usedtime`=NOW() where id='{$km['id']}' ");
		$data=array(
			'code'=>1,
			'msg'=>'使用成功',
			'uid'=>$uid,
			'name'=>$user['name'],
			'usermoney'=>$useradd,
			'kmmoney'=>$km['money']
		);
		exit(json_encode($data));
	break;
	# 删除卡密
	case 'deletekm': 
		$id=trim(strip_tags(daddslashes($post_data['id'])));
		if($userrow['uid']!=1){
			jsonReturn(-1,"您暂无此权限");
		}
		if($id==''){
			exit('{"code":-1,"msg":"卡密不能为空"}');
		}
		$DB->query("delete from qingka_wangke_km where id='$id' ");
			$data=array(
			'code'=>1,
			'msg'=>'删除成功'
			);
		exit(json_encode($data));
	break;
}
  
# 菜单部分
switch($act){
	# 菜单列表
	case 'menu_list':
		try {
			// 获取所有启用的菜单
			$allMenus = [];
			$query = $DB->query("SELECT * FROM qingka_wangke_menu WHERE status=1 ORDER BY sort ASC");
			if(!$query) {
				throw new Exception("查询失败: " . $DB->error());
			}
			
			// 获取所有菜单数据
			while($row = $DB->fetch($query)){
				// 处理权限
				if($row['permission'] == 'admin' && $userrow['uid'] != 1) {
					continue;
				}
				$allMenus[$row['id']] = [
					'key' => $row['path'] ? $row['path'] : 'menu_'.$row['id'],
					'title' => $row['name'],
					'icon' => $row['icon'],
					'path' => $row['path'],
					'adminOnly' => $row['permission'] == 'admin',
					'parent_id' => $row['parent_id'],
					'children' => []
				];
			}
			
			// 构建树形结构
			$tree = [];
			foreach($allMenus as $id => $menu) {
				if($menu['parent_id'] == '0') {
					// 顶级菜单
					$tree[] = &$allMenus[$id];
				} else {
					// 子菜单
					if(isset($allMenus[$menu['parent_id']])) {
						$allMenus[$menu['parent_id']]['children'][] = &$allMenus[$id];
					}
				}
			}
			
			// 移除临时字段
			$removeTemp = function(&$menu) use (&$removeTemp) {
				unset($menu['parent_id']);
				if(!empty($menu['children'])) {
					foreach($menu['children'] as &$child) {
						$removeTemp($child);
					}
				}
				// 如果没有子菜单，移除空的children数组
				if(empty($menu['children'])) {
					unset($menu['children']);
				}
			};
			
			foreach($tree as &$menu) {
				$removeTemp($menu);
			}
			
			exit(json_encode([
				'code' => 1,
				'data' => $tree,
				'msg' => 'success'
			]));
			
		} catch (Exception $e) {
			exit(json_encode([
				'code' => -1,
				'msg' => $e->getMessage(),
				'data' => null
			]));
		}
	break;

	# 保存菜单
	case 'menu_save':
		if($userrow['uid'] != '1'){
			jsonReturn(-1, "无权限");
		}
		
		$id = intval($post_data['id']);
		$parent_id = intval($post_data['parent_id']);
		$name = trim(strip_tags(daddslashes($post_data['name'])));
		$icon = trim(strip_tags(daddslashes($post_data['icon'])));
		$path = trim(strip_tags(daddslashes($post_data['path'])));
		$sort = intval($post_data['sort']);
		$permission = trim(strip_tags(daddslashes($post_data['permission'])));
		$status = intval($post_data['status']);
		$is_show = intval($post_data['is_show']);
		
		if(empty($name)) {
			jsonReturn(-1, "菜单名称不能为空");
		}
		
		if($id) { // 更新
			$DB->query("UPDATE qingka_wangke_menu SET 
				parent_id='$parent_id',
				name='$name',
				icon='$icon',
				path='$path',
				sort='$sort',
				permission='$permission',
				status='$status',
				is_show='$is_show',
				update_time=NOW()
				WHERE id='$id'");
			jsonReturn(1, "更新成功");
		} else { // 新增
			$DB->query("INSERT INTO qingka_wangke_menu 
				(parent_id,name,icon,path,sort,permission,status,is_show,create_time,update_time)
				VALUES 
				('$parent_id','$name','$icon','$path','$sort','$permission','$status','$is_show',NOW(),NOW())");
			jsonReturn(1, "添加成功");
		}
	break;

	# 删除菜单
	case 'menu_del':
		if($userrow['uid'] != '1'){
			jsonReturn(-1, "无权限");
		}
		
		$id = intval($post_data['id']);
		
		// 检查是否有子菜单
		if($DB->get_row("SELECT * FROM qingka_wangke_menu WHERE parent_id='$id'")){
			jsonReturn(-1, "请先删除子菜单");
		}
		
		$DB->query("DELETE FROM qingka_wangke_menu WHERE id='$id'");
		jsonReturn(1, "删除成功");
	break;

	# 修改菜单状态
	case 'menu_status':
		if($userrow['uid'] != '1'){
			jsonReturn(-1, "无权限");
		}
		
		$id = intval($post_data['id']);
		$status = intval($post_data['status']);
		
		$DB->query("UPDATE qingka_wangke_menu SET status='$status' WHERE id='$id'");
		jsonReturn(1, "修改成功");
	break;

	# 菜单表格列表
	case 'menu_table_list':

		// 获取所有菜单
		$allMenus = [];
		$query = $DB->query("SELECT * FROM qingka_wangke_menu ORDER BY sort ASC");
		if(!$query) {
			throw new Exception("查询失败: " . $DB->error());
		}
		
		// 获取所有菜单数据
		while($row = $DB->fetch($query)){
			$allMenus[$row['id']] = [
				'id' => $row['id'],
				'name' => $row['name'],
				'icon' => $row['icon'],
				'path' => $row['path'],
				'sort' => intval($row['sort']),
				'permission' => $row['permission'],
				'status' => intval($row['status']),
				'is_show' => intval($row['is_show']),
				'parent_id' => $row['parent_id'],
				'children' => []
			];
		}
		
		// 构建树形结构
		$tree = [];
		foreach($allMenus as $id => $menu) {
			if($menu['parent_id'] == '0') {
				// 顶级菜单
				$tree[] = &$allMenus[$id];
			} else {
				// 子菜单
				if(isset($allMenus[$menu['parent_id']])) {
					$allMenus[$menu['parent_id']]['children'][] = &$allMenus[$id];
				}
			}
		}
		
		// 移除空的children数组
		$removeEmptyChildren = function(&$menu) use (&$removeEmptyChildren) {
			if(empty($menu['children'])) {
				unset($menu['children']);
			} else {
				foreach($menu['children'] as &$child) {
					$removeEmptyChildren($child);
				}
			}
		};
		
		foreach($tree as &$menu) {
			$removeEmptyChildren($menu);
		}
		
		exit(json_encode([
			'code' => 1,
			'data' => $tree,
			'msg' => 'success'
		]));
	break;
}

# 签到功能
switch($act) {
    case 'signIn':
        if ($userrow['active'] == 0) {
            jsonReturn(-1, "账号已被封禁！");
        }
        
        // 检查是否开启签到功能
        if ($conf['sign_in_switch'] != 1) {
            jsonReturn(-1, "签到功能未开启");
        }
        
        // 检查余额是否满足签到条件
        if ($userrow['money'] < $conf['sign_in_limit']) {
            jsonReturn(-1, "余额不足" . $conf['sign_in_limit'] . "元,无法签到");
        }
        
        // 检查今日是否已签到
        $today = date('Y-m-d');
        if ($userrow['last_sign_in_date'] && substr($userrow['last_sign_in_date'], 0, 10) == $today) {
            jsonReturn(-1, "今日已签到");
        }
        
        // 随机生成签到奖励
        $reward = rand($conf['sign_in_min'] * 100, $conf['sign_in_max'] * 100) / 100;
        
        // 更新用户余额和签到时间
        $new_money = round($userrow['money'] + $reward, 2);
        if ($DB->query("UPDATE qingka_wangke_user SET money='$new_money', last_sign_in_date=NOW() WHERE uid='{$userrow['uid']}'")) {
            // 记录日志
            wlog($userrow['uid'], "每日签到", "签到成功,获得{$reward}元奖励", +$reward);
            jsonReturn(1, "签到成功,获得{$reward}元奖励");
        } else {
            jsonReturn(-1, "签到失败,请稍后重试");
        }
    break;
}

# 支付相关接口
switch($act) {
    # 获取支付配置
    case 'getPayConfig':
        $data = array(
            'code' => 1,
            'msg' => 'success',
            'data' => array(
                'payment_methods' => $conf['payment_methods'], // 支付方式配置
                'min_recharge' => $conf['min_recharge'], // 最低充值金额
                'is_payment_enabled' => $conf['is_payment_enabled'], // 支付功能开关
                'recharge_rules' => $conf['recharge_rules'], // 支付功能开关
				
            )
        );
        exit(json_encode($data));
    break;

	case 'getPaymentRecords':
		// 获取当前用户的 UID
		$uid = $userrow['uid'];
	
		// 判断用户是否为管理员
		if ($uid == 1) {
			// 管理员查询所有支付记录
			$records = $DB->query("SELECT * FROM qingka_wangke_pay ORDER BY addtime DESC limit 10");
		} else {
			// 普通用户查询自己的支付记录
			$records = $DB->query("SELECT * FROM qingka_wangke_pay WHERE uid='$uid' ORDER BY addtime DESC limit 10");
		}
		$data = [];
		while ($row = $DB->fetch($records)) {
			$data[] = $row;
		}

		echo json_encode([
			'code' => 1,
			'msg' => '获取成功',
			'data' => $data
		]);
	break;
}


# 质押相关接口
switch($act){
	# 质押配置列表
	case 'zhiyalist':
		$page = isset($post_data['page']) ? intval($post_data['page']) : 1;
		$limit = isset($post_data['limit']) ? intval($post_data['limit']) : 10;
		$need_page = isset($post_data['need_page']) ? intval($post_data['need_page']) : 1;
		
		// 构建基础查询
		$where = " WHERE 1=1";
		if(isset($post_data['status'])) {
			$status = intval($post_data['status']);
			$where .= " AND a.status='$status'";
		}
		
		// 获取总数
		$total = $DB->count("SELECT COUNT(*) FROM qingka_wangke_zhiya_config a $where");
		
		// 获取数据
		$data = [];
		if($need_page) {
			$offset = ($page - 1) * $limit;
			$limit_sql = "LIMIT $offset,$limit";
		} else {
			$limit_sql = "";
		}
		
		$query = $DB->query("SELECT a.*,b.name as category_name 
							FROM qingka_wangke_zhiya_config a 
							LEFT JOIN qingka_wangke_fenlei b ON b.id=a.category_id 
							$where 
							ORDER BY a.id DESC $limit_sql");
		while($row = $DB->fetch($query)){
			$data[] = $row;
		}
		
		$result = [
			'code' => 1,
			'data' => $data,
		];
		
		if($need_page) {
			$result['current_page'] = intval($page);
			$result['last_page'] = ceil($total / $limit);
			$result['total'] = intval($total);
			$result['per_page'] = intval($limit);
		}
		
		exit(json_encode($result));
	break;

	# 添加/修改质押配置
	case 'zhiya_config':
		if($userrow['uid']!=1){
			jsonReturn(-1,"无权限");
		}
		$data = daddslashes($post_data['data']);
		$active = trim(strip_tags(daddslashes(trim($post_data['active']))));
		$category_id = intval($data['category_id']);
		$amount = floatval($data['amount']);
		$discount_rate = floatval($data['discount_rate']);
		$days = floatval($data['days']);
		$id = intval($data['id']);
		
		if($active=='1'){//添加
			$DB->query("INSERT INTO qingka_wangke_zhiya_config (category_id,amount,discount_rate,status,addtime) 
						VALUES ('$category_id','$amount','$discount_rate','1',NOW())");
			wlog($userrow['uid'], '添加质押', "管理员添加质押配置，金额{$amount}元", 0);
			jsonReturn(1,"添加成功");
		}elseif($active=='2'){//修改
			$DB->query("UPDATE qingka_wangke_zhiya_config SET 
						category_id='$category_id',amount='$amount',discount_rate='$discount_rate',days='$days' 
						WHERE id='$id'");
			wlog($userrow['uid'], '修改质押', "管理员修改质押配置，金额{$amount}元", 0);
			jsonReturn(1,"修改成功");
		}elseif($active=='3'){//删除
			// 检查是否有正在使用的质押记录
			$count = $DB->count("SELECT COUNT(*) FROM qingka_wangke_zhiya_records WHERE config_id='$id' AND status=1");
			if($count > 0){
				jsonReturn(-1,"该配置下有正在使用的质押记录，无法删除");
			}
			$DB->query("DELETE FROM qingka_wangke_zhiya_config WHERE id='$id'");
			wlog($userrow['uid'], '删除质押', "管理员删除质押配置", 0);
			jsonReturn(1,"删除成功");
		}elseif($active=='4'){//更新状态
			$status = intval($data['status']);
			if($status == 0){
				// 检查是否有正在使用的质押记录
				$count = $DB->count("SELECT COUNT(*) FROM qingka_wangke_zhiya_records WHERE config_id='$id' AND status=1");
				if($count > 0){
					jsonReturn(-1,"该配置下有正在使用的质押记录，无法禁用");
				}
			}
			$DB->query("UPDATE qingka_wangke_zhiya_config SET status='$status' WHERE id='$id'");
			wlog($userrow['uid'], '质押状态', "管理员更新质押配置状态", 0);
			jsonReturn(1,"状态更新成功");
		}
	break;

	# 用户质押
	case 'user_zhiya':
		$config_id = intval($post_data['config_id']);
		
		// 检查是否有未到期的质押记录（只判断status=1）
		$exists = $DB->get_row("SELECT * FROM qingka_wangke_zhiya_records 
								WHERE uid='{$userrow['uid']}' AND config_id='$config_id' AND status=1");
		if($exists) {
			jsonReturn(-1, "您已经质押过该配置且尚未到期");
		}
		
		// 检查配置是否存在
		$config = $DB->get_row("SELECT * FROM qingka_wangke_zhiya_config WHERE 
							id='$config_id' AND status=1");
		if(!$config) {
			jsonReturn(-1,"质押配置不存在");
		}
		
		// 检查用户余额
		if($userrow['money'] < $config['amount']) {
			jsonReturn(-1,"余额不足");
		}
		
		// 扣除用户余额
		$DB->query("UPDATE qingka_wangke_user SET money=money-{$config['amount']} WHERE uid='{$userrow['uid']}'");
		
		// 计算endtime
		$addtime = date('Y-m-d H:i:s');
		$endtime = date('Y-m-d H:i:s', strtotime($addtime) + ($config['days'] * 86400));
		
		// 添加质押记录，写入endtime
		$DB->query("INSERT INTO qingka_wangke_zhiya_records (uid,config_id,status,addtime,endtime) 
					VALUES ('{$userrow['uid']}','{$config['id']}','1','$addtime','$endtime')");
		
		// 写入wlog日志（扣除金额为负数）
		wlog($userrow['uid'], '用户质押', "用户进行质押，扣除{$config['amount']}元", -$config['amount']);
		
		jsonReturn(1,"质押成功");
	break;

	# 获取我的质押记录
	case 'my_zhiya':
		$page = isset($post_data['page']) ? intval($post_data['page']) : 1;
		$limit = isset($post_data['limit']) ? intval($post_data['limit']) : 10;
		
		$offset = ($page - 1) * $limit;
		
		// 获取总数
		$total = $DB->count("SELECT COUNT(*) FROM qingka_wangke_zhiya_records WHERE uid='{$userrow['uid']}'");
		
		// 获取分页数据
		$data = [];
		$query = $DB->query("SELECT a.*,c.name as category_name,b.category_id,b.amount,b.discount_rate,b.days 
							FROM qingka_wangke_zhiya_records a 
							LEFT JOIN qingka_wangke_zhiya_config b ON b.id=a.config_id 
							LEFT JOIN qingka_wangke_fenlei c ON c.id=b.category_id 
							WHERE a.uid='{$userrow['uid']}'
							ORDER BY a.id DESC LIMIT $offset,$limit");
		while($row = $DB->fetch($query)){
			$data[] = $row;
		}
		
		exit(json_encode([
			'code' => 1,
			'data' => $data,
			'current_page' => intval($page),
			'last_page' => ceil($total / $limit),
			'total' => intval($total),
			'per_page' => intval($limit)
		]));
	break;

	# 获取质押用户列表
	case 'get_zhiya_users':
		$config_id = intval($post_data['config_id']);
		// 获取该配置下的所有质押用户
		$data = [];
		$query = $DB->query("SELECT a.*,b.user,c.days 
							FROM qingka_wangke_zhiya_records a 
							LEFT JOIN qingka_wangke_user b ON b.uid=a.uid 
							LEFT JOIN qingka_wangke_zhiya_config c ON c.id=a.config_id 
							WHERE a.config_id='$config_id' 
							ORDER BY a.id DESC");
		while($row = $DB->fetch($query)){
			$data[] = $row;
		}
		exit(json_encode([
			'code' => 1,
			'data' => $data
		]));
	break;
	


	# 取消质押记录
	case 'cancel_zhiya_record':
		if($userrow['uid'] != 1){
			jsonReturn(-1, "无权限");
		}
		$record_id = intval($post_data['record_id']);
		$refund_amount = floatval($post_data['refund_amount']);
		
		// 获取质押记录
		$record = $DB->get_row("SELECT a.*, b.amount 
							FROM qingka_wangke_zhiya_records a 
							LEFT JOIN qingka_wangke_zhiya_config b ON b.id=a.config_id 
							WHERE a.id='$record_id'");
		if(!$record){
			jsonReturn(-1, "质押记录不存在");
		}
		if($record['status'] == 2){
			jsonReturn(-1, "该质押已到期或已取消");
		}

		// 更新质押状态为已取消
		$DB->query("UPDATE qingka_wangke_zhiya_records SET status=2 WHERE id='$record_id'");
		
		// 退还用户指定金额
		if($refund_amount > 0) {
			$DB->query("UPDATE qingka_wangke_user SET money=money+{$refund_amount} WHERE uid='{$record['uid']}'");
			wlog($record['uid'], '取消质押', "管理员取消质押，退还金额{$refund_amount}元", $refund_amount);
		}
		
		jsonReturn(1, "取消质押成功，已退还{$refund_amount}元");
	break;
}




?>