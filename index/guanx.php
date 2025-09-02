<?php
$title='卡密管理';
require_once('head.php');
if($userrow['uid']!=1){exit("<script language='javascript'>window.location.href='login.php';</script>");}
$uid=$_GET['uid'];
?>
<div class="app-content-body" id="app">
    <el-container>
        <el-main>
            <el-card class="box-card">
                <div slot="header" class="clearfix">
                    <span>卡密列表</span>
                    <div style="float: right;">
                        <el-button type="primary" size="small" @click="showAddDialog">添加卡密</el-button>
                        <el-button type="primary" size="small" @click="daochu">导出卡密</el-button>
                    </div>
                </div>

                <!-- 表格 -->
                <el-table :data="row.data" stripe border v-loading="loading">
                    <el-table-column prop="id" label="ID" width="80"></el-table-column>
                    <el-table-column prop="content" label="卡号"></el-table-column>
                    <el-table-column prop="money" label="卡密金额" width="100"></el-table-column>
                    <el-table-column prop="uid" label="使用者ID" width="100"></el-table-column>
                    <el-table-column prop="addtime" label="添加时间" width="160"></el-table-column>
                    <el-table-column prop="usedtime" label="使用时间" width="160"></el-table-column>
                    <el-table-column label="状态" width="100">
                        <template slot-scope="scope">
                            <el-tag :type="scope.row.status == 1 ? 'success' : 'danger'">
                                {{scope.row.status == 1 ? '已使用' : '未使用'}}
                            </el-tag>
                        </template>
                    </el-table-column>
                    <el-table-column label="操作" width="100">
                        <template slot-scope="scope">
                            <el-button type="danger" size="mini" @click="del(scope.row.id)">删除</el-button>
                        </template>
                    </el-table-column>
                </el-table>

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

    <!-- 添加卡密对话框 -->
    <el-dialog title="添加卡密" :visible.sync="dialogVisible" width="30%">
        <el-form :model="addm" label-width="100px">
            <el-form-item label="卡密数量">
                <el-input v-model="addm.num" placeholder="请输入卡密数量"></el-input>
            </el-form-item>
            <el-form-item label="卡密金额">
                <el-input v-model="addm.money" placeholder="请输入卡密金额"></el-input>
            </el-form-item>
        </el-form>
        <span slot="footer">
            <el-button @click="dialogVisible = false">取 消</el-button>
            <el-button type="primary" @click="add">确 定</el-button>
        </span>
    </el-dialog>
</div>

<?php require_once("footer.php");?>
<script>
new Vue({
    el: '#app',
    data() {
        return {
            row: {},
            loading: false,
            currentPage: 1,
            pageSize: 10,
            dialogVisible: false,
            addm: {
                num: '',
                money: ''
            },
            isMobile: false
        }
    },
    methods: {
        showAddDialog() {
            this.dialogVisible = true;
        },
        
        get() {
            this.loading = true;
            this.$http.post('/apisub.php?act=kmlist', {
                page: this.currentPage,
                limit: this.pageSize
            }).then(res => {
                if (res.data.code == 1) {
                    this.row = res.data;
                } else {
                    this.$message.error(res.data.msg);
                }
            }).finally(() => {
                this.loading = false;
            });
        },

        add() {
            if (!this.addm.num || !this.addm.money) {
                this.$message.warning('请填写完整信息');
                return;
            }

            const generateRandomKey = () => {
                const length = 16;
                const characters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
                return Array.from({length}, () => characters.charAt(Math.floor(Math.random() * characters.length))).join('');
            };

            this.loading = true;
            const promises = Array.from({length: this.addm.num}, () => {
                return this.$http.post('/apisub.php?act=addkm', {
                    content: generateRandomKey(),
                    money: this.addm.money
                });
            });

            Promise.all(promises).then(() => {
                this.$message.success('添加成功');
                this.dialogVisible = false;
                this.get();
            }).catch(() => {
                this.$message.error('添加失败');
            }).finally(() => {
                this.loading = false;
            });
        },

        del(id) {
            this.$confirm('确认要删除该卡密吗?', '提示', {
                type: 'warning'
            }).then(() => {
                this.loading = true;
                this.$http.post('/apisub.php?act=deletekm', {id}).then(res => {
                    if (res.data.code == 1) {
                        this.$message.success(res.data.msg);
                        this.get();
                    } else {
                        this.$message.error(res.data.msg);
                    }
                }).finally(() => {
                    this.loading = false;
                });
            });
        },

        // 处理每页显示数量变化
        handleSizeChange(val) {
            this.pageSize = val;
            this.get();
        },
        
        // 处理页码变化
        handleCurrentChange(val) {
            this.currentPage = val;
            this.get();
        },
        checkDevice() {
            this.isMobile = window.innerWidth <= 768;
        },
        daochu() {
            this.loading = true;
            this.$http.post('/apisub.php?act=kmlist').then(res => {
                if (res.data.code == 1) {
                    // 准备CSV数据
                    const csvContent = [
                        ['ID', '卡号', '金额', '使用者ID', '添加时间', '使用时间', '状态']
                    ];
                    
                    res.data.data.forEach(item => {
                        csvContent.push([
                            item.id,
                            item.content,
                            item.money,
                            item.uid || '',
                            item.addtime,
                            item.usedtime || '',
                            item.status == 1 ? '已使用' : '未使用'
                        ]);
                    });

                    // 转换为CSV格式
                    const csvString = csvContent.map(row => row.join(',')).join('\n');
                    
                    // 创建Blob对象
                    const blob = new Blob(['\ufeff' + csvString], { 
                        type: 'text/csv;charset=utf-8;'
                    });
                    
                    // 创建下载链接
                    const link = document.createElement('a');
                    const url = URL.createObjectURL(blob);
                    link.setAttribute('href', url);
                    link.setAttribute('download', `卡密列表_${new Date().toLocaleDateString()}.csv`);
                    document.body.appendChild(link);
                    
                    // 触发下载
                    link.click();
                    document.body.removeChild(link);
                    
                    this.$message.success('导出成功');
                } else {
                    this.$message.error(res.data.msg);
                }
            }).catch(() => {
                this.$message.error('导出失败');
            }).finally(() => {
                this.loading = false;
            });
        }
    },
    created() {
        this.get();
    }
});
</script>