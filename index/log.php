<?php
$mod='blank';
$title='日志列表';
require_once('head.php');
?>

<div class="app-content-body" id="app">
    <el-container>
        <el-main>
            <el-card class="box-card">
                <div slot="header" class="clearfix">
                    <span>操作日志</span>
                </div>
                <!-- 搜索栏 -->
                <div class="search-bar">
                    <el-form :inline="!isMobile" size="small">
                        <el-row :gutter="20">
                            <el-col :xs="24" :sm="18" :md="18" :lg="18">
                                <div class="input-group">
                                    <el-form-item class="search-item">
                                        <el-select v-model="type" placeholder="操作类型" clearable>
                                            <el-option label="所有" value="所有"></el-option>
                                            <el-option label="登录" value="登录"></el-option>
                                            <el-option label="添加任务" value="添加任务"></el-option>
                                            <el-option label="批量提交" value="批量提交"></el-option>
                                            <el-option label="API添加任务" value="API添加任务"></el-option>
                                            <el-option label="上级充值" value="上级充值"></el-option>
                                            <el-option label="代理充值" value="代理充值"></el-option>
                                            <el-option label="修改费率" value="修改费率"></el-option>
                                            <el-option label="查课" value="查课"></el-option>
                                            <el-option label="API查课" value="API查课"></el-option>
                                            <el-option label="在线充值" value="在线充值"></el-option>
                                            <el-option label="订单退款" value="订单退款"></el-option>
                                        </el-select>
                                    </el-form-item>
                                    <el-form-item class="search-item">
                                        <el-select v-model="types" placeholder="查询条件" clearable>
                                            <el-option label="用户UID" value="1"></el-option>
                                            <el-option label="操作内容" value="2"></el-option>
                                            <el-option label="积分变动" value="3"></el-option>
                                            <el-option label="操作时间" value="4"></el-option>
                                        </el-select>
                                    </el-form-item>
                                    <el-form-item class="search-item">
                                        <el-input v-model="keyword" placeholder="请输入查询内容" clearable></el-input>
                                    </el-form-item>
                                    <el-form-item class="search-item search-btn">
                                    <el-button type="primary" icon="el-icon-search" @click="search">查询</el-button>
                                </el-form-item>
                                </div>
                            </el-col>
                        </el-row>
                    </el-form>
                </div>

                <!-- 表格 -->
                <el-table 
                    :data="row.data" 
                    stripe 
                    v-loading="loading"
                    border
                    style="width: 100%">
                    <el-table-column prop="id" label="ID" width="80"></el-table-column>
                    <el-table-column prop="uid" label="用户ID" width="100"></el-table-column>
                    <el-table-column label="类型" width="120">
                        <template slot-scope="scope">
                            <el-tag :type="getTypeTag(scope.row.type)">{{scope.row.type}}</el-tag>
                        </template>
                    </el-table-column>
                    <el-table-column prop="money" label="积分变动" width="100"></el-table-column>
                    <el-table-column prop="text" label="操作内容" show-overflow-tooltip></el-table-column>
                    <el-table-column prop="addtime" label="操作时间" width="160"></el-table-column>
                    <el-table-column prop="ip" label="操作IP" width="140"></el-table-column>
                </el-table>

                <!-- 分页 -->
                <div class="pagination-container">
                    <div class="pagination-info">
                        共 {{row.total}} 条记录
                    </div>
                    <el-pagination
                        @size-change="handleSizeChange"
                        @current-change="handleCurrentChange"
                        :current-page="currentPage"
                        :page-sizes="[10, 20, 30, 50]"
                        :page-size="pageSize"
                        :pager-count="isMobile ? 5 : 7"
                        :small="isMobile"
                        layout="sizes, prev, pager, next, jumper"
                        :total="row.total">
                    </el-pagination>
                </div>
            </el-card>
        </el-main>
    </el-container>
</div>
<?php require_once('footer.php');?>

<script>
new Vue({
    el: '#app',
    data() {
        return {
            row: {},
            loading: false,
            currentPage: 1,
            pageSize: 10,
            type: '',
            types: '',
            keyword: '',
            isMobile: false
        }
    },
    methods: {
        // 获取类型标签样式
        getTypeTag(type) {
            const typeMap = {
                '添加任务': 'success',
                '批量提交': 'success',
                'API添加任务': 'success',
                '登录': 'info',
                '修改费率': 'info',
                '上级充值': 'success',
                '代理充值': 'warning',
                '查课': 'warning',
                'API查课': 'warning',
                '在线充值': 'primary',
                '订单退款': 'danger'
            };
            return typeMap[type] || '';
        },

        // 搜索
        search() {
            this.currentPage = 1;
            this.getList();
        },

        // 获取列表数据
        getList() {
            this.loading = true;
            this.$http.post("/apisub.php?act=loglist", {
                page: this.currentPage,
                limit: this.pageSize,
                type: this.type,
                types: this.types,
                qq: this.keyword
            }).then(res => {
                if(res.data.code === 1) {
                    this.row = res.data;
                } else {
                    this.$message.error(res.data.msg || '获取数据失败');
                }
            }).catch(() => {
                this.$message.error('网络请求失败');
            }).finally(() => {
                this.loading = false;
            });
        },

        // 处理每页显示数量变化
        handleSizeChange(val) {
            this.pageSize = val;
            this.getList();
        },
        
        // 处理页码变化
        handleCurrentChange(val) {
            this.currentPage = val;
            this.getList();
        },
        
        checkDevice() {
            this.isMobile = window.innerWidth <= 768;
        }
    },
    mounted() {
        this.checkDevice();
        window.addEventListener('resize', this.checkDevice);
        this.getList();
    },
    beforeDestroy() {
        window.removeEventListener('resize', this.checkDevice);
    }
});
</script>
