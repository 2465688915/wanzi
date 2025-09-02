<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>订单查询</title>
    <link rel="stylesheet" href="https://unpkg.com/element-ui/lib/theme-chalk/index.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            -webkit-tap-highlight-color: transparent;
        }
        
        body {
            background: #f7f8fa;
            color: #323233;
            font-family: -apple-system, BlinkMacSystemFont, 'Helvetica Neue', Helvetica, Segoe UI, Arial, Roboto, 'PingFang SC', 'miui', 'Hiragino Sans GB', 'Microsoft Yahei', sans-serif;
        }

        .app-container {
            padding: 12px;
            max-width: 600px;
            margin: 0 auto;
        }

        .search-section {
            position: sticky;
            top: 0;
            z-index: 100;
            background: #f7f8fa;
            padding: 12px 0;
        }

        .search-wrapper {
            background: #fff;
            border-radius: 8px;
            padding: 16px;
            box-shadow: 0 1px 2px rgba(0,0,0,0.05);
        }

        .search-input {
            margin-bottom: 12px;
        }

        .order-list {
            margin-top: 12px;
        }

        .order-item {
            background: #fff;
            border-radius: 8px;
            margin-bottom: 12px;
            overflow: hidden;
        }

        .order-header {
            padding: 12px 16px;
            border-bottom: 1px solid #f5f6f7;
        }

        .order-body {
            padding: 16px;
        }

        .order-footer {
            padding: 12px 16px;
            background: #fafafa;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .order-id {
            font-size: 15px;
            font-weight: 500;
            color: #323233;
        }

        .order-time {
            font-size: 12px;
            color: #969799;
            margin-top: 4px;
        }

        .info-row {
            display: flex;
            margin-bottom: 8px;
            font-size: 14px;
            line-height: 20px;
        }

        .info-label {
            color: #969799;
            width: 56px;
            flex-shrink: 0;
        }

        .info-value {
            color: #323233;
            flex: 1;
        }

        .progress-section {
            flex: 1;
            margin: 0 12px;
        }

        .el-progress-bar__outer {
            background-color: #f2f3f5;
        }

        .el-tag {
            border-radius: 4px;
            font-size: 12px;
            height: 24px;
            line-height: 22px;
        }

        .el-button--mini {
            padding: 0 12px;
            height: 24px;
            line-height: 22px;
            font-size: 12px;
        }

        .empty-tip {
            text-align: center;
            padding: 32px 0;
            color: #969799;
            font-size: 14px;
        }

        .el-input__inner {
            border-radius: 8px;
        }

        .el-button {
            border-radius: 8px;
        }

        .el-message {
            min-width: auto !important;
            width: 90% !important;
            padding: 12px 16px;
            border-radius: 8px;
            top: 24px;
        }

        .el-message-box {
            width: 90% !important;
            border-radius: 12px;
        }

        .el-message-box__btns .el-button {
            font-size: 14px;
        }

        .tips-section {
            background: #fff7e6;
            color: #ed6a0c;
            font-size: 13px;
            padding: 8px 16px;
            border-radius: 8px;
            margin-bottom: 12px;
            line-height: 1.5;
            display: flex;
            align-items: center;
        }
        
        .tips-section i {
            margin-right: 6px;
            font-size: 16px;
        }
        
        .loading-placeholder {
            background: #fff;
            border-radius: 8px;
            padding: 32px;
            text-align: center;
            color: #909399;
            margin-top: 12px;
        }
        
        .loading-placeholder .el-loading-spinner {
            margin-bottom: 12px;
        }
    </style>
</head>
<body>
    <div id="app">
        <div class="app-container">
            <div class="tips-section">
                <i class="el-icon-warning-outline"></i>
                <span>温馨提示：请输入完整账号进行查询，如遇问题请联系客服</span>
            </div>
            
            <div class="search-section">
                <div class="search-wrapper">
                    <el-input
                        v-model="searchForm.username"
                        placeholder="请输入账号"
                        clearable
                        class="search-input"
                        @keyup.enter.native="handleSearch"
                        prefix-icon="el-icon-search">
                    </el-input>
                    <el-button 
                        type="primary" 
                        @click="handleSearch" 
                        :loading="loading"
                        style="width: 100%">
                        查询订单
                    </el-button>
                </div>
            </div>

            <div v-if="initialLoading" class="loading-placeholder">
                <el-loading-spinner></el-loading-spinner>
                <div>正在加载...</div>
            </div>

            <div class="order-list" v-if="orderList.length">
                <div 
                    v-for="item in orderList" 
                    :key="item.id"
                    class="order-item">
                    <div class="order-header">
                        <div class="order-id">订单号：{{item.id}}</div>
                        <div class="order-time">{{item.addtime}}</div>
                    </div>
                    <div class="order-body">
                        <div class="info-row">
                            <span class="info-label">平台</span>
                            <span class="info-value">{{item.ptname}}</span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">学校</span>
                            <span class="info-value">{{item.school}}</span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">账号</span>
                            <span class="info-value">{{item.user}}</span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">课程</span>
                            <span class="info-value">{{item.kcname}}</span>
                        </div>
                        <div class="info-row" v-if="item.remarks">
                            <span class="info-label">备注</span>
                            <span class="info-value">{{item.remarks}}</span>
                        </div>
                    </div>
                    <div class="order-footer">
                        <el-tag :type="getStatusType(item.status)">
                            {{item.status}}
                        </el-tag>
                        <div class="progress-section">
                            <el-progress 
                                :percentage="parseInt(item.process) || 0"
                                :status="getProgressStatus(item.process)"
                                :stroke-width="4">
                            </el-progress>
                        </div>
                        <el-button 
                            type="primary"
                            size="mini"
                            @click="handleResub(item)"
                            :loading="item.resubLoading"
                            :disabled="!canResub(item.status)">
                            补刷
                        </el-button>
                    </div>
                </div>
            </div>

            <div v-if="!orderList.length && !loading" class="empty-tip">
                暂无订单数据
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/vue@2.6.14"></script>
    <script src="https://unpkg.com/element-ui/lib/index.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>
    <script>
        ELEMENT.Dialog.props.lockScroll.default = false;

        new Vue({
            el: '#app',
            data() {
                return {
                    searchForm: {
                        username: ''
                    },
                    orderList: [],
                    loading: false,
                    initialLoading: true
                }
            },
            created() {
                // 模拟初始加载
                setTimeout(() => {
                    this.initialLoading = false;
                }, 1500);
            },
            methods: {
                handleSearch() {
                    if (!this.searchForm.username) {
                        this.$message({
                            message: '请输入账号',
                            type: 'warning',
                            customClass: 'custom-message'
                        });
                        return;
                    }
                    
                    this.loading = true;
                    axios.post('api.php?act=chadan', {
                        username: this.searchForm.username
                    }, {
                        headers: {
                            'Content-Type': 'application/json'
                        }
                    })
                    .then(response => {
                        const res = response.data;
                        if (res.code === 1) {
                            this.orderList = res.data.map(item => ({
                                ...item,
                                resubLoading: false
                            }));
                            if (res.data.length === 0) {
                                this.$message({
                                    message: '未查询到相关订单',
                                    type: 'info',
                                    customClass: 'custom-message'
                                });
                            }
                        } else {
                            this.$message({
                                message: res.msg || '查询失败',
                                type: 'error',
                                customClass: 'custom-message'
                            });
                            this.orderList = [];
                        }
                    })
                    .catch(error => {
                        console.error('查询失败:', error);
                        this.$message({
                            message: '网络错误，请稍后重试',
                            type: 'error',
                            customClass: 'custom-message'
                        });
                        this.orderList = [];
                    })
                    .finally(() => {
                        this.loading = false;
                    });
                },
                handleResub(item) {
                    this.$msgbox({
                        title: '提示',
                        message: '确定要补刷该订单吗?',
                        showCancelButton: true,
                        confirmButtonText: '确定',
                        cancelButtonText: '取消',
                        type: 'warning',
                        customClass: 'custom-message-box'
                    }).then(() => {
                        const index = this.orderList.findIndex(order => order.id === item.id);
                        if(index > -1) {
                            this.$set(this.orderList[index], 'resubLoading', true);
                        }
                        
                        axios.post('api.php?act=budan', {
                            id: item.id
                        }, {
                            headers: {
                                'Content-Type': 'application/json'
                            }
                        })
                        .then(response => {
                            const res = response.data;
                            if (res.code === 1) {
                                this.$message({
                                    message: res.msg || '补刷成功',
                                    type: 'success',
                                    customClass: 'custom-message'
                                });
                                this.handleSearch();
                            } else {
                                this.$message({
                                    message: res.msg || '补刷失败',
                                    type: 'error',
                                    customClass: 'custom-message'
                                });
                            }
                        })
                        .catch(error => {
                            console.error('补刷失败:', error);
                            this.$message({
                                message: '网络错误，请稍后重试',
                                type: 'error',
                                customClass: 'custom-message'
                            });
                        })
                        .finally(() => {
                            if(index > -1) {
                                this.$set(this.orderList[index], 'resubLoading', false);
                            }
                        });
                    }).catch(() => {});
                },
                canResub(status) {
                    return !['已完成', '已退款'].includes(status);
                },
                getStatusType(status) {
                    const statusMap = {
                        '已完成': 'success',
                        '进行中': 'primary',
                        '待处理': 'warning',
                        '已失败': 'danger',
                        '已退款': 'info'
                    };
                    return statusMap[status] || 'info';
                },
                getProgressStatus(process) {
                    const percentage = parseInt(process) || 0;
                    if (percentage === 100) return 'success';
                    if (percentage > 0) return '';
                    return 'exception';
                }
            }
        });
    </script>
</body>
</html>
