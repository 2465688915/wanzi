<?php
require_once('shopHead.php');
?>

<div class="app-content-body" id="app">
    <el-card class="box-card">
        <div slot="header" class="clearfix">
            <span>支付订单管理</span>
        </div>

        <!-- 搜索栏 -->
        <el-form :inline="true" :model="searchForm" size="small">
            <el-form-item label="订单号">
                <el-input v-model="searchForm.order_no" placeholder="请输入订单号"></el-input>
            </el-form-item>
            <el-form-item label="支付状态">
                <el-select v-model="searchForm.status" placeholder="请选择状态">
                    <el-option label="全部" value=""></el-option>
                    <el-option label="待支付" value="pending"></el-option>
                    <el-option label="处理中" value="processing"></el-option>
                    <el-option label="已完成" value="completed"></el-option>
                </el-select>
            </el-form-item>
            <el-form-item>
                <el-button type="primary" @click="getOrders">查询</el-button>
                <el-button @click="resetSearch">重置</el-button>
            </el-form-item>
        </el-form>

        <!-- 数据表格 -->
        <el-table :data="orders" v-loading="loading" border style="width: 100%">
            <el-table-column prop="order_no" label="订单号" width="180"></el-table-column>
            <el-table-column prop="amount" label="金额" width="100">
                <template slot-scope="scope">
                    ¥{{ scope.row.amount }}
                </template>
            </el-table-column>
            <el-table-column prop="payment_method" label="支付方式" width="100">
                <template slot-scope="scope">
                    {{ scope.row.payment_method === 'wxpay' ? '微信支付' : '支付宝' }}
                </template>
            </el-table-column>
            <el-table-column prop="status" label="状态" width="100">
                <template slot-scope="scope">
                    <el-tag :type="getStatusType(scope.row.status)">
                        {{ getStatusText(scope.row.status) }}
                    </el-tag>
                </template>
            </el-table-column>
            <el-table-column prop="user_account" label="购买账号"></el-table-column>
            <el-table-column prop="user_password" label="购买密码"></el-table-column>
            <el-table-column prop="courses" label="课程名称" show-overflow-tooltip>
                <template slot-scope="scope">
                    <template v-if="scope.row.courses">
                        <div v-for="(course, index) in parseCourses(scope.row.courses)" :key="index">
                            {{ course.name }}
                        </div>
                    </template>
                </template>
            </el-table-column>
            <el-table-column prop="seller" label="卖家" v-if="isAdmin"></el-table-column>
            <el-table-column prop="create_time" label="创建时间" width="180"></el-table-column>
            <el-table-column label="操作" width="120">
                <template slot-scope="scope">
                    <el-button 
                        v-if="scope.row.status === 'pending'"
                        size="mini" 
                        type="success" 
                        @click="handleCompensate(scope.row)">
                        补单
                    </el-button>
                    <el-button 
                        v-else
                        size="mini" 
                        type="info" 
                        disabled>
                        补单
                    </el-button>
                </template>
            </el-table-column>
        </el-table>

        <!-- 分页 -->
        <div class="pagination-container">
            <el-pagination
                @size-change="handleSizeChange"
                @current-change="handleCurrentChange"
                :current-page="page"
                :page-sizes="[10, 20, 50, 100]"
                :page-size="limit"
                layout="total, sizes, prev, pager, next, jumper"
                :total="total">
            </el-pagination>
        </div>
    </el-card>
</div>

<?php require_once('shopFooter.php');?>

<script>
new Vue({
    el: '#app',
    data() {
        return {
            loading: false,
            orders: [],
            page: 1,
            limit: 10,
            total: 0,
            isAdmin: false,
            searchForm: {
                order_no: '',
                status: ''
            }
        }
    },
    mounted() {
        this.getOrders()
    },
    methods: {
        getOrders() {
            this.loading = true
            axios.post('/shopapi.php?act=getPaymentOrders', {
                page: this.page,
                limit: this.limit,
                ...this.searchForm
            }).then(res => {
                if(res.data.code === 1) {
                    this.orders = res.data.data.orders
                    this.total = res.data.data.total
                    this.isAdmin = res.data.data.isAdmin
                } else {
                    this.$message.error(res.data.msg)
                }
            }).finally(() => {
                this.loading = false
            })
        },
        handleSizeChange(val) {
            this.limit = val
            this.getOrders()
        },
        handleCurrentChange(val) {
            this.page = val
            this.getOrders()
        },
        resetSearch() {
            this.searchForm = {
                order_no: '',
                status: ''
            }
            this.page = 1
            this.getOrders()
        },
        getStatusType(status) {
            const types = {
                'pending': 'warning',
                'processing': 'primary',
                'completed': 'success'
            }
            return types[status] || 'info'
        },
        getStatusText(status) {
            const texts = {
                'pending': '待支付',
                'processing': '处理中',
                'completed': '已完成'
            }
            return texts[status] || status
        },
        formatCourses(courses) {
            try {
                const courseList = JSON.parse(courses)
                return Array.isArray(courseList) ? courseList.join(', ') : courses
            } catch(e) {
                return courses
            }
        },
        parseCourses(coursesStr) {
            try {
                return JSON.parse(coursesStr);
            } catch (e) {
                return [];
            }
        },
        handleCompensate(row) {
            this.$confirm('确认为此订单补单吗？', '提示', {
                confirmButtonText: '确定',
                cancelButtonText: '取消',
                type: 'warning'
            }).then(() => {
                axios.post('/shopapi.php?act=compensateOrder', {
                    order_no: row.order_no
                }).then(res => {
                    if(res.data.code === 1) {
                        this.$message.success(res.data.msg)
                        this.getOrders() // 刷新列表
                    } else {
                        this.$message.error(res.data.msg)
                    }
                })
            }).catch(() => {})
        }
    }
})
</script>

<style>
.box-card {
    margin: 20px;
}
.pagination-container {
    margin-top: 20px;
    text-align: right;
}
</style> 
</style> 