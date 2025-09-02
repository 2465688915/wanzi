<?php
$mod='blank';
$title='公告管理';
require_once('head.php');

if($userrow['uid']!=1){
    alert("你来错地方了","index.php");
}
?>

<div class="app-content-body" id="app" v-cloak>
    <el-container>
        <el-main>
            <el-card class="box-card">
                <div slot="header" class="clearfix">
                    <span>公告管理</span>
                    <el-button type="primary" size="small" @click="handleAdd">添加公告</el-button>
                </div>
                
                <!-- 搜索栏 -->
                <div class="search-bar">
                    <el-form :inline="true" size="small" class="search-form">
                        <el-row :gutter="20">
                            <el-col :xs="24" :sm="24" :md="24" :lg="24">
                                <div class="search-form-container" style="justify-content: flex-start;">
                                    <div class="search-inputs">
                                        <el-form-item class="search-item">
                                            <el-input v-model="searchForm.keyword" placeholder="请输入公告标题" clearable></el-input>
                                        </el-form-item>
                                        <el-form-item class="search-item">
                                            <el-select v-model="searchForm.status" placeholder="状态" clearable>
                                                <el-option label="全部" value=""></el-option>
                                                <el-option label="启用" value="1"></el-option>
                                                <el-option label="禁用" value="0"></el-option>
                                            </el-select>
                                        </el-form-item>
                                    </div>
                                    <div class="search-btn-container" style="margin-bottom: 18px;">
                                        <el-button size="small" type="primary" icon="el-icon-search" @click="search">查询</el-button>
                                        <el-button size="small" type="info" icon="el-icon-refresh" @click="resetSearch">重置</el-button>
                                    </div>
                                </div>
                            </el-col>
                        </el-row>
                    </el-form>
                </div>
                
                <!-- 表格 -->
                <el-table
                    :data="tableData"
                    v-loading="loading"
                    border
                    style="width: 100%">
                    <el-table-column prop="id" label="ID" width="80"></el-table-column>
                    <el-table-column prop="title" label="标题" min-width="200">
                        <template slot-scope="scope">
                            <span v-if="scope.row.zhiding == 1" class="top-tag">[置顶]</span>
                            {{ scope.row.title }}
                        </template>
                    </el-table-column>
                    <el-table-column prop="username" label="发布人" width="120"></el-table-column>
                    <el-table-column prop="time" label="发布时间" width="180"></el-table-column>
                    <el-table-column label="状态" width="100">
                        <template slot-scope="scope">
                            <el-tag :type="scope.row.status == 1 ? 'success' : 'info'">
                                {{ scope.row.status == 1 ? '启用' : '禁用' }}
                            </el-tag>
                        </template>
                    </el-table-column>
                    <el-table-column label="置顶" width="100">
                        <template slot-scope="scope">
                            <el-tag :type="scope.row.zhiding == 1 ? 'danger' : 'info'">
                                {{ scope.row.zhiding == 1 ? '置顶' : '普通' }}
                            </el-tag>
                        </template>
                    </el-table-column>
                    <el-table-column label="操作" width="300" fixed="right">
                        <template slot-scope="scope">
                            <el-button-group>
                                <el-button type="primary" size="mini" @click="handleEdit(scope.row)">编辑</el-button>
                                <el-button :type="scope.row.status == 1 ? 'warning' : 'success'" size="mini" @click="handleStatus(scope.row)">
                                    {{ scope.row.status == 1 ? '禁用' : '启用' }}
                                </el-button>
                                <el-button :type="scope.row.zhiding == 1 ? 'info' : 'warning'" size="mini" @click="handleZhiding(scope.row)">
                                    {{ scope.row.zhiding == 1 ? '取消置顶' : '置顶' }}
                                </el-button>
                                <el-button type="danger" size="mini" @click="handleDelete(scope.row)">删除</el-button>
                            </el-button-group>
                        </template>
                    </el-table-column>
                </el-table>
                
                <!-- 分页 -->
                <div class="pagination-container">
                    <el-pagination
                        @size-change="handleSizeChange"
                        @current-change="handleCurrentChange"
                        :current-page.sync="currentPage"
                        :page-sizes="[10, 20, 50, 100]"
                        :page-size="pageSize"
                        layout="total, sizes, prev, pager, next, jumper"
                        :total="total">
                    </el-pagination>
                </div>
            </el-card>
        </el-main>
    </el-container>
    
    <!-- 添加/编辑公告对话框 -->
    <el-dialog :title="dialogTitle" :visible.sync="dialogVisible" width="70%" @close="resetForm">
        <el-form :model="form" :rules="rules" ref="form" label-width="80px">
            <el-form-item label="标题" prop="title">
                <el-input v-model="form.title" placeholder="请输入公告标题"></el-input>
            </el-form-item>
            <el-form-item label="内容" prop="content">
                <el-input type="textarea" v-model="form.content" :rows="10" placeholder="请输入公告内容"></el-input>
            </el-form-item>
            <el-form-item label="状态">
                <el-switch v-model="form.status" :active-value="1" :inactive-value="0" active-text="启用" inactive-text="禁用"></el-switch>
            </el-form-item>
            <el-form-item label="置顶">
                <el-switch v-model="form.zhiding" :active-value="1" :inactive-value="0" active-text="置顶" inactive-text="普通"></el-switch>
            </el-form-item>
        </el-form>
        <div slot="footer" class="dialog-footer">
            <el-button @click="dialogVisible = false">取消</el-button>
            <el-button type="primary" @click="submitForm" :loading="submitLoading">确定</el-button>
        </div>
    </el-dialog>
</div>

<?php require_once("footer.php");?>

<script>
new Vue({
    el: "#app",
    data() {
        return {
            loading: false,
            submitLoading: false,
            tableData: [],
            currentPage: 1,
            pageSize: 10,
            total: 0,
            searchForm: {
                keyword: '',
                status: ''
            },
            dialogVisible: false,
            dialogTitle: '添加公告',
            form: {
                id: 0,
                title: '',
                content: '',
                status: 1,
                zhiding: 0
            },
            rules: {
                title: [
                    { required: true, message: '请输入公告标题', trigger: 'blur' },
                    { min: 2, max: 50, message: '长度在 2 到 50 个字符', trigger: 'blur' }
                ],
                content: [
                    { required: true, message: '请输入公告内容', trigger: 'blur' }
                ]
            }
        };
    },
    methods: {
        // 获取公告列表
        getGonggaoList() {
            this.loading = true;
            this.$http.post('../apisub.php?act=gonggao_list', {
                page: this.currentPage,
                limit: this.pageSize,
                keyword: this.searchForm.keyword,
                status: this.searchForm.status
            }).then(res => {
                if(res.data.code === 1) {
                    this.tableData = res.data.data;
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
        
        // 搜索
        search() {
            this.currentPage = 1;
            this.getGonggaoList();
        },
        
        // 重置搜索
        resetSearch() {
            this.searchForm = {
                keyword: '',
                status: ''
            };
            this.search();
        },
        
        // 添加公告
        handleAdd() {
            this.dialogTitle = '添加公告';
            this.form = {
                id: 0,
                title: '',
                content: '',
                status: 1,
                zhiding: 0
            };
            this.dialogVisible = true;
        },
        
        // 编辑公告
        handleEdit(row) {
            this.dialogTitle = '编辑公告';
            this.$http.post('../apisub.php?act=gonggao_detail', {
                id: row.id
            }).then(res => {
                if(res.data.code === 1) {
                    this.form = res.data.data;
                    this.dialogVisible = true;
                } else {
                    this.$message.error(res.data.msg);
                }
            });
        },
        
        // 修改状态
        handleStatus(row) {
            const newStatus = row.status == 1 ? 0 : 1;
            const statusText = newStatus == 1 ? '启用' : '禁用';
            
            this.$confirm(`确认${statusText}该公告吗?`, '提示', {
                confirmButtonText: '确定',
                cancelButtonText: '取消',
                type: 'warning'
            }).then(() => {
                this.$http.post('../apisub.php?act=gonggao_status', {
                    id: row.id,
                    status: newStatus
                }).then(res => {
                    if(res.data.code === 1) {
                        this.$message.success(res.data.msg);
                        row.status = newStatus;
                    } else {
                        this.$message.error(res.data.msg);
                    }
                });
            }).catch(() => {});
        },
        
        // 修改置顶状态
        handleZhiding(row) {
            const newZhiding = row.zhiding == 1 ? 0 : 1;
            const zhidingText = newZhiding == 1 ? '置顶' : '取消置顶';
            
            this.$confirm(`确认${zhidingText}该公告吗?`, '提示', {
                confirmButtonText: '确定',
                cancelButtonText: '取消',
                type: 'warning'
            }).then(() => {
                this.$http.post('../apisub.php?act=gonggao_zhiding', {
                    id: row.id,
                    zhiding: newZhiding
                }).then(res => {
                    if(res.data.code === 1) {
                        this.$message.success(res.data.msg);
                        row.zhiding = newZhiding;
                    } else {
                        this.$message.error(res.data.msg);
                    }
                });
            }).catch(() => {});
        },
        
        // 删除公告
        handleDelete(row) {
            this.$confirm('确认删除该公告吗?', '提示', {
                confirmButtonText: '确定',
                cancelButtonText: '取消',
                type: 'warning'
            }).then(() => {
                this.$http.post('../apisub.php?act=gonggao_delete', {
                    id: row.id
                }).then(res => {
                    if(res.data.code === 1) {
                        this.$message.success(res.data.msg);
                        this.getGonggaoList();
                    } else {
                        this.$message.error(res.data.msg);
                    }
                });
            }).catch(() => {});
        },
        
        // 提交表单
        submitForm() {
            this.$refs.form.validate(valid => {
                if(valid) {
                    this.submitLoading = true;
                    this.$http.post('../apisub.php?act=gonggao_save', this.form).then(res => {
                        if(res.data.code === 1) {
                            this.$message.success(res.data.msg);
                            this.dialogVisible = false;
                            this.getGonggaoList();
                        } else {
                            this.$message.error(res.data.msg);
                        }
                    }).finally(() => {
                        this.submitLoading = false;
                    });
                }
            });
        },
        
        // 重置表单
        resetForm() {
            this.$refs.form && this.$refs.form.resetFields();
        },
        
        // 改变每页显示数量
        handleSizeChange(val) {
            this.pageSize = val;
            this.getGonggaoList();
        },
        
        // 改变页码
        handleCurrentChange(val) {
            this.currentPage = val;
            this.getGonggaoList();
        }
    },
    mounted() {
        this.getGonggaoList();
    }
});
</script>

<style>
    .search-form-container {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
    }

    .search-inputs {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
    }

    .search-btn-container {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
    }

    @media (max-width: 768px) {
        .search-form-container {
            flex-direction: column;
            align-items: stretch;
        }
        
        .search-inputs {
            flex-direction: column;
        }

        .search-btn-container {
            flex-direction: column;
        }

        .el-button + .el-button {
            margin-left: 0px !important;
        }
    }
</style>


