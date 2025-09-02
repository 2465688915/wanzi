<?php
$title='工单系统';
require_once('head.php');
?>

<div class="app-content-body" id="gdapp">
    <el-card class="box-card">
        <div slot="header" class="clearfix">
            <span>工单系统</span>
            <el-button style="float: right" type="primary" size="small" @click="showAddDialog">
                提交工单
            </el-button>
        </div>
        
        <!-- 工单列表 -->
        <div v-loading="loading">
            <el-table :data="ticketList" stripe border style="width: 100%">
                <?php if($userrow['uid']==1){?>
                <el-table-column prop="uid" label="用户ID" width="80"></el-table-column>
                <?php } ?>
                <el-table-column prop="gid" label="ID" width="70"></el-table-column>
                <el-table-column prop="region" label="分类" width="100"></el-table-column>
                <el-table-column prop="title" label="标题" min-width="200" show-overflow-tooltip></el-table-column>
                <el-table-column label="最新回复" width="150" show-overflow-tooltip>
                    <template slot-scope="scope">
                        <span v-if="scope.row.last_reply">{{ scope.row.last_reply }}</span>
                        <span v-else class="text-muted">暂无回复</span>
                    </template>
                </el-table-column>
                <el-table-column label="状态" width="90">
                    <template slot-scope="scope">
                        <el-tag :type="getStatusType(scope.row.state)" size="small">
                            {{scope.row.state}}
                        </el-tag>
                    </template>
                </el-table-column>
                <el-table-column prop="addtime" label="提交时间"></el-table-column>
                <el-table-column label="操作" width="150" fixed="right">
                    <template slot-scope="scope">
                        <el-button type="primary" size="mini" @click="showDetail(scope.row)">
                            详情
                        </el-button>
                        <el-button type="danger" size="mini" @click="confirmDelete(scope.row.gid)">
                            删除
                        </el-button>
                    </template>
                </el-table-column>
            </el-table>
            
            <!-- 分页 -->
            <div class="pagination-container" style="margin-top: 20px; text-align: right;">
                <el-pagination
                    @current-change="handleCurrentChange"
                    :current-page="currentPage"
                    :page-size="pageSize"
                    layout="total, prev, pager, next"
                    :total="total">
                </el-pagination>
            </div>
        </div>
    </el-card>
    
    <!-- 创建工单对话框 -->
    <el-dialog title="提交工单" :visible.sync="addDialogVisible" width="50%" @close="resetForm('ticketForm')">
        <el-form :model="ticketForm" :rules="ticketRules" ref="ticketForm" label-width="80px">
            <el-form-item label="工单分类" prop="region">
                <el-select v-model="ticketForm.region" placeholder="请选择分类" style="width: 100%">
                    <el-option label="订单问题" value="订单问题"></el-option>
                    <el-option label="充值问题" value="充值问题"></el-option>
                    <el-option label="代理问题" value="代理问题"></el-option>
                    <el-option label="提出意见" value="提出意见"></el-option>
                    <el-option label="bug反馈" value="bug反馈"></el-option>
                </el-select>
            </el-form-item>
            <el-form-item label="工单标题" prop="title">
                <el-input v-model="ticketForm.title" placeholder="请输入标题"></el-input>
            </el-form-item>
            <el-form-item label="工单内容" prop="content">
                <el-input type="textarea" v-model="ticketForm.content" :rows="6" placeholder="请详细描述您的问题..."></el-input>
            </el-form-item>
        </el-form>
        
        <div slot="footer" class="dialog-footer">
            <el-button @click="addDialogVisible = false">取 消</el-button>
            <el-button type="primary" @click="submitTicket" :loading="submitLoading">提 交</el-button>
        </div>
    </el-dialog>
    
    <!-- 工单详情抽屉 - 全屏显示 -->
    <el-drawer
        :visible.sync="detailDialogVisible"
        direction="rtl"
        size="100%"
        :with-header="false"
        :before-close="() => {replyForm.content = ''; detailDialogVisible = false}">
        <div v-loading="detailLoading" class="modern-ticket-detail">
            <!-- 顶部导航栏 -->
            <div class="ticket-navbar">
                <div class="back-button" @click="detailDialogVisible = false">
                    <i class="el-icon-arrow-left"></i> 返回
                </div>
            </div>
            
            <!-- 滚动内容区域 -->
            <div class="ticket-content-wrapper">
                <!-- 工单原始信息卡片 -->
                <div class="ticket-card">
                    <div class="ticket-info-row">
                        <span class="ticket-meta">{{ currentTicket.region }}</span>
                        <span class="ticket-meta">工单号: {{ currentTicket.gid }}</span>
                        <span class="ticket-meta">{{ currentTicket.addtime }}</span>
                    </div>
                    <div class="ticket-description">
                        {{ currentTicket.content }}
                    </div>
                </div>
                
                <!-- 回复区域 -->
                <div class="reply-section">
                    <div class="reply-count" v-if="replyList.length > 0">
                        {{ replyList.length }}条回复
                        <span v-if="replyList.length > 3 && !showAllReplies" 
                            class="view-all" @click="showAllReplies = true">
                            查看全部
                        </span>
                        <span v-if="showAllReplies" 
                            class="view-latest" @click="showAllReplies = false">
                            只看最新
                        </span>
                    </div>
                    
                    <!-- 无回复时显示 -->
                    <div v-if="replyList.length === 0" class="no-replies">
                        <i class="el-icon-chat-dot-square empty-icon"></i>
                        <div class="empty-text">暂无回复</div>
                    </div>
                    
                    <!-- 历史回复 -->
                    <template v-if="replyList.length > 0">
                        <!-- 历史回复列表 -->
                        <div v-if="showAllReplies || replyList.length <= 3" class="reply-list">
                            <div v-for="(reply, index) in replyList" :key="index" 
                                class="reply-bubble" :class="reply.is_admin == 1 ? 'admin-bubble' : 'user-bubble'">
                                <div class="reply-author">
                                    {{ reply.is_admin == 1 ? '管理员' : '用户' }}
                                    <span class="reply-time">{{ reply.addtime }}</span>
                                </div>
                                <div class="reply-message">{{ reply.content }}</div>
                            </div>
                        </div>
                        
                        <!-- 仅最新3条回复 -->
                        <div v-else class="reply-list">
                            <div v-for="(reply, index) in replyList.slice(Math.max(0, replyList.length - 3))" :key="index" 
                                class="reply-bubble" :class="reply.is_admin == 1 ? 'admin-bubble' : 'user-bubble'">
                                <div class="reply-author">
                                    {{ reply.is_admin == 1 ? '管理员' : '用户' }}
                                    <span class="reply-time">{{ reply.addtime }}</span>
                                </div>
                                <div class="reply-message">{{ reply.content }}</div>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
            
            <!-- 回复输入框 -->
            <div class="reply-composer">
                <el-form :model="replyForm" :rules="replyRules" ref="replyForm">
                    <el-form-item prop="content" class="reply-input-container">
                        <el-input 
                            type="textarea" 
                            v-model="replyForm.content" 
                            :rows="3"
                            resize="none"
                            class="modern-textarea"
                            placeholder="输入回复内容...">
                        </el-input>
                        <el-button 
                            type="primary" 
                            class="reply-submit-btn"
                            @click="submitReply" 
                            :loading="replyLoading">
                            发送
                        </el-button>
                    </el-form-item>
                </el-form>
            </div>
        </div>
    </el-drawer>
</div>

<script>
new Vue({
    el: '#gdapp',
    data() {
        return {
            loading: false,
            submitLoading: false,
            detailLoading: false,
            replyLoading: false,
            ticketList: [],
            total: 0,
            currentPage: 1,
            pageSize: 10,
            addDialogVisible: false,
            detailDialogVisible: false,
            currentTicket: {},
            replyList: [],
            showAllReplies: false,
            
            // 工单表单
            ticketForm: {
                region: '',
                title: '',
                content: ''
            },
            
            // 回复表单
            replyForm: {
                gid: '',
                content: ''
            },
            
            // 表单验证规则
            ticketRules: {
                region: [
                    { required: true, message: '请选择工单分类', trigger: 'change' }
                ],
                title: [
                    { required: true, message: '请输入工单标题', trigger: 'blur' },
                    { min: 2, max: 255, message: '标题长度在 2 到 255 个字符', trigger: 'blur' }
                ],
                content: [
                    { required: true, message: '请输入工单内容', trigger: 'blur' },
                    { min: 3, message: '内容长度至少 3 个字符', trigger: 'blur' }
                ]
            },
            replyRules: {
                content: [
                    { required: true, message: '请输入回复内容', trigger: 'blur' },
                    { min: 3, message: '内容长度至少 3 个字符', trigger: 'blur' }
                ]
            }
        }
    },
    methods: {
        // 获取工单列表
        getTicketList() {
            this.loading = true;
            this.$http.post('/apisub.php?act=gdlist', {
                page: this.currentPage,
                limit: this.pageSize
            }).then(res => {
                if (res.data.code === 1) {
                    this.ticketList = res.data.data;
                    this.total = res.data.total;
                } else {
                    this.$message.error(res.data.msg || '获取数据失败');
                }
            }).catch(() => {
                this.$message.error('网络请求失败');
            }).finally(() => {
                this.loading = false;
            });
        },
        
        // 获取工单详情
        getTicketDetail(gid) {
            this.detailLoading = true;
            this.$http.post('/apisub.php?act=get_ticket', {
                gid: gid
            }).then(res => {
                if (res.data.code === 1) {
                    this.currentTicket = res.data.data.ticket;
                    this.replyList = res.data.data.replies;
                    this.replyForm.gid = gid;
                } else {
                    this.$message.error(res.data.msg || '获取详情失败');
                }
            }).catch(() => {
                this.$message.error('网络请求失败');
            }).finally(() => {
                this.detailLoading = false;
            });
        },
        
        // 显示添加工单对话框
        showAddDialog() {
            this.addDialogVisible = true;
        },
        
        // 显示工单详情
        showDetail(row) {
            this.currentTicket = {};
            this.replyList = [];
            this.replyForm.content = '';
            this.replyForm.gid = row.gid;
            this.detailDialogVisible = true;
            this.getTicketDetail(row.gid);
        },
        
        // 提交工单
        submitTicket() {
            this.$refs.ticketForm.validate(valid => {
                if (valid) {
                    this.submitLoading = true;
                    this.$http.post('/apisub.php?act=addgd', this.ticketForm).then(res => {
                        if (res.data.code === 1) {
                            this.$message.success('工单提交成功');
                            this.addDialogVisible = false;
                            this.resetForm('ticketForm');
                            this.getTicketList();
                        } else {
                            this.$message.error(res.data.msg || '提交失败');
                        }
                    }).catch(() => {
                        this.$message.error('网络请求失败');
                    }).finally(() => {
                        this.submitLoading = false;
                    });
                }
            });
        },
        
        // 提交回复
        submitReply() {
            this.$refs.replyForm.validate(valid => {
                if (valid) {
                    this.replyLoading = true;
                    
                    this.$http.post('/apisub.php?act=reply', {
                        gid: this.replyForm.gid,
                        content: this.replyForm.content
                    }).then(res => {
                        if (res.data.code === 1) {
                            this.$message.success('回复成功');
                            this.replyForm.content = '';
                            this.showAllReplies = false;
                            this.getTicketDetail(this.replyForm.gid);
                            this.getTicketList();
                        } else {
                            this.$message.error(res.data.msg || '回复失败');
                        }
                    }).catch(() => {
                        this.$message.error('网络请求失败');
                    }).finally(() => {
                        this.replyLoading = false;
                    });
                }
            });
        },
        
        // 确认删除
        confirmDelete(gid) {
            this.$confirm('确定要删除此工单吗？删除后无法恢复', '提示', {
                confirmButtonText: '确定',
                cancelButtonText: '取消',
                type: 'warning'
            }).then(() => {
                this.deleteTicket(gid);
            }).catch(() => {});
        },
        
        // 删除工单
        deleteTicket(gid) {
            this.loading = true;
            this.$http.post('/apisub.php?act=delete_ticket', {
                gid: gid
            }).then(res => {
                if (res.data.code === 1) {
                    this.$message.success('删除成功');
                    this.getTicketList();
                } else {
                    this.$message.error(res.data.msg || '删除失败');
                }
            }).catch(() => {
                this.$message.error('网络请求失败');
            }).finally(() => {
                this.loading = false;
            });
        },
        
        // 获取状态标签类型
        getStatusType(state) {
            const statusMap = {
                '待回复': '',
                '已回复': 'success',
                '已关闭': 'info',
                '已驳回': 'danger'
            };
            return statusMap[state] || '';
        },
        
        // 重置表单
        resetForm(formName) {
            if (this.$refs[formName]) {
                this.$refs[formName].resetFields();
            }
        },
        
        // 处理页码变化
        handleCurrentChange(val) {
            this.currentPage = val;
            this.getTicketList();
        }
    },
    mounted() {
        this.getTicketList();
    }
});
</script>

<style>
/* 现代简洁的工单详情样式 */
.modern-ticket-detail {
    display: flex;
    flex-direction: column;
    height: 100%;
    background-color: #f7f8fa;
}

/* 顶部导航栏 */
.ticket-navbar {
    display: flex;
    align-items: center;
    padding: 15px 20px;
    background-color: #fff;
    border-bottom: 1px solid rgba(0,0,0,0.05);
    box-shadow: 0 1px 3px rgba(0,0,0,0.05);
    z-index: 10;
}

.back-button {
    cursor: pointer;
    color: #606266;
    font-size: 14px;
    display: flex;
    align-items: center;
}

.back-button:hover {
    color: #409EFF;
}

.ticket-title {
    flex: 1;
    margin: 0 15px;
    font-size: 16px;
    font-weight: 500;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    max-width: 60%;
}

.status-tag {
    font-weight: 400;
}

/* 内容区域 */
.ticket-content-wrapper {
    flex: 1;
    overflow-y: auto;
    padding: 20px;
    padding-bottom: 90px;
}

/* 工单卡片 */
.ticket-card {
    background-color: #fff;
    border-radius: 8px;
    padding: 16px;
    margin-bottom: 20px;
    box-shadow: 0 1px 3px rgba(0,0,0,0.05);
}

.ticket-info-row {
    margin-bottom: 12px;
    color: #909399;
    font-size: 13px;
}

.ticket-meta {
    margin-right: 16px;
}

.ticket-description {
    color: #303133;
    line-height: 1.6;
    font-size: 14px;
    white-space: pre-wrap;
    word-break: break-word;
}

/* 回复部分 */
.reply-section {
    margin-bottom: 20px;
}

.reply-count {
    font-size: 13px;
    color: #909399;
    margin-bottom: 15px;
    display: flex;
    justify-content: space-between;
}

.view-all, .view-latest {
    color: #409EFF;
    cursor: pointer;
}

.no-replies {
    text-align: center;
    padding: 40px 0;
    color: #909399;
}

.empty-icon {
    font-size: 48px;
    margin-bottom: 10px;
    color: #dcdfe6;
}

.empty-text {
    font-size: 14px;
}

/* 回复气泡 */
.reply-list {
    display: flex;
    flex-direction: column;
}

.reply-bubble {
    max-width: 80%;
    margin-bottom: 16px;
    padding: 12px 16px;
    border-radius: 8px;
    box-shadow: 0 1px 2px rgba(0,0,0,0.05);
}

.user-bubble {
    align-self: flex-end;
    background-color: #e1f3ff;
    color: #1989fa;
}

.admin-bubble {
    align-self: flex-start;
    background-color: #fff;
    color: #303133;
}

.reply-author {
    font-size: 13px;
    margin-bottom: 6px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.reply-time {
    font-size: 12px;
    color: #909399;
}

.reply-message {
    font-size: 14px;
    line-height: 1.6;
    white-space: pre-wrap;
    word-break: break-word;
}

/* 底部回复框 */
.reply-composer {
    position: fixed;
    bottom: 0;
    left: 0;
    right: 0;
    padding: 12px 16px;
    background-color: #fff;
    box-shadow: 0 -1px 3px rgba(0,0,0,0.1);
    z-index: 10;
}

.reply-input-container {
    margin-bottom: 0;
    position: relative;
}

.modern-textarea .el-textarea__inner {
    border-radius: 20px;
    padding-right: 70px;
    resize: none;
    border: 1px solid #dcdfe6;
    background-color: #f6f6f6;
    transition: all 0.3s;
}

.modern-textarea .el-textarea__inner:focus {
    background-color: #fff;
    border-color: #409EFF;
}

.reply-submit-btn {
    position: absolute;
    right: 5px;
    bottom: 5px;
    border-radius: 20px;
    padding: 7px 16px;
}
</style>

<?php require_once('footer.php');?>