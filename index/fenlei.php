<?php
$title='编辑分类';
require_once('head.php');
if($userrow['uid']!=1){exit("<script language='javascript'>window.location.href='login.php';</script>");}
$uid=$_GET['uid'];
?>

<div class="app-content-body" id="app">
    <el-container>
        <el-main>
            <el-card class="box-card">
                <div slot="header" class="clearfix">
                    <span>分类列表</span>
                    <el-button type="success" size="small" @click="dialogAdd = true">添加分类</el-button>
                </div>

                <!-- 表格部分 -->
                <el-table 
                    :data="row.data" 
                    stripe 
                    v-loading="loading"
                    border
                    style="width: 100%">
                    <el-table-column prop="id" label="ID" width="80"></el-table-column>
                    <el-table-column prop="sort" label="排序" width="100"></el-table-column>
                    <el-table-column prop="name" label="分类名称" min-width="120"></el-table-column>
                    <el-table-column label="状态" width="100">
                        <template slot-scope="scope">
                            <el-switch
                                v-model="scope.row.status"
                                :active-value="1"
                                :inactive-value="0"
                                @change="toggleStatus(scope.row)">
                            </el-switch>
                        </template>
                    </el-table-column>
                    <el-table-column prop="time" label="添加时间" width="160"></el-table-column>
                    <el-table-column label="操作" width="150" fixed="right">
                        <template slot-scope="scope">
                            <el-button-group>
                                <el-button type="primary" size="mini" @click="editCategory(scope.row)">编辑</el-button>
                                <el-button type="danger" size="mini" @click="del(scope.row.id)">删除</el-button>
                            </el-button-group>
                        </template>
                    </el-table-column>
                </el-table>

                <!-- 分页部分 -->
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

            <!-- 编辑弹窗 -->
            <el-dialog 
                title="编辑分类" 
                :visible.sync="dialogEdit"
                width="500px"
                :close-on-click-modal="false">
                <el-form :model="upm" label-width="100px" size="small">
                    <el-form-item label="排序" required>
                        <el-input v-model="upm.sort" type="number"></el-input>
                    </el-form-item>
                    <el-form-item label="分类名称" required>
                        <el-input v-model="upm.name"></el-input>
                    </el-form-item>
                    <el-form-item label="状态">
                        <el-switch v-model="upm.status" :active-value="1" :inactive-value="0"></el-switch>
                    </el-form-item>
                </el-form>
                <div slot="footer">
                    <el-button @click="dialogEdit = false">取 消</el-button>
                    <el-button type="primary" @click="up_m" :loading="loading">确 定</el-button>
                </div>
            </el-dialog>

            <!-- 添加弹窗 -->
            <el-dialog 
                title="添加分类" 
                :visible.sync="dialogAdd"
                width="500px"
                :close-on-click-modal="false">
                <el-form :model="addm" label-width="100px" size="small">
                    <el-form-item label="排序" required>
                        <el-input v-model="addm.sort" type="number"></el-input>
                    </el-form-item>
                    <el-form-item label="分类名称" required>
                        <el-input v-model="addm.name"></el-input>
                    </el-form-item>
                </el-form>
                <div slot="footer">
                    <el-button @click="dialogAdd = false">取 消</el-button>
                    <el-button type="primary" @click="add_m" :loading="loading">确 定</el-button>
                </div>
            </el-dialog>
        </el-main>
    </el-container>
</div>

<script>
new Vue({
    el: '#app',
    data() {
        return {
            row: null,
            loading: false,
            dialogEdit: false,
            dialogAdd: false,
            uid: "<?php echo $uid ?>",
            addm: {
                uid: "<?php echo $uid ?>",
                sort: '',
                name: ''
            },
            upm: {},
            currentPage: 1,
            pageSize: 10,
            isMobile: false
        }
    },
    methods: {
        // 处理每页显示数量变化
        handleSizeChange(val) {
            this.pageSize = val;
            this.get(this.currentPage);
        },
        
        // 处理页码变化
        handleCurrentChange(val) {
            this.currentPage = val;
            this.get(val);
        },

        // 获取列表数据
        get(page) {
            this.loading = true;
            this.$http.post("/apisub.php?act=fllist", {
                page: page || 1,
                limit: this.pageSize
            }).then(res => {
                if(res.data.code === 1) {
                    // 在设置数据之前进行类型转换
                    if (res.data.data) {
                        res.data.data = res.data.data.map(item => ({
                            ...item,
                            status: parseInt(item.status) // 确保转换为整数
                        }));
                    }
                    this.row = res.data;
                    this.currentPage = page;
                } else {
                    this.$message.error(res.data.msg || '获取数据失败');
                }
            }).catch(() => {
                this.$message.error('网络请求失败');
            }).finally(() => {
                this.loading = false;
            });
        },

        // 添加分类
        add_m() {
            if(!this.addm.name || !this.addm.sort) {
                this.$message.error('请填写完整信息');
                return;
            }
            
            this.loading = true;
            this.$http.post("/apisub.php?act=fl", {
                data: this.addm,
                active: 1
            }).then(res => {
                if(res.data.code === 1) {
                    this.$message.success(res.data.msg);
                    this.dialogAdd = false;
                    this.get(1);
                } else {
                    this.$message.error(res.data.msg || '添加失败');
                }
            }).finally(() => {
                this.loading = false;
            });
        },

        // 编辑分类
        up_m() {
            if(!this.upm.name || !this.upm.sort) {
                this.$message.error('请填写完整信息');
                return;
            }

            this.loading = true;
            this.$http.post("/apisub.php?act=fl", {
                data: this.upm,
                active: 2
            }).then(res => {
                if(res.data.code === 1) {
                    this.$message.success(res.data.msg);
                    this.dialogEdit = false;
                    this.get(this.currentPage);
                } else {
                    this.$message.error(res.data.msg || '更新失败');
                }
            }).finally(() => {
                this.loading = false;
            });
        },

        // 删除分类
        del(id) {
            this.$confirm('确定要删除该分类吗？', '警告', {
                type: 'warning'
            }).then(() => {
                this.loading = true;
                this.$http.post("/apisub.php?act=fl_del", { id }).then(res => {
                    if(res.data.code === 1) {
                        this.$message.success(res.data.msg);
                        this.get(this.currentPage);
                    } else {
                        this.$message.error(res.data.msg || '删除失败');
                    }
                }).finally(() => {
                    this.loading = false;
                });
            }).catch(() => {});
        },

        // 切换状态
        toggleStatus(row) {
            this.loading = true;
            const updateData = { ...row };
            
            this.$http.post("/apisub.php?act=fl", {
                data: updateData,
                active: 2
            }).then(res => {
                if(res.data.code === 1) {
                    this.$message.success(res.data.msg);
                } else {
                    row.status = row.status === 1 ? 0 : 1;
                    this.$message.error(res.data.msg || '操作失败');
                }
            }).catch(() => {
                row.status = row.status === 1 ? 0 : 1;
                this.$message.error('操作失败');
            }).finally(() => {
                this.loading = false;
            });
        },

        // 打开编辑弹窗
        editCategory(row) {
            this.upm = {...row};
            this.dialogEdit = true;
        },

        checkDevice() {
            this.isMobile = window.innerWidth <= 768;
        }
    },
    mounted() {
        this.checkDevice();
        window.addEventListener('resize', this.checkDevice);
        this.get(1);
    },
    beforeDestroy() {
        window.removeEventListener('resize', this.checkDevice);
    }
});
</script>

<style>
/* 页面特有的样式（如果有） */
</style>

<?php require_once('footer.php');?>