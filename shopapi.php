<?
include('confing/common.php'); 
include('shop/lib/CommonPayService.class.php'); 
$act = isset($_GET["act"]) ? daddslashes($_GET["act"]) : null;
@header("Content-Type: application/json; charset=UTF-8");
if (!checkRefererHost()) {
	exit("{\"code\":403}");
}
$json_data = file_get_contents('php://input');
$array = json_decode($json_data, true);
$noLoginActions = ['getShopInfo','queryCourse','pay','serve','updateCourseTime'];


if (!in_array($act, $noLoginActions) && $islogin != 1) {
    exit(json_encode(['code' => -10, 'msg' => '请先登录']));
}else{
    $money=$array["money"];
    $uid=$array["uid"];
    $yqm=$array["yqm"];
    $ptid=$array["cid"];
    $yqm=$array["yqm"];
    $school=$array["school"];
    $user=$array["user"];
    $pass=$array["pass"];
    $kcnames=$array["kcname"];
    $count=$array["count"];
    $unit_price=$array["unit_price"];
    $textarea=$array["textarea"];
    $payment_method=$array["payment_method"];
    $shichang = isset($array["shichang"]) ? $array["shichang"] : 30; 
    $score = isset($array["score"]) ? $array["score"] : 100; 
}
switch($act){
    case 'getShopConfig':
        // 获取用户的商城配置
        $uid = $userrow['uid'];
        
        // 查询支付配置
        $config = $DB->get_row("SELECT * FROM wanzi_payment_configs WHERE uid='$uid' LIMIT 1");
        
        $result = [
            'shop_status' => $config['status'] ?? 1,
            'shop_name' => $config['shop_name'] ?? '我的商城',
            'shop_notice' => $config['announcement'] ?? '',
            'pay_pid' => $config['pay_pid'] ?? '',
            'pay_key' => $config['pay_key'] ?? '',
            'pay_url' => $config['pay_url'] ?? '',
        ];
        
        exit(json_encode(['code'=>1, 'msg'=>'获取成功', 'data'=>$result]));
        break;
        
    case 'saveShopConfig':
        $uid = $userrow['uid'];
        
        // 获取POST数据
        $shop_status = intval($array['shop_status']);
        $shop_name = trim($array['shop_name']);
        $shop_notice = trim($array['shop_notice']);
        $pay_pid = trim($array['pay_pid']);
        $pay_key = trim($array['pay_key']);
        $pay_url = trim($array['pay_url']);
        
        // 验证必填项
        if(empty($shop_name)){
            exit(json_encode(['code'=>-1, 'msg'=>'请填写商城名称']));
        }
        if(empty($pay_pid) || empty($pay_key) || empty($pay_url)){
            exit(json_encode(['code'=>-1, 'msg'=>'请填写完整的支付配置信息']));
        }
        
        // 检查配置是否存在
        $exists = $DB->get_row("SELECT id FROM wanzi_payment_configs WHERE uid='$uid' LIMIT 1");
        if($exists){
            // 更新配置
            $sql = "UPDATE wanzi_payment_configs SET 
                    status='$shop_status',
                    shop_name='$shop_name',
                    announcement='$shop_notice',
                    pay_pid='$pay_pid',
                    pay_key='$pay_key',
                    pay_url='$pay_url',
                    updated_at=NOW()
                    WHERE uid='$uid'";

        }else{
            // 插入新配置
            $sql = "INSERT INTO wanzi_payment_configs 
                    (uid, status, shop_name, announcement, pay_pid, pay_key, pay_url, created_at, updated_at)
                    VALUES 
                    ('$uid', '$shop_status', '$shop_name', '$shop_notice', '$pay_pid', '$pay_key', '$pay_url', NOW(), NOW())";
        }
        
        if($DB->query($sql)){
            exit(json_encode(['code'=>1, 'msg'=>'保存成功']));
        }else{
            exit(json_encode(['code'=>-1, 'msg'=>'保存失败']));
        }
        break;

    case 'addShopCourse':
        $uid = $userrow['uid'];
        $courseIds = $array['course_ids'] ?? [];
        
        if(empty($courseIds)) {
            jsonReturn(-1, '请选择要添加的课程');
        }
        
        // 检查当前已添加的课程数量
        $current_count = $DB->count("SELECT COUNT(*) FROM wanzi_products WHERE uid='{$userrow['uid']}'");
        
        // 计算添加后的总数
        $new_courses_count = count($courseIds);
        $total_after_add = $current_count + $new_courses_count;
        
        if($total_after_add > 20) {
            jsonReturn(-1, '商品数量已达上限（最多20个），当前已有'.$current_count.'个');
        }
        
        // 将课程ID转换为字符串
        $courseIdStr = implode(',', array_map('intval', $courseIds));
        
        // 获取课程信息
        $courses = $DB->query("SELECT * FROM qingka_wangke_class WHERE cid IN ($courseIdStr)");
        
        while($course = $DB->fetch($courses)) {
            // 检查课程是否已经添加（使用cid检查）
            $exists = $DB->get_row("SELECT id FROM wanzi_products WHERE uid='{$userrow['uid']}' AND cid='{$course['cid']}'");
            
            if(!$exists) {
                // 添加新商品
                $sql = "INSERT INTO wanzi_products (
                    uid, cid, name, description, price, status, sort, created_at, updated_at
                ) VALUES (
                    '{$userrow['uid']}',
                    '{$course['cid']}',
                    '{$DB->escape($course['name'])}',
                    '{$DB->escape($course['content'])}',
                    '{$course['price']}',
                    1,
                    0,
                    NOW(),
                    NOW()
                )";
                $DB->query($sql);
            }
        }
        
        jsonReturn(1, '添加成功');
        break;

    case 'getCourseList':
        $uid = $userrow['uid'];
        $page = intval($array['page'] ?? 1);
        $limit = intval($array['limit'] ?? 10);
        $keyword = trim($array['keyword'] ?? '');
        
        $where = "WHERE status=1";
        if($keyword) {
            $where .= " AND name LIKE '%".$DB->escape($keyword)."%'";
        }
        
        // 获取总数
        $total = $DB->count("SELECT COUNT(*) FROM qingka_wangke_class $where");
        
        // 获取分页数据
        $offset = ($page - 1) * $limit;
        $sql = "SELECT * FROM qingka_wangke_class $where ORDER BY sort DESC, cid DESC LIMIT $offset,$limit";
        $query = $DB->query($sql);
        
        $courses = array();
        while($row = $DB->fetch($query)) {
            $courses[] = array(
                'cid' => $row['cid'],
                'name' => $row['name'],
                'price' => $row['price'],
                'sort' => $row['sort']
            );
        }
        
         exit(json_encode([
            'code' => 1,
            'msg' => 'success',
            'data' => [
                'total' => intval($total),
                'courses' => $courses
            ]
        ]));
        break;

    case 'getMyProducts':
        $uid = $userrow['uid'];
        $page = intval($array['page'] ?? 1);
        $limit = intval($array['limit'] ?? 10);
        $search = $array['search'] ?? '';
        $keyword = $array['keyword'] ?? '';
        
        $where = "WHERE uid='{$userrow['uid']}'";
        if($keyword) {
            if($search == '1') {
                $where .= " AND id='".intval($keyword)."'";
            } else {
                $where .= " AND name LIKE '%".$DB->escape($keyword)."%'";
            }
        }
        
        // 获取总数
        $total = $DB->count("SELECT COUNT(*) FROM wanzi_products $where");
        
        // 获取分页数据
        $offset = ($page - 1) * $limit;
        $sql = "SELECT * FROM wanzi_products $where ORDER BY sort DESC, id DESC LIMIT $offset,$limit";
        $query = $DB->query($sql);
        $products = array();
        while($row = $DB->fetch($query)) {
            $products[] = array(
                'id' => $row['id'],
                'name' => $row['name'],
                'description' => $row['description'],
                'price' => $row['price'],
                'status' => $row['status'],
                'sort' => $row['sort']
            );
        }
        
        exit(json_encode([
            'code' => 1,
            'msg' => 'success',
            'data' => [
                'products' => $products,
                'total' => intval($total)
            ]
        ]));
        break;

    case 'shopUpdatePrice':
        $uid = $userrow['uid'];
        $id = intval($array['id']);
        $price = floatval($array['price']);
        $name = trim($array['name']);
        $description = trim($array['description']);
        $sort = intval($array['sort']);
        
        if($price <= 0) {
            jsonReturn(-1, '价格必须大于0');
        }
        
        if(empty($name)) {
            jsonReturn(-1, '名称不能为空');
        }
        
        if($sort < 0) {
            $sort = 0;
        }
        
        $sql = "UPDATE wanzi_products SET 
                price='$price',
                name='{$DB->escape($name)}',
                description='{$DB->escape($description)}',
                sort='$sort',
                updated_at=NOW() 
                WHERE id='$id' AND uid='{$userrow['uid']}'";
                
        if($DB->query($sql)) {
            jsonReturn(1, '修改成功');
        } else {
            jsonReturn(-1, '修改失败');
        }
        break;

    case 'shopToggleStatus':
        $uid = $userrow['uid'];
        $id = intval($array['id']);
        
        $product = $DB->get_row("SELECT status FROM wanzi_products WHERE id='$id' AND uid='{$userrow['uid']}'");
        if(!$product) {
            jsonReturn(-1, '商品不存在');
        }
        
        $new_status = $product['status'] == 1 ? 0 : 1;
        $sql = "UPDATE wanzi_products SET status='$new_status', updated_at=NOW() WHERE id='$id' AND uid='{$userrow['uid']}'";
        if($DB->query($sql)) {
            jsonReturn(1, '操作成功');
        } else {
            jsonReturn(-1, '操作失败');
        }
        break;

    case 'deleteProduct':
        $uid = $userrow['uid'];
        $id = intval($array['id']);
        
        $sql = "DELETE FROM wanzi_products WHERE id='$id' AND uid='{$userrow['uid']}'";
        if($DB->query($sql)) {
            jsonReturn(1, '删除成功');
        } else {
            jsonReturn(-1, '删除失败');
        }
        break;

    case 'getShopInfo':
        if(empty($uid)) {
            exit(json_encode(['code' => -1, 'msg' => '参数错误']));
        }
        // 检查用户余额
        $userinfo = $DB->get_row("SELECT * FROM qingka_wangke_user WHERE uid='$uid' LIMIT 1");
        if(!$userinfo || $userinfo['money'] < 10) {
            exit(json_encode(['code' => -1, 'msg' => '商城等待配置中,丸子币小于10']));
        }
        if(!$userinfo || !$userinfo['key']) {
            exit(json_encode(['code' => -1, 'msg' => '商城等待配置中,密钥尚未开通']));
        }
        // 获取商城配置
        $shop_config = $DB->get_row("SELECT * FROM wanzi_payment_configs WHERE uid='$uid' LIMIT 1");
        if(!$shop_config) {
            exit(json_encode(['code' => -1, 'msg' => '商城等待配置中,支付配置未生效']));
        }
        if($shop_config['status'] == 0){
            exit(json_encode(['code' => -1, 'msg' => '商城等待配置中,暂未开站']));
        }
        
        
        // 获取商品列表
        $class = array();
        $query = $DB->query("SELECT * FROM wanzi_products WHERE uid='$uid' AND status=1 ORDER BY sort DESC, id DESC");
        while($row = $DB->fetch($query)) {
            $class[] = array(
                'cid' => (string)$row['cid'], // 转为字符串格式
                'name' => $row['name'],
                'price' => floatval($row['price']),
                'content' => $row['description'] ?? ''
            );
        }
        
        // 返回数据
        $data = array(
            'code' => 1,
            'msg' => array(
                'shopmsg' => $shop_config['announcement'] ?? '微信客服：wanziwangke',
                'shopname' => $shop_config['shop_name'],
                'shopregister' => $shop_config['register_status'] ?? '0'
            ),
            'class' => $class
        );
        
        exit(json_encode($data));
    break;

    case 'queryCourse':{   
        // 参数验证
        if(empty($uid) || empty($ptid) || empty($user) || empty($pass))
            exit('{"code":0,"msg":"uid、平台ID、账号和密码不能为空"}');
        
        // 通过uid查询用户token
        $userrow = $DB->get_row("select * from qingka_wangke_user where uid='$uid' limit 1");
        if(!$userrow) {
            exit('{"code":-1,"msg":"用户不存在"}');
        }
        $token = $userrow['token'];
            
        // 验证用户状态
        if($userrow['active']!=1)
            exit('{"code":-1,"msg":"你的账号已被封禁！无法调用接口！"}');
        elseif($userrow['token']=='0')
            exit('{"code":-1,"msg":"你还没有开通接口哦"}');
        else{
            // 查询平台信息
            $class = $DB->get_row("select * from qingka_wangke_class where cid='$ptid' limit 1 ");	    
            if(!$class) {
                exit('{"code":-2,"msg":"喔~~本平台没有这个项目哦！"}');
            }
    
            // 调用getWk接口获取课程信息
            $result = getWk($class['queryplat'], $class['getnoun'], $school, $user, $pass, $class['name']);
            // 设置用户信息
            if(empty($school)) {
                $result['userinfo'] = $user." ".$pass;
            } else {
                $result['userinfo'] = $school." ".$user." ".$pass;
            }
            $result['info'] = '丸子丸子丸子丸子';
            // 记录日志
            wlog($uid, "API查课", "{$class['name']}-查课信息：{$school} {$user} {$pass}", 0);
            if( $result['code'] != -1){
                 $result['code'] =200;
            }
            exit(json_encode($result));
        }
    break;
    }
    //支付二维码
    case 'pay':{
        // 获取用户信息，优先使用 uid，其次使用 yqm
        $inviter = null;
        if(!empty($uid)) {
            $inviter = $DB->get_row("SELECT * FROM qingka_wangke_user WHERE uid='{$uid}' LIMIT 1");
        } elseif(!empty($yqm)) {
            $inviter = $DB->get_row("SELECT * FROM qingka_wangke_user WHERE yqm='{$yqm}' LIMIT 1");
        }
        
        if(!$inviter) {
            jsonReturn(-1, "无效的用户信息");
        }
        //判断token
        if(empty($inviter['key'])) {
            jsonReturn(-1, "未开通密钥！,请联系商家");
        }
        // 获取支付配置信息
        $payConfig = $DB->get_row("SELECT * FROM wanzi_payment_configs WHERE uid='{$inviter['uid']}' LIMIT 1");
        if(!$payConfig) {
            jsonReturn(-1, "支付配置不存在,请联系商家");
        }
        //判断是否填写配置信息
        if(empty($payConfig['pay_url']) || empty($payConfig['pay_key']) || empty($payConfig['pay_pid'])) {
            jsonReturn(-1, "支付配置不完整,请联系商家");
        }
        
		$rs = $DB->get_row("select * from qingka_wangke_class where cid='$ptid' limit 1");
		if(!$rs) {
			jsonReturn(-1, "课程不存在");
		}
		$danjia = round($rs['price'] * $inviter['addprice'], 2);
        $ysum=$danjia * count($kcnames);
        if($inviter['money'] < $ysum) {
            jsonReturn(-1, "丸子币不够啦。");
        }
        //开始处理！！！！！
        $gid = uniqid();
        $_SESSION['gid'] = $gid;

        if ($payment_method === 'wxpay' || $payment_method === 'alipay') {
            $payService = new CommonPayService();
            $payService->setPid($payConfig['pay_pid']);
            $payService->setKey($payConfig['pay_key']);
            $payService->setApiUrl($payConfig['pay_url']);
            $payService->setNotifyUrl($siteurl."/shop/lib/notify_url.php");
            $payService->setReturnUrl($siteurl."/shop/lib/return_url.php");
            $payService->setOutTradeNo($gid);
            $payService->setTotalFee($money);
            $payService->setOrderName('疯狂丸子');
            
            // 先获取支付二维码
            $result = $payService->doPay($payment_method);
            if($result['code'] == 1) {
                // 获取二维码成功后,再创建订单记录
                $courses_json = json_encode($kcnames, JSON_UNESCAPED_UNICODE);
                $DB->query("INSERT INTO wanzi_payment_orders (
                    order_no, gid, yqm, uid, ptid, school, user_account, user_password,
                    amount, payment_method, courses, status, create_time
                ) VALUES (
                    '".date('YmdHis').mt_rand(1000,9999)."', 
                    '{$gid}', '{$yqm}', '{$inviter['uid']}', '{$ptid}', 
                    '{$school}', '{$user}', '{$pass}', 
                    {$money}, '{$payment_method}', '{$courses_json}', 
                    'pending', NOW()
                )");
                
                exit(json_encode([
                    'code' => 200,
                    'msg' => 'success',
                    'qr_code' => $result['qrcode']
                ]));
            } else {
                exit(json_encode([
                    'code' => -1,
                    'msg' => $result['msg']
                ]));
            }
        } else {
            jsonReturn(-1, "不支持的支付方式");
        }
        break;
    }
    //支付回调
    case 'serve':{
        $gid = $_SESSION['gid'];
        // 检查订单状态
        $order = $DB->get_row("SELECT status FROM wanzi_payment_orders WHERE gid='{$gid}' LIMIT 1");
        if(!$order) {
            exit(json_encode(['code' => -1, 'msg' => '订单不存在']));
        }
        
        switch($order['status']) {
            case 'completed':
                exit(json_encode(['code' => 200, 'msg' => '订单已处理完成']));
            case 'processing':
                exit(json_encode(['code' => 201, 'msg' => '订单正在处理中']));
            case 'pending':
                exit(json_encode(['code' => 202, 'msg' => '支付未完成']));
            default:
                exit(json_encode(['code' => -1, 'msg' => '订单状态异常']));
        }
        break;
    }
    //支付记录
    case 'getPaymentOrders':{
        $page = intval($array['page'] ?? 1);
        $limit = intval($array['limit'] ?? 10);
        $order_no = trim($array['order_no'] ?? '');
        $status = trim($array['status'] ?? '');
        
        // 根据用户角色设置查询条件
        $where = "";
        if($userrow['uid'] != 1) {
            $where = "WHERE uid='{$userrow['uid']}'";
        } else {
            $where = "WHERE 1=1";
        }
        
        if($order_no) {
            $where .= " AND order_no LIKE '%".$DB->escape($order_no)."%'";
        }
        if($status) {
            $where .= " AND status='".$DB->escape($status)."'";
        }
        
        // 获取总数
        $total = $DB->count("SELECT COUNT(*) FROM wanzi_payment_orders $where");
        
        // 获取分页数据
        $offset = ($page - 1) * $limit;
        $sql = "SELECT o.*, c.name as course_name 
                FROM wanzi_payment_orders o 
                LEFT JOIN qingka_wangke_class c ON o.ptid = c.cid 
                $where 
                ORDER BY o.create_time DESC 
                LIMIT $offset,$limit";
        $query = $DB->query($sql);
        
        $orders = array();
        while($row = $DB->fetch($query)) {
            // 获取用户信息
            $user_info = $DB->get_row("SELECT user FROM qingka_wangke_user WHERE uid='{$row['uid']}' LIMIT 1");
            
            $orders[] = array(
                'order_no' => $row['order_no'],
                'amount' => $row['amount'],
                'payment_method' => $row['payment_method'],
                'status' => $row['status'],
                'user_account' => $row['user_account'],
                'user_password' => $row['user_password'],
                'courses' => $row['courses'],
                'seller' => $user_info ? $user_info['user'] : '未知',
                'create_time' => $row['create_time']
            );
        }
        
        exit(json_encode([
            'code' => 1,
            'msg' => 'success',
            'data' => [
                'orders' => $orders,
                'total' => intval($total),
            ]
        ]));
        break;
    }
    //补单   
    case 'compensateOrder':{
        $order_no = trim($array['order_no']);
        if(empty($order_no)) {
            exit(json_encode(['code' => -1, 'msg' => '订单号不能为空']));
        }

        // 获取订单信息
        $order = $DB->get_row("SELECT * FROM wanzi_payment_orders WHERE order_no='$order_no' LIMIT 1");
        if(!$order) {
            exit(json_encode(['code' => -1, 'msg' => '订单不存在']));
        }

        // 权限检查：管理员可以操作所有，普通用户只能操作自己的
        if($userrow['uid'] != 1 && $order['uid'] != $userrow['uid']) {
            exit(json_encode(['code' => -1, 'msg' => '无权操作此订单']));
        }

        if($order['status'] !== 'pending') {
            exit(json_encode(['code' => -1, 'msg' => '只能补单待支付状态的订单']));
        }

        // 更新订单状态为处理中
        $DB->query("UPDATE wanzi_payment_orders SET 
            status='processing', 
            payment_time=NOW()
            WHERE order_no='$order_no' AND status='pending'");

        // 解析课程信息
        $kcnames = json_decode($order['courses'], true);
        
        // 获取课程和供应商信息
        $rs = $DB->get_row("SELECT * FROM qingka_wangke_class WHERE cid='{$order['ptid']}' LIMIT 1");
        if(!$rs) {
            exit(json_encode(['code' => -1, 'msg' => '课程项目不存在']));
        }
        
        // 获取用户信息
        $inviter = $DB->get_row("SELECT * FROM qingka_wangke_user WHERE uid='{$order['uid']}' LIMIT 1");
        if(!$inviter) {
            exit(json_encode(['code' => -1, 'msg' => '用户不存在']));
        }

        // 计算代理单价和总成本
        $basePrice = $rs['price'];
        $danjia = round($basePrice * $inviter['addprice'], 2);
        if($danjia < 0.01) {
            exit(json_encode(['code' => -1, 'msg' => '价格计算错误']));
        }
        $totalCost = $danjia * count($kcnames);

        // 检查余额是否足够
        if($inviter['money'] < $totalCost) {
            exit(json_encode(['code' => -1, 'msg' => '余额不足']));
        }

        $clientip = real_ip();
        // 处理每个课程订单
        foreach($kcnames as $value) {
            $singleKcname = $value['name'];
            
            // 检查订单是否存在
            $existingOrder = $DB->get_row("SELECT * FROM qingka_wangke_order 
                WHERE ptname='{$rs['name']}' AND user='{$order['user_account']}' 
                AND pass='{$order['user_password']}' AND kcname='{$singleKcname}'");
            
            // 设置订单状态
            $dockstatus = 0;

            // 创建订单记录
            $DB->query("INSERT INTO qingka_wangke_order (
                kcid, uid, cid, hid, ptname, school, user, pass, kcname, fees, 
                addtime, ip, dockstatus, noun
            ) VALUES (
                '{$value['id']}', '{$inviter['uid']}', '{$order['ptid']}', '{$rs['docking']}', 
                '{$rs['name']}', '{$order['school']}', '{$order['user_account']}', 
                '{$order['user_password']}', '{$singleKcname}', '$danjia', 
                NOW(), '$clientip', '$dockstatus', '{$rs['noun']}'
            )");

            // 扣除课程费用
            $DB->query("UPDATE qingka_wangke_user SET money=money-'$danjia' 
                WHERE uid='{$inviter['uid']}' LIMIT 1");
            wlog($inviter['uid'], "API补单任务", 
                "{$order['user_account']} {$order['user_password']} {$singleKcname} 扣除{$danjia}元", 
                -$danjia
            );
        }

        // 更新订单状态为完成
        $DB->query("UPDATE wanzi_payment_orders SET 
            status='completed',
            complete_time=NOW(),
            payment_info='".json_encode([
                'total_cost' => $totalCost
            ], JSON_UNESCAPED_UNICODE)."'
            WHERE order_no='$order_no'");

        exit(json_encode(['code' => 1, 'msg' => '补单成功']));
        break;
    }
}




