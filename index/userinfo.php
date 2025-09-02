<?php
$title='个人资料';
include('head.php');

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

// 准备所有前端需要的数据
$frontend_data = json_encode([
    'stats' => [
        'user_stats' => $user_stats,
        'agent_stats' => $agent_stats,
        'order_stats' => [
            'total_orders' => intval($order_stats['total_orders']),
            'today_orders' => intval($order_stats['today_orders']),
            'completed_orders' => intval($order_stats['completed_orders']),
            'processing_orders' => intval($order_stats['processing_orders'])
        ],
        'class_stats' => $class_stats
    ],
    'abnormalOrders' => $abnormalOrders,
    'userinfo' => [
        'uid' => $userrow['uid'],
        'user' => $userrow['user'],
        'money' => $userrow['money'],
        'zcz' => $userrow['zcz'],
        'addprice' => $userrow['addprice'],
        'yqm' => $userrow['yqm'],
        'yqprice' => $userrow['yqprice'],
        'key' => $userrow['key'],
        'name' => $userrow['name'],
        'notice' => $userrow['notice']
    ]
]);
?>

<div id="app">
    <el-container>
        <el-main>
            <!-- 仪表盘统计卡片 -->
            <el-card class="box-card">
                <div slot="header" class="clearfix">
                    <span>仪表盘统计</span>
                </div>
                <!-- 统计卡片 -->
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

                <!-- 个人资料信息 -->
                <div class="dashboard-divider">
                    <i class="el-icon-user"></i>
                    个人资料
                </div>
                <div class="user-profile-section" style="margin-top: 12px;">
                    <!-- 个人信息部分 -->
                    <div class="profile-main">
                        <div class="user-profile-left">
                            <div class="user-avatar">
                                <img :src="'http://q2.qlogo.cn/headimg_dl?dst_uin=' + row.user + '&spec=100'" class="avatar-img">
                                <div class="avatar-badge">
                                    <i class="el-icon-s-custom"></i>
                                </div>
                            </div>
                            <div class="user-info">
                                <div class="user-name">
                                    <span class="name-text">{{row.name || '<?=$conf['sitename']?>'}}</span>
                                    <el-tag size="small" type="primary" effect="dark" class="uid-tag">
                                        UID: {{row.uid}}
                                    </el-tag>
                                </div>
                                <div class="user-meta">
                                    <div class="meta-item">
                                        <i class="el-icon-user"></i>
                                        <span>{{row.user}}</span>
                                    </div>
                                    <div class="meta-item">
                                        <i class="el-icon-discount"></i>
                                        <span>专属折扣 {{row.addprice}}%</span>
                                    </div>
                                    <div class="meta-item">
                                        <i class="el-icon-tickets"></i>
                                        <span>邀请码：{{row.yqm}}</span>
                                    </div>
                                    <div class="meta-item rate-item">
                                        <div class="rate-info">
                                            <i class="el-icon-share"></i>
                                            <span>下级费率 {{row.yqprice}}%</span>
                                        </div>
                                        <el-button 
                                            type="primary" 
                                            size="mini" 
                                            @click="szyqprice" 
                                            :loading="loading"
                                            class="rate-btn">
                                            设置费率
                                        </el-button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 公告部分 -->
                    <div class="notice-section">
                        <div class="section-header">
                            <div class="header-left">
                                <i class="el-icon-bell"></i>
                                <span>我的公告</span>
                            </div>
                            <el-button type="success" size="small" @click="setNotice" :loading="loading">
                                <i class="el-icon-edit"></i>
                                设置公告
                            </el-button>
                        </div>
                        <div class="notice-content" :class="{'empty': !row.notice}">
                            <span v-if="row.notice">{{row.notice}}</span>
                            <span v-else class="empty-notice">
                                <i class="el-icon-chat-dot-square"></i>
                                暂无公告
                            </span>
                        </div>
                    </div>
                </div>

                <!-- 课程分类统计 -->
                <div class="dashboard-divider">
                    <i class="el-icon-collection"></i>
                    课程分类统计
                    <el-tag size="small" type="info">{{ stats.class_stats.length }}个分类</el-tag>
                </div>
                <el-table :data="stats.class_stats" style="width:100%;margin-top:12px;margin-bottom:24px;">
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
                <el-table :data="abnormalOrders" style="width:100%;margin-top:12px;">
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
        </el-main>
    </el-container>
</div>

<script>
new Vue({
    el: '#app',
    data() {
        const data = <?php echo $frontend_data; ?>;
        return {
            row: data.userinfo,
            loading: false,
            stats: data.stats,
            abnormalOrders: data.abnormalOrders
        }
    },
    methods: {
        // 只保留设置公告方法
        setNotice() {
            this.$prompt('设置代理公告，您的代理可看到', '设置公告', {
                confirmButtonText: '确定',
                cancelButtonText: '取消',
                inputType: 'textarea',
                inputValue: this.row.notice
            }).then(({ value }) => {
                this.loading = true;
                this.$http.post("/apisub.php?act=user_notice", {
                    notice: value
                }).then(res => {
                    if(res.data.code == 1) {
                        this.$message.success('设置成功');
                        setTimeout(() => {
                            window.location.reload();
                        }, 1500);
                    } else {
                        this.$message.error(res.data.msg || '设置失败');
                    }
                }).finally(() => {
                    this.loading = false;
                });
            });
        },
        // 设置下级默认费率
        szyqprice() {
            // 在打开弹窗前记录滚动位置
            const scrollPosition = window.pageYOffset || document.documentElement.scrollTop;
            
            this.$prompt('设置下级默认费率，首次自动生成邀请码', '温馨提示', {
                confirmButtonText: '确定',
                cancelButtonText: '取消',
                inputPattern: /^\d*\.?\d*$/,
                inputErrorMessage: '请输入有效的数字（可包含小数）',
                beforeClose: (action, instance, done) => {
                    // 恢复滚动位置
                    window.scrollTo(0, scrollPosition);
                    done();
                },
                lockScroll: false, // 禁用 element-ui 的滚动锁定
                modal: true,
                closeOnClickModal: false
            }).then(({ value }) => {
                if (isNaN(value) || value === '') {
                    this.$message.error('请输入有效的数字');
                    return;
                }
                
                this.loading = true;
                this.$http.post("/apisub.php?act=yqprice", {
                    yqprice: value
                }).then(res => {
                    if(res.data.code == 1) {
                        this.$message.success(res.data.msg);
                        window.location.reload();
                    } else {
                        this.$message.error(res.data.msg);
                    }
                }).finally(() => {
                    this.loading = false;
                });
            }).catch(() => {
                // 取消时也恢复滚动位置
                window.scrollTo(0, scrollPosition);
            });
        }
    }
});
</script>

<style>
/* 个人资料卡片基础样式 */
.user-profile-section {
    background: #fff;
    border-radius: 12px;
    padding: 24px;
    box-shadow: 0 2px 12px 0 rgba(0,0,0,0.05);
}

/* 主要信息区域 */
.profile-main {
    position: relative;
}

.user-profile-left {
    display: flex;
    align-items: flex-start;
    gap: 24px;
}

/* 头像样式 */
.user-avatar {
    position: relative;
    flex-shrink: 0;
}

.avatar-img {
    width: 88px;
    height: 88px;
    border-radius: 16px;
    box-shadow: 0 4px 16px rgba(0,0,0,0.08);
    transition: all 0.3s ease;
}

.avatar-img:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(0,0,0,0.12);
}

.avatar-badge {
    position: absolute;
    right: -6px;
    bottom: -6px;
    width: 24px;
    height: 24px;
    background: #409EFF;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 14px;
    box-shadow: 0 2px 6px rgba(64,158,255,0.3);
}

/* 用户信息样式 */
.user-info {
    flex: 1;
    min-width: 0;
    padding-top: 8px;
}

.user-name {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 16px;
}

.name-text {
    font-size: 16px;
    font-weight: 600;
    color: #303133;
}

.uid-tag {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 0 8px;
    height: 24px;
    font-weight: normal;
}

.user-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 20px;
}

.meta-item {
    display: flex;
    align-items: center;
    gap: 8px;
    color: #606266;
    font-size: 14px;
    background: #f8f9fa;
    padding: 6px 12px;
    border-radius: 6px;
}

.meta-item i {
    color: #409EFF;
}

/* 公告部分样式 */
.notice-section {
    margin-top: 24px;
    padding-top: 24px;
    border-top: 1px solid #ebeef5;
}

.section-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 16px;
}

.header-left {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 16px;
    font-weight: 600;
    color: #303133;
}

.header-left i {
    color: #409EFF;
}

.notice-content {
    background: #f8f9fa;
    border-radius: 8px;
    padding: 16px;
    min-height: 60px;
    font-size: 14px;
    line-height: 1.6;
    color: #606266;
}

.notice-content.empty {
    display: flex;
    align-items: center;
    justify-content: center;
}

.empty-notice {
    color: #909399;
    display: flex;
    align-items: center;
    gap: 8px;
}

.empty-notice i {
    font-size: 18px;
}

/* 移动端适配 */
@media screen and (max-width: 768px) {
    .user-profile-section {
        padding: 16px;
    }

    .user-profile-left {
        gap: 16px;
    }

    .avatar-img {
        width: 72px;
        height: 72px;
    }

    .name-text {
        font-size: 18px;
    }

    .user-meta {
        gap: 12px;
        flex-direction: column;
    }

    .meta-item {
        font-size: 13px;
        width: 100%;
        box-sizing: border-box;
    }

    .notice-section {
        margin-top: 20px;
        padding-top: 20px;
    }

    .header-left {
        font-size: 15px;
    }

    .notice-content {
        padding: 12px;
        font-size: 13px;
    }
}

/* 暗色模式适配 */
@media (prefers-color-scheme: dark) {
    .user-profile-section {
        background: #1a1a1a;
    }

    .name-text {
        color: #e0e0e0;
    }

    .meta-item {
        background: #242424;
        color: #a0a0a0;
    }

    .meta-item i {
        color: #409EFF;
    }

    .notice-section {
        border-top-color: #363636;
    }

    .header-left {
        color: #e0e0e0;
    }

    .notice-content {
        background: #242424;
        color: #a0a0a0;
    }

    .empty-notice {
        color: #909399;
    }
}

/* 添加仪表盘样式 */
.dashboard-row {
    display: flex;
    flex-wrap: wrap;
    margin: -8px;
}
.dashboard-card2 {
    flex: 0 0 25%;
    padding: 8px;
    box-sizing: border-box;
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

@media screen and (max-width: 768px) {
    .dashboard-card2 {
        flex: 0 0 50%;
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

/* 费率设置项样式 */
.rate-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding-right: 8px !important;
}

.rate-info {
    display: flex;
    align-items: center;
    gap: 8px;
}

.rate-btn {
    padding: 4px 8px;
    font-size: 12px;
    height: 24px;
    line-height: 1;
}

.rate-btn:hover {
    opacity: 0.9;
}

/* 移动端适配补充 */
@media screen and (max-width: 768px) {
    .rate-item {
        justify-content: space-between;
    }
    
    .rate-info {
        font-size: 13px;
    }
    
    .rate-btn {
        padding: 3px 6px;
        font-size: 12px;
    }
}

/* 暗色模式适配补充 */
@media (prefers-color-scheme: dark) {
    .rate-btn {
        background-color: #409EFF;
        border-color: #409EFF;
    }
    
    .rate-btn:hover {
        background-color: #66b1ff;
        border-color: #66b1ff;
    }
}



</style>

<?php require_once("footer.php"); ?>