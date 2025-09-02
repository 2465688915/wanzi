<?php
$mod='blank';
$title='仪表盘统计';
require_once('head.php');

// 获取仪表盘统计数据
$today = date('Y-m-d');
$where = $userrow['uid'] == 1 ? "1=1" : "uid='{$userrow['uid']}'";

// 用户统计
$user_stats = array(
    'balance' => $userrow['money'],
    'today_cost' => $DB->count("SELECT IFNULL(SUM(fees),0) FROM qingka_wangke_order WHERE {$where} AND TO_DAYS(addtime) = TO_DAYS(NOW())")
);

// 代理统计
if($userrow['uid'] == 1) {
    $agent_stats = array(
        'total_agents' => $DB->count("SELECT COUNT(*) FROM qingka_wangke_user"),
        'active_agents' => $DB->count("SELECT COUNT(DISTINCT uid) FROM qingka_wangke_log WHERE addtime >= DATE_SUB(NOW(), INTERVAL 7 DAY) AND type='添加任务'")
    );
} else {
    $agent_stats = array(
        'total_agents' => $DB->count("SELECT COUNT(*) FROM qingka_wangke_user WHERE uuid='{$userrow['uid']}'"),
        'active_agents' => $DB->count("SELECT COUNT(DISTINCT uid) FROM qingka_wangke_log WHERE uid IN (SELECT uid FROM qingka_wangke_user WHERE uuid='{$userrow['uid']}') AND addtime >= DATE_SUB(NOW(), INTERVAL 7 DAY) AND type='添加任务'")
    );
}

// 订单统计
$order_stats = $DB->get_row("SELECT 
    COUNT(*) as total_orders,
    SUM(CASE WHEN TO_DAYS(addtime) = TO_DAYS(NOW()) THEN 1 ELSE 0 END) as today_orders,
    SUM(CASE WHEN status='已完成' THEN 1 ELSE 0 END) as completed_orders,
    SUM(CASE WHEN status != '已完成' THEN 1 ELSE 0 END) as processing_orders
FROM qingka_wangke_order WHERE {$where}");

// 课程分类统计
$class_stats = array();
$query = $DB->query("SELECT 
    c.name as class_name,
    COUNT(o.oid) as order_count,
    SUM(CASE WHEN o.status='已完成' THEN 1 ELSE 0 END) as completed_count,
    SUM(CASE WHEN o.status !='已完成' THEN 1 ELSE 0 END) as processing_count
FROM qingka_wangke_class c
LEFT JOIN qingka_wangke_order o ON c.cid = o.cid AND {$where}
WHERE c.status = 1
GROUP BY c.cid
HAVING order_count > 0
ORDER BY order_count DESC
LIMIT 5");

while($row = $DB->fetch($query)) {
    $class_stats[] = array(
        'class_name' => $row['class_name'],
        'order_count' => intval($row['order_count']),
        'completed_count' => intval($row['completed_count']),
        'processing_count' => intval($row['processing_count']),
        'completion_rate' => $row['order_count'] > 0 ? 
            round(($row['completed_count'] / $row['order_count']) * 100, 1) : 0
    );
}

// 获取异常订单列表
$abnormalOrders = array();
$sql = "SELECT o.*, c.name as platform_name 
        FROM qingka_wangke_order o
        LEFT JOIN qingka_wangke_class c ON o.cid = c.cid
        WHERE {$where} AND (
            o.status = '异常' OR 
            TIMESTAMPDIFF(HOUR, o.addtime, NOW()) > 168 AND o.status = '进行中' and o.ptname not like '%智慧树%'
        )
        ORDER BY 
            CASE WHEN o.status = '异常' THEN 0 ELSE 1 END,
            o.addtime DESC";
            
$query = $DB->query($sql);

while($row = $DB->fetch($query)) {
    $abnormalOrders[] = array(
        'ptname' => $row['platform_name'],
        'user' => $row['user'],
        'pass' => $row['pass'],
        'kcname' => $row['kcname'],
        'status' => $row['status'],
        'addtime' => $row['addtime']
    );
}

// 准备前端数据
$stats_data = json_encode([
    'user_stats' => $user_stats,
    'agent_stats' => $agent_stats,
    'order_stats' => [
        'total_orders' => intval($order_stats['total_orders']),
        'today_orders' => intval($order_stats['today_orders']),
        'completed_orders' => intval($order_stats['completed_orders']),
        'processing_orders' => intval($order_stats['processing_orders'])
    ],
    'class_stats' => $class_stats
]);

$abnormal_data = json_encode($abnormalOrders);
?>
<!--<script disable-devtool-auto src='https://cdn.jsdelivr.net/npm/disable-devtool'></script>-->
<style>
.dashboard-row {
  display: flex;
  flex-wrap: wrap;
  margin: -8px; /* 修改为负margin，用于抵消子元素的margin */
}
.dashboard-card2 {
  flex: 0 0 25%; /* 使用flex-basis确保宽度为25% */
  padding: 8px; /* 改用padding来设置间距 */
  box-sizing: border-box; /* 确保padding计入宽度 */
}
.dashboard-card2 .inner {
  background: #409EFF;
  border-radius: 12px;
  box-shadow: 0 1px 6px 0 rgba(0,0,0,0.04);
  padding: 16px 18px 12px 18px;
  display: flex;
  flex-direction: column;
  position: relative;
  color: #fff;
  transition: box-shadow .2s;
}

/* 添加媒体查询，处理移动端响应式 */
@media screen and (max-width: 768px) {
  .dashboard-card2 {
    flex: 0 0 50%; /* 手机端一行两个 */
  }
}

.dashboard-card2 .icon {
  font-size: 22px;
  margin-bottom: 6px;
  opacity: 0.85;
}
.dashboard-card2 .title {
  font-size: 13px;
  font-weight: 500;
  margin-bottom: 4px;
  opacity: 0.95;
}
.dashboard-card2 .value {
  font-size: 22px;
  font-weight: bold;
  margin-bottom: 4px;
  letter-spacing: 1px;
}
.dashboard-card2 .sub {
  font-size: 12px;
  opacity: 0.85;
}
.dashboard-card2 .inner.bg1 { background: #409EFF; }
.dashboard-card2 .inner.bg2 { background: #17c3b2; }
.dashboard-card2 .inner.bg3 { background: #7c3aed; }
.dashboard-card2 .inner.bg4 { background: #f25f5c; }

.dashboard-divider {
  margin: 24px 0 12px 0;
  font-size: 15px;
  font-weight: bold;
  color: #333;
  border-left: 4px solid #409EFF;
  padding-left: 8px;
  background: #f7fafd;
  display: flex;
  align-items: center;
  gap: 8px;
}

.dashboard-divider .el-tag {
  margin-left: 8px;
}

.el-table .status-tag {
  padding: 2px 8px;
  border-radius: 4px;
  font-size: 12px;
}

.el-table .status-tag.success {
  background-color: #f0f9eb;
  color: #67c23a;
}

.el-table .status-tag.warning {
  background-color: #fdf6ec;
  color: #e6a23c;
}

.el-table .status-tag.danger {
  background-color: #fef0f0;
  color: #f56c6c;
}

.el-table .status-tag.info {
  background-color: #f4f4f5;
  color: #909399;
}


</style>
<div id="dashboardApp" class="app-content-body">
  <el-card class="box-card">
    <div slot="header" class="clearfix">
      <span>仪表盘统计</span>
    </div>
    <!-- 卡片区整体加 loading 遮罩 -->
    <div class="dashboard-row">
      <div class="dashboard-card2">
        <div class="inner bg1">
          <div class="title">账户余额</div>
          <div class="value">￥{{ Number(stats.user_stats.balance).toFixed(2) }}</div>
          <div class="sub">今日消费：￥{{ Number(stats.user_stats.today_cost).toFixed(2) }}</div>
        </div>
      </div>
      <div class="dashboard-card2">
        <div class="inner bg2">
          <div class="title">总订单</div>
          <div class="value">{{ stats.order_stats.total_orders }}</div>
          <div class="sub">今日新增：+{{ stats.order_stats.today_orders }}</div>
        </div>
      </div>
      <div class="dashboard-card2">
        <div class="inner bg3">
          <div class="title">代理总数</div>
          <div class="value">{{ stats.agent_stats.total_agents }}</div>
          <div class="sub">活跃代理：{{ stats.agent_stats.active_agents }}</div>
        </div>
      </div>
      <div class="dashboard-card2">
        <div class="inner bg4">
          <div class="title">已完成订单</div>
          <div class="value">{{ stats.order_stats.completed_orders }}</div>
          <div class="sub">进行中订单：{{ stats.order_stats.processing_orders }}</div>
        </div>
      </div>
    </div>

    <!-- 课程分类统计（前5） -->
    <div class="dashboard-divider">
      <i class="el-icon-collection"></i>
      课程分类统计（前5）
      <el-tag size="small" type="info">{{ stats.class_stats.length }}个分类</el-tag>
    </div>
    <el-table :data="stats.class_stats" style="width:100%;margin-bottom:24px;">
      <el-table-column prop="class_name" label="分类" show-overflow-tooltip>
        <template slot-scope="scope">
          <el-tag size="small" type="primary">{{ scope.row.class_name }}</el-tag>
        </template>
      </el-table-column>
      <el-table-column prop="order_count" label="订单数" show-overflow-tooltip></el-table-column>
      <el-table-column prop="completed_count" label="已完成" show-overflow-tooltip></el-table-column>
      <el-table-column prop="processing_count" label="进行中" show-overflow-tooltip></el-table-column>
      <el-table-column prop="completion_rate" label="完成率(%)" show-overflow-tooltip>
        <template slot-scope="scope">
          <el-tag size="small" :type="scope.row.completion_rate >= 80 ? 'success' : scope.row.completion_rate >= 50 ? 'warning' : 'danger'">
            {{ scope.row.completion_rate }}%
          </el-tag>
        </template>
      </el-table-column>
    </el-table>

    <!-- 异常订单 -->
    <div class="dashboard-divider">
      <i class="el-icon-warning-outline"></i>
      异常订单
      <el-tag size="small" type="danger">{{ abnormalOrders.length }}条记录</el-tag>
    </div>
    <el-table :data="abnormalOrders" style="width:100%;">
      <el-table-column prop="ptname" label="平台" show-overflow-tooltip></el-table-column>
      <el-table-column prop="user" label="账号" show-overflow-tooltip></el-table-column>
      <el-table-column prop="pass" label="密码" show-overflow-tooltip></el-table-column>
      <el-table-column prop="kcname" label="课程" show-overflow-tooltip></el-table-column>
      <el-table-column prop="status" label="状态" show-overflow-tooltip>
        <template slot-scope="scope">
          <el-tag size="small" type="danger">
            {{ scope.row.status }}
          </el-tag>
        </template>
      </el-table-column>
      <el-table-column prop="addtime" label="下单时间" show-overflow-tooltip></el-table-column>
    </el-table>
  </el-card>
</div>


<script>
new Vue({
  el: '#dashboardApp',
  data: {
    stats: <?php echo $stats_data; ?>,
    abnormalOrders: <?php echo $abnormal_data; ?>
  }
});
</script>
<?php require_once('footer.php'); ?>