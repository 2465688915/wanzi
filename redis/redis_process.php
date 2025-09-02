<?php
include('../confing/common.php');
$redis=new Redis();
$redis->connect("127.0.0.1","6379");

$time=1;   # 每轮订单同步间隔时间，单位：分钟！
$sleep=2;  # 每条订单同步间隔时间，单位：秒！
while(true){
    $day=date("Y-m-d H:i:s",strtotime("-".$time." minute"));
    $now=date("Y-m-d H:i:s");
    

    
    $lenth=$redis->LLEN('list');
    if($lenth==0){
        echo("队列池无待执行订单。休息{$time}分钟后开始下轮循环...\r\n\r\n");
        sleep($time*60);
        $order=$DB->query("select * from qingka_wangke_order where status not in('已完成','已退款') and dockstatus=1");
        foreach($order as $b){
            if ($redis->sAdd('processed_orders', $b['oid'])) {
                $redis->lPush("list", $b['oid']);
            } 
        }
        echo("获取订单数量：".$redis->LLEN('list')."条！开始执行任务...\r\n\r\n");
    }
    
    $oid=$redis->lpop('list');
    $redis->sRem('processed_orders', $oid);
    $a=$DB->get_row("select * from qingka_wangke_order where oid='{$oid}'");
    $result=processCx($oid);

    for($i=0;$i<count($result);$i++){
        $today_day=date("Y-m-d H:i:s");
        if($result[$i]['msg']=="系统繁忙，请稍后再试。"){
            echo 
                "更新订单ID：".$oid."时出现系统繁忙，自动暂停10分钟....\r\n本次出队时间：".$today_day."\r\n------------------------------------------------------\r\n";
            sleep(600);
        }

        if($result[$i]['code']==1){
            $process_new=$result[$i]['process'];
            $status_new=$result[$i]['status_text'];
            $remarks_new=$result[$i]['remarks'];
            if($process_new=='' && $status_new='' && $remarks_new=''){
                echo "订单id：".$oid."异常！跳过！\r\n本次出队时间：".$today_day."\r\n队列池剩余：".$redis->LLEN('list')."条订单正在执行\r\n------------------------------------------------------\r\n";
            }else{
                if($process_new==$a['process'] && $status_new==$a['status'] && $remarks_new == $a['remarks']){
                    echo "订单id：".$oid."状态无需更新，跳过！\r\n本次出队时间：".$today_day."\r\n队列池剩余：".$redis->LLEN('list')."条订单正在执行\r\n------------------------------------------------------\r\n";
                }else{
                    $DB->query("update qingka_wangke_order set `name`='{$result[$i]['name']}',`yid`='{$result[$i]['yid']}',`status`='{$result[$i]['status_text']}',`courseStartTime`='{$result[$i]['kcks']}',`courseEndTime`='{$result[$i]['kcjs']}',`examStartTime`='{$result[$i]['ksks']}',`examEndTime`='{$result[$i]['ksjs']}',`process`='{$result[$i]['process']}',`remarks`='{$result[$i]['remarks']}' where `oid`='{$oid}'");
                    echo "订单ID：".$oid."\r\n状态更新：".$a['status']."=>".$status_new."\r\n进度更新：".$a['process']."=>".$process_new."\r\n备注更新：".$a['remarks']."=>".$remarks_new."\r\n本次出队时间：".$today_day."\r\n队列池剩余：".$redis->LLEN('list')."条订单正在执行\r\n------------------------------------------------------\r\n";
                }
            } 
        }else{
            echo "订单id：".$oid."异常，跳过！\r\n本次出队时间：".$today_day."\r\n队列池剩余：".$redis->LLEN('list')."条订单正在执行\r\n------------------------------------------------------\r\n";
        }
    }
    
    sleep($sleep);
}
?>