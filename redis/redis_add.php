<!--提交进程开11-->

<?php
include('../confing/common.php');
$redis=new Redis();
$redis->connect("127.0.0.1","6379");
$time=0;   # 每轮订单同步间隔时间，单位：分钟！



while(true){

    // 对接下单个数
    $lenth=$redis->LLEN('addoid');
    // 如果为0 休息等待
    if($lenth==0){
        echo("队列池无订单。休息{$time}分钟后开始下轮循环...\r\n\r\n");
        sleep($time*60);
        $order=$DB->query("select * from qingka_wangke_order where dockstatus='0' order by oid asc");
        foreach($order as $b){$redis->lPush("addoid",$b['oid']);$i++;}
    }else{
        echo("获取订单数量：".$redis->LLEN('addoid')."条！开始执行任务...\r\n\r\n");
        // 取一个需要对接的
        $oid=$redis->lpop('addoid');
        $b=$DB->get_row("select * from qingka_wangke_order where oid='{$oid}'");
        // 判断后对接
        if ($b) {
            if ($b['dockstatus']=="0"&&$b['status']!="已取消") {
                    if($b['user']==""){
                        $DB->get_row("update qingka_wangke_order set status='请检查账号',dockstatus=2 where oid='{$b['oid']}' ");//对接成功
                        echo("对接失败 uid：{$b['oid']}\r\n失败原因：请检查账号\r\n");
                    }else{
                        $result=addWk($b['oid']);
                        if($result['code']=='1'){
                            echo("对接成功 uid：{$b['oid']}\r\n返回：{$result['msg']}\r\n");
                            $DB->query("update qingka_wangke_order set `status`='待处理',`process`= '已提交至服务器，等待执行任务..',`dockstatus`=1,yid='{$result['yid']}' where oid='{$b['oid']}' ");
                        }else{
                            $DB->get_row("update qingka_wangke_order set `status`='失败',`process`= '出现异常，请提交工单或联系上级', dockstatus=2 where oid='{$b['oid']}' ");
                            echo("对接失败 uid：{$b['oid']}\r\n失败原因：{$result['msg']}\r\n");
                        }
                    }
            }
        }
        
    }

}
?>