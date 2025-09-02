<?php
$mod='blank';
$title='代理列表';
require_once('head.php');
?>

<div class="app-content-body" id="userlist">
    <el-container>
        <el-main>
            <el-card class="box-card" shadow="hover">
                <div slot="header" class="clearfix">
                  <span>订单提交</span>
                </div>
                <!-- 搜索栏 -->
                <div class="search-bar">
                    <el-form :inline="true" size="small">
                        <el-row :gutter="20">
                            <el-col :xs="24" :sm="18" :md="18" :lg="18">
                                <el-form-item class="search-item">
                                    <el-select v-model="searchType" placeholder="搜索类型">
                                        <el-option label="UID" value="1"></el-option>
                                        <el-option label="用户名" value="2"></el-option>
                                        <el-option label="邀请码" value="3"></el-option>
                                        <el-option label="昵称" value="4"></el-option>
                                        <el-option label="费率" value="5"></el-option>
                                    </el-select>
                                </el-form-item>
                                <el-form-item class="search-item">
                                    <el-input v-model="searchQuery" placeholder="请输入搜索内容" @keyup.enter.native="get(1)">
                                        <el-button slot="append" icon="el-icon-search" @click="get(1)"></el-button>
                                    </el-input>
                                </el-form-item>
                            </el-col>
                            <el-col :xs="24" :sm="6" :md="6" :lg="6" style="text-align: right;">
                                <el-button type="primary" size="small" @click="addUserDialogVisible = true">
                                    <i class="el-icon-plus"></i> 添加代理
                                </el-button>
                               <?php if($conf['khkg']=='1' && $userrow['money'] >= $conf['khyue'] && $userrow['addprice']==0.2 ){ ?>
                                    <el-button type="primary" size="small" @click="crossChargeDialogVisible =true">跨户充值</el-button>
                                <?php } ?>
                            </el-col>
                        </el-row>
                    </el-form>
                </div>

                <!-- 数据表格 -->
                <el-table
                    :data="courseList"
                    v-loading="loading"
                    border
                    stripe
                    style="width: 100%">
                    <el-table-column prop="uid" label="UID" width="80" align="center"></el-table-column>
                    <el-table-column prop="name" label="昵称" min-width="120"></el-table-column>
                    <el-table-column prop="user" label="账号" min-width="120"></el-table-column>
                    <el-table-column label="余额" width="100" align="center">
                        <template slot-scope="scope">
                            <span class="price-text">￥{{scope.row.money}}</span>
                        </template>
                    </el-table-column>
                    <el-table-column label="总充值" width="100" align="center">
                        <template slot-scope="scope">
                            <span class="price-text">￥{{scope.row.zcz}}</span>
                        </template>
                    </el-table-column>
                    <el-table-column prop="addprice" label="费率" width="80" align="center"></el-table-column>
                    <el-table-column label="邀请码" width="100" align="center">
                        <template slot-scope="scope">
                            <span>{{ scope.row.yqm ? scope.row.yqm : '—' }}</span>
                        </template>
                    </el-table-column>
                    <el-table-column label="状态" width="100" align="center">
                        <template slot-scope="scope">
                            <el-tag size="mini" 
                                    :type="scope.row.active == 1 ? 'success' : 'danger'" 
                                    @click="changeStatus(scope.row)"
                                    class="clickable-tag"
                                    style="padding: 0 8px; height: 24px; line-height: 24px;">
                                {{scope.row.active == 1 ? '正常' : '封禁'}}
                            </el-tag>
                        </template>
                    </el-table-column>
                    <el-table-column label="操作" width="100" align="center" fixed="right">
                        <template slot-scope="scope">
                            <el-dropdown>
                                <el-button type="text" size="mini" style="padding: 0; height: 24px; line-height: 24px;">
                                    操作 <i class="el-icon-arrow-down el-icon--right"></i>
                                </el-button>
                                <el-dropdown-menu slot="dropdown">
                                    <el-dropdown-item @click.native="handleCharge(scope.row)">充值</el-dropdown-item>
                                    <el-dropdown-item @click.native="handleRate(scope.row)">改价</el-dropdown-item>
                                    <?php if ($userrow['uid'] == 1): ?>
                                        <el-dropdown-item @click.native="handleDeduct(scope.row)">扣除</el-dropdown-item>
                                    <?php endif; ?>
                                    <el-dropdown-item @click.native="handleReset(scope.row)">重置</el-dropdown-item>
                                    <el-dropdown-item @click.native="openKey(scope.row)">开通Key</el-dropdown-item>
                                    <el-dropdown-item @click.native="setInviteCode(scope.row)">设置邀请码</el-dropdown-item>
                                </el-dropdown-menu>
                            </el-dropdown>
                        </template>
                    </el-table-column>

                </el-table>

                <!-- 分页器 -->
                <div class="pagination-container">
                    <el-pagination
                        @current-change="handleCurrentChange"
                        :current-page.sync="currentPage"
                        :page-size="pageSize"
                        layout="total, prev, pager, next, jumper"
                        :total="totalCourses">
                    </el-pagination>
                </div>
            </el-card>

            <!-- 添加代理弹窗 -->
            <el-dialog title="添加代理" :visible.sync="addUserDialogVisible" width="500px" :close-on-click-modal="false">
                <el-form :model="addUserForm" ref="addUserForm" :rules="addUserRules" label-width="100px">
                    <el-form-item label="代理昵称" prop="name">
                        <el-input v-model="addUserForm.name" placeholder="请输入昵称"></el-input>
                    </el-form-item>
                    <el-form-item label="代理账号" prop="user">
                        <el-input v-model="addUserForm.user" placeholder="必须填代理QQ"></el-input>
                    </el-form-item>
                    <el-form-item label="代理密码" prop="pass">
                        <el-input v-model="addUserForm.pass" type="text" placeholder="请输入密码"></el-input>
                    </el-form-item>
                    <el-form-item label="选择等级" prop="addprice">
                        <el-select v-model="addUserForm.addprice" placeholder="请选择等级" style="width: 100%">
                            <el-option
                                v-for="item in rateList"
                                :key="item.rate"
                                :label="`${item.name} [费率:${item.rate}]`"
                                :value="item.rate">
                            </el-option>
                        </el-select>
                    </el-form-item>
                </el-form>
                <div slot="footer">
                    <el-button @click="addUserDialogVisible = false">取 消</el-button>
                    <el-button type="primary" @click="submitAddUser">确 定</el-button>
                </div>
            </el-dialog>

            <!-- 跨户充值弹窗 -->
            <el-dialog title="跨户充值" :visible.sync="crossChargeDialogVisible" width="400px">
                <el-form :model="crossChargeForm" ref="crossChargeForm" :rules="crossChargeRules" label-width="100px">
                    <el-form-item label="充值UID" prop="uid">
                        <el-input v-model="crossChargeForm.uid" placeholder="请输入充值UID"></el-input>
                    </el-form-item>
                    <el-form-item label="充值金额" prop="money">
                        <el-input v-model="crossChargeForm.money" placeholder="请输入充值金额">
                            <template slot="prepend">￥</template>
                        </el-input>
                    </el-form-item>
                </el-form>
                <div slot="footer">
                    <el-button @click="crossChargeDialogVisible = false">取 消</el-button>
                    <el-button type="primary" @click="submitCrossCharge">确 定</el-button>
                </div>
            </el-dialog>

            <!-- 设置邀请码弹窗 -->
            <el-dialog title="设置邀请码" :visible.sync="inviteCodeDialogVisible" width="400px">
                <el-form :model="inviteCodeForm" :rules="inviteCodeRules" ref="inviteCodeForm" label-width="100px">
                    <el-form-item label="邀请码" prop="yqm">
                        <el-input v-model="inviteCodeForm.yqm" type="number" placeholder="请输入4位以上数字"></el-input>
                    </el-form-item>
                </el-form>
                <div slot="footer" class="dialog-footer">
                    <el-button @click="inviteCodeDialogVisible = false">取 消</el-button>
                    <el-button type="primary" @click="submitInviteCode">确 定</el-button>
                </div>
            </el-dialog>
        </el-main>
    </el-container>
</div>




<script>
new Vue({
    el: '#userlist',
    data() {
        return {
            loading: false,
            searchType: '1',
            searchQuery: '',
            courseList: [], // 数据列表
            currentPage: 1,
            pageSize: 10,
            totalCourses: 0,
            isPhone: window.innerWidth <= 768,
            addUserDialogVisible: false,
            crossChargeDialogVisible: false,
            inviteCodeDialogVisible: false,
            addUserForm: {
                name: '',
                user: '',
                pass: '',
                addprice: ''
            },
            addUserRules: {
                name: [
                    { required: true, message: '请输入代理昵称', trigger: 'blur' },
                    { min: 2, max: 20, message: '长度在 2 到 20 个字符', trigger: 'blur' }
                ],
                user: [
                    { required: true, message: '请输入代理账号', trigger: 'blur' },
                    { pattern: /^\d{5,11}$/, message: '请输入正确的QQ号', trigger: 'blur' }
                ],
                pass: [
                    { required: true, message: '请输入代理密码', trigger: 'blur' },
                    { min: 6, max: 20, message: '长度在 6 到 20 个字符', trigger: 'blur' }
                ],
                addprice: [
                    { required: true, message: '请选择代理等级', trigger: 'change' }
                ]
            },
            crossChargeForm: {
                uid: '',
                money: ''
            },
            crossChargeRules: {
                uid: [
                    { required: true, message: '请输入充值UID', trigger: 'blur' },
                    { pattern: /^\d+$/, message: '请输入正确的UID格式', trigger: 'blur' }
                ],
                money: [
                    { required: true, message: '请输入充值金额', trigger: 'blur' },
                    { pattern: /^[0-9]+(\.[0-9]{1,2})?$/, message: '请输入正确的金额格式', trigger: 'blur' }
                ]
            },
            chargeRules: [
                { content: '正常情况下请联系上家进行充值', type: 'primary', color: '#409EFF' },
                { content: '上家被封禁的情况下可选择在线充值', type: 'warning', color: '#E6A23C' },
                { content: '上家如连续7天未登录平台可选择在线充值', type: 'info', color: '#909399' },
                { content: '站长直属代理可直接使用在线充值', type: 'success', color: '#67C23A' }
            ],
            rateList: [],
            userrow: <?php echo json_encode($userrow); ?>,
            inviteCodeForm: {
                uid: '',
                yqm: ''
            },
            inviteCodeRules: {
                yqm: [
                    { required: true, message: '请输入邀请码', trigger: 'blur' },
                    { min: 4, message: '邀请码长度至少为4位', trigger: 'blur' },
                    { pattern: /^\d+$/, message: '邀请码必须为数字', trigger: 'blur' }
                ]
            }
        }
    },
    methods: {
        get(page) {
            this.loading = true;
            this.$http.post("/apisub.php?act=userlist", {
                type: this.searchType,
                keyword: this.searchQuery,
                page: page
            }).then(response => {
                this.loading = false;
                if (response.data.code === 1) {
                    this.courseList = response.data.data;
                    this.totalCourses = response.data.total;
                } else {
                    this.$message.error(response.data.msg || '获取数据失败');
                }
            }).catch(() => {
                this.loading = false;
                this.$message.error('网络错误，请稍后重试');
            });
        },
        getRateList() {
            this.$http.post("/apisub.php?act=adddjlist").then(response => {
                if (response.data.code === 1) {
                    this.rateList = response.data.data;
                } else {
                    this.$message.warning('获取代理等级列表失败');
                }
            });
        },
        submitAddUser() {
            this.$refs.addUserForm.validate((valid) => {
                if (valid) {
                    this.loading = true;
                    // 修改提交格式以匹配后端期望的格式
                    const postData = {
                        data: `name=${this.addUserForm.name}&user=${this.addUserForm.user}&pass=${this.addUserForm.pass}&addprice=${this.addUserForm.addprice}`,
                        type: ''  // 先发送空type获取预估费用
                    };
                    
                    this.$http.post("/apisub.php?act=adduser", postData).then(response => {
                        if (response.data.code === 1 && !postData.type) {
                            // 显示预估费用确认框
                            this.$confirm(response.data.msg, '提示', {
                                confirmButtonText: '确定',
                                cancelButtonText: '取消',
                                type: 'warning'
                            }).then(() => {
                                // 确认后再次提交，带上type=1
                                postData.type = 1;
                                this.$http.post("/apisub.php?act=adduser", postData).then(res => {
                                    this.loading = false;
                                    if (res.data.code === 1) {
                                        this.$message.success(res.data.msg);
                                        this.addUserDialogVisible = false;
                                        this.get(1);
                                        this.$refs.addUserForm.resetFields();
                                    } else {
                                        this.$message.error(res.data.msg);
                                    }
                                });
                            }).catch(() => {
                                this.loading = false;
                            });
                        } else {
                            this.loading = false;
                            this.$message.error(response.data.msg || '添加失败');
                        }
                    }).catch(() => {
                        this.loading = false;
                        this.$message.error('网络错误，请稍后重试');
                    });
                }
            });
        },
        submitCrossCharge() {
            this.$refs.crossChargeForm.validate((valid) => {
                if (valid) {
                    this.loading = true;
                    this.$http.post("/apisub.php?act=khcz", this.crossChargeForm).then(response => {
                        this.loading = false;
                        if (response.data.code === 1) {
                            this.$message.success(response.data.msg);
                            this.crossChargeDialogVisible = false;
                            this.get(this.currentPage);
                            this.$refs.crossChargeForm.resetFields();
                        } else {
                            this.$message.error(response.data.msg);
                        }
                    }).catch(() => {
                        this.loading = false;
                        this.$message.error('操作失败');
                    });
                }
            });
        },
        handleCharge(row) {
            this.$prompt('请输入充值金额', '代理充值', {
                confirmButtonText: '确定',
                cancelButtonText: '取消',
                inputPattern: /^[0-9]+(\.[0-9]{1,2})?$/,
                inputErrorMessage: '请输入正确的金额格式'
            }).then(({ value }) => {
                this.loading = true;
                this.$http.post("/apisub.php?act=userjk", {
                    uid: row.uid,
                    money: value
                }).then(response => {
                    this.loading = false;
                    if(response.data.code === 1) {
                        this.$message.success(response.data.msg);
                        this.get(this.currentPage);
                    } else {
                        this.$message.error(response.data.msg);
                    }
                });
            });
        },
        handleRate(row) {
            this.$prompt('请输入新费率', '修改费率', {
                confirmButtonText: '确定',
                cancelButtonText: '取消',
                inputPattern: /^[0-9]+(\.[0-9]{1,2})?$/,
                inputErrorMessage: '请输入正确的费率格式'
            }).then(({ value }) => {
                // 构造后端需要的数据格式
                const postData = {
                    data: `uid=${row.uid}&addprice=${value}`,
                    type: ''  // 先发送空type获取预估费用
                };
                
                this.loading = true;
                this.$http.post("/apisub.php?act=usergj", postData).then(response => {
                    if (response.data.code === 1 && !postData.type) {
                        // 显示预估费用确认框
                        this.$confirm(response.data.msg, '提示', {
                            confirmButtonText: '确定',
                            cancelButtonText: '取消',
                            type: 'warning'
                        }).then(() => {
                            // 确认后再次提交，带上type=1
                            postData.type = 1;
                            this.$http.post("/apisub.php?act=usergj", postData).then(res => {
                                this.loading = false;
                                if (res.data.code === 1) {
                                    this.$message.success(res.data.msg);
                                    this.get(this.currentPage);
                                } else {
                                    this.$message.error(res.data.msg);
                                }
                            });
                        }).catch(() => {
                            this.loading = false;
                        });
                    } else {
                        this.loading = false;
                        this.$message.error(response.data.msg);
                    }
                }).catch(() => {
                    this.loading = false;
                    this.$message.error('网络错误，请稍后重试');
                });
            });
        },
        handleDeduct(row) {
            this.$prompt('请输入扣除金额', '代理扣除', {
                confirmButtonText: '确定',
                cancelButtonText: '取消',
                inputPattern: /^[0-9]+(\.[0-9]{1,2})?$/,
                inputErrorMessage: '请输入正确的金额格式'
            }).then(({ value }) => {
                this.loading = true;
                this.$http.post("/apisub.php?act=userkc", {
                    uid: row.uid,
                    money: value
                }).then(response => {
                    this.loading = false;
                    if(response.data.code === 1) {
                        this.$message.success(response.data.msg);
                        this.get(this.currentPage);
                    } else {
                        this.$message.error(response.data.msg);
                    }
                });
            });
        },
        handleReset(row) {
            this.$confirm('确定要重置该代理的密码吗?', '提示', {
                confirmButtonText: '确定',
                cancelButtonText: '取消',
                type: 'warning'
            }).then(() => {
                this.loading = true;
                this.$http.post("/apisub.php?act=user_czmm", {
                    uid: row.uid
                }).then(response => {
                    this.loading = false;
                    if(response.data.code === 1) {
                        this.$message.success(response.data.msg);
                    } else {
                        this.$message.error(response.data.msg);
                    }
                });
            });
        },
        changeStatus(row) {
            this.$confirm(`确定要${row.active == 1 ? '封禁' : '解封'}该代理吗?`, '提示', {
                confirmButtonText: '确定',
                cancelButtonText: '取消',
                type: 'warning'
            }).then(() => {
                this.loading = true;
                this.$http.post("/apisub.php?act=user_ban", {
                    uid: row.uid,
                    active: row.active
                }).then(response => {
                    this.loading = false;
                    if(response.data.code === 1) {
                        this.$message.success(response.data.msg);
                        this.get(this.currentPage);
                    } else {
                        this.$message.error(response.data.msg);
                    }
                });
            });
        },
        openKey(row) {
            // 检查当前用户是否有权限开通key
            const type = 2; // 设置开通类型为2
            const uid = row.uid; // 获取要开通的用户ID
            
            // 拼接请求的 URL
            const url = `/apisub.php?act=ktapi&type=${type}&uid=${uid}`;

            if (Number(this.userrow.uid) === 1) {
                // 管理员给下级开通
                this.$http.get(url).then(response => {
                    if (response.data.code === 1) {
                        this.$message.success(response.data.msg);
                        this.get(this.currentPage); // 刷新列表
                    } else {
                        this.$message.error(response.data.msg);
                    }
                }).catch(() => {
                    this.$message.error('网络错误，请稍后重试');
                });
            } else if (row.uuid === this.userrow.uid) {
                // 上级给下级开通
                this.$http.get(url).then(response => {
                    if (response.data.code === 1) {
                        this.$message.success(response.data.msg);
                        this.get(this.currentPage); // 刷新列表
                    } else {
                        this.$message.error(response.data.msg);
                    }
                }).catch(() => {
                    this.$message.error('网络错误，请稍后重试');
                });
            } else {
                this.$message.error('无权限开通Key');
            }
        },
        setInviteCode(row) {
            this.inviteCodeForm.uid = row.uid;
            this.inviteCodeForm.yqm = '';
            this.inviteCodeDialogVisible = true;
        },
        submitInviteCode() {
            this.$refs.inviteCodeForm.validate((valid) => {
                if (valid) {
                    this.$http.post('/apisub.php?act=szyqm', this.inviteCodeForm).then(response => {
                        if (response.data.code === 1) {
                            this.$message.success(response.data.msg);
                            this.inviteCodeDialogVisible = false;
                            this.get(this.currentPage); // 刷新列表
                        } else {
                            this.$message.error(response.data.msg);
                        }
                    }).catch(() => {
                        this.$message.error('网络错误，请稍后重试');
                    });
                }
            });
        },
        handleCurrentChange(page) {
            this.currentPage = page;
            this.get(page);
        },
        handleResize() {
            this.isPhone = window.innerWidth <= 768;
        }
    },
    mounted() {
        window.addEventListener('resize', this.handleResize);
        this.get(1);
        this.getRateList();
    },
    beforeDestroy() {
        window.removeEventListener('resize', this.handleResize);
    }
});
</script>


<?php require_once("footer.php"); ?>
<style>
/* 搜索栏样式 */
.search-bar {
    margin-bottom: 20px;
    background: #fff;
}

.search-bar .search-item {
    margin-bottom: 0;
}

.search-bar .el-form-item {
    margin-right: 10px;
}

.search-bar .el-select,
.search-bar .el-input {
    width: 100%;
}

/* 分页器样式 */
.pagination-container {
    margin-top: 20px;
    padding: 15px 0;
    text-align: right;
    background: #fff;
    border-top: 1px solid #EBEEF5;
}

/* 移动端适配 */
@media (max-width: 768px) {
    .search-bar .el-form-item {
        margin-right: 5px;
        width: calc(50% - 5px);
        display: inline-block;
    }
    
    .search-bar .el-form-item:last-child {
        margin-right: 0;
    }
    
    .search-bar .el-select,
    .search-bar .el-input {
        width: 100%;
    }
}

/* 价格文本样式 */
.price-text {
    color: #67C23A;
    font-weight: 500;
}

/* 表格对齐和间距 */
.el-table th {
    background-color: #f5f7fa;
    color: #606266;
    font-weight: 500;
}

.el-table td, .el-table th {
    padding: 8px 0;
}

/* 代码块样式 */
.code-blocks {
    margin: 20px 0;
}

.code-block {
    background-color: #1e1e1e;
    color: #d4d4d4;
    padding: 15px;
    border-radius: 4px;
    font-family: Consolas, Monaco, 'Andale Mono', 'Ubuntu Mono', monospace;
    font-size: 14px;
    line-height: 1.5;
    overflow-x: auto;
    margin: 0;
    white-space: pre-wrap;
}

/* 折叠面板样式优化 */
.el-collapse {
    border: none;
}

.el-collapse-item__header {
    font-size: 15px;
    background-color: #f5f7fa;
    padding: 0 15px;
    border-radius: 4px;
}

.el-collapse-item__content {
    padding: 15px;
    background-color: #f8f9fa;
    border-radius: 0 0 4px 4px;
}

/* 代码注释颜色 */
.code-block .comment {
    color: #6A9955;
}

/* 移动端适配 */
@media (max-width: 768px) {
    .code-block {
        font-size: 12px;
        padding: 10px;
    }
    
    .el-collapse-item__header {
        font-size: 14px;
    }
}
</style>
