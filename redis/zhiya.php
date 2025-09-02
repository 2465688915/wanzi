<?php
// 设置时区
date_default_timezone_set('Asia/Shanghai');

// 引入配置文件
include('../confing/common.php');

// 记录日志函数
function writeLog($message) {
    $logFile = dirname(__FILE__).'/logs/zhiya_check_'.date('Y-m-d').'.log';
    $logMessage = date('Y-m-d H:i:s') . ' - ' . $message . "\n";
    
    // 确保日志目录存在
    if (!is_dir(dirname($logFile))) {
        mkdir(dirname($logFile), 0777, true);
    }
    
    file_put_contents($logFile, $logMessage, FILE_APPEND);
}

try {
    // 记录开始执行的日志
    writeLog('开始检查质押到期状态...');
    
    // 获取所有状态为1（生效中）的质押记录
    $query = $DB->query("SELECT a.*, b.days, b.amount, u.user 
                        FROM qingka_wangke_zhiya_records a 
                        LEFT JOIN qingka_wangke_zhiya_config b ON b.id=a.config_id 
                        LEFT JOIN qingka_wangke_user u ON u.uid=a.uid 
                        WHERE a.status=1");
    
    $expired_count = 0;
    while($row = $DB->fetch($query)) {
        // 计算到期时间
        $endtime = strtotime($row['addtime']) + ($row['days'] * 86400);
        
        // 如果已到期，更新状态并退款
        if(time() > $endtime) {
            // 更新状态为已到期
            $DB->query("UPDATE qingka_wangke_zhiya_records SET 
                        status=2,  
                        endtime=NOW() 
                        WHERE id='{$row['id']}'");
            
            // 退款
            $DB->query("UPDATE qingka_wangke_user SET money=money+{$row['amount']} WHERE uid='{$row['uid']}'");
            
            // 记录详细日志
            writeLog("质押记录ID:{$row['id']} 用户:{$row['user']} 金额:{$row['amount']}元 已到期，自动退款{$row['amount']}元并更新状态");
            
            // 写入站内wlog
            if(function_exists('wlog')){
                wlog($row['uid'], '质押到期', "质押到期自动退款{$row['amount']}元", $row['amount']);
            }
            
            $expired_count++;
        }
    }
    
    // 记录执行完成的日志
    writeLog("检查完成，共有{$expired_count}条记录已到期");
    
} catch (Exception $e) {
    // 记录错误日志
    writeLog('错误：' . $e->getMessage());
}