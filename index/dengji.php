<?php
$title='等级管理';
require_once('head.php');
if($userrow['uid']!=1){exit("<script language='javascript'>window.location.href='login.php';</script>");}
?>

<div class="app-content-body" id="app">
    <el-container>
        <el-main>
            <el-card class="box-card">
                <div slot="header" class="clearfix">
                    <span>等级列表</span>
                    <el-button type="success" size="small" @click="dialogAdd = true">添加</el-button>
                </div>

                <!-- 表格部分 -->
                <el-table 
                    :data="row.data" 
                    stripe 
                    v-loading="loading"
                    border
                    style="width: 100%">
                    <el-table-column prop="id" label="ID" width="80"></el-table-column>
                    <el-table-column prop="sort" label="排序" width="80"></el-table-column>
                    <el-table-column prop="name" label="等级名称"></el-table-column>
                    <el-table-column prop="rate" label="等级费率"></el-table-column>
                    <el-table-column prop="money" label="开通价格"></el-table-column>
                    <el-table-column label="添加扣费">
                        <template slot-scope="scope">
                            <el-tag :type="Number(scope.row.addkf) === 1 ? 'success' : 'danger'">
                                {{Number(scope.row.addkf) === 1 ? '打开' : '关闭'}}
                            </el-tag>
                        </template>
                    </el-table-column>
                    <el-table-column label="改价扣费">
                        <template slot-scope="scope">
                            <el-tag :type="Number(scope.row.gjkf) === 1 ? 'success' : 'danger'">
                                {{Number(scope.row.gjkf) === 1 ? '打开' : '关闭'}}
                            </el-tag>
                        </template>
                    </el-table-column>
                    <el-table-column label="状态">
                        <template slot-scope="scope">
                            <el-tag :type="Number(scope.row.status) === 1 ? 'success' : 'danger'">
                                {{Number(scope.row.status) === 1 ? '已启用' : '未启用'}}
                            </el-tag>
                        </template>
                    </el-table-column>
                    <el-table-column prop="time" label="添加时间" width="160"></el-table-column>
                    <el-table-column label="操作" width="150" fixed="right">
                        <template slot-scope="scope">
                            <el-button-group>
                                <el-button type="primary" size="mini" @click="editItem(scope.row)">编辑</el-button>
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
                title="编辑等级" 
                :visible.sync="dialogEdit"
                width="500px"
                :close-on-click-modal="false">
                <el-form :model="editForm" label-width="100px" size="small">
                    <el-form-item label="排序">
                        <el-input v-model="editForm.sort" type="number"></el-input>
                    </el-form-item>
                    <el-form-item label="等级名称">
                        <el-input v-model="editForm.name"></el-input>
                    </el-form-item>
                    <el-form-item label="等级费率">
                        <el-input v-model="editForm.rate" type="number"></el-input>
                    </el-form-item>
                    <el-form-item label="开通价格">
                        <el-input v-model="editForm.money" type="number"></el-input>
                    </el-form-item>
                    <el-form-item label="添加用户扣费">
                        <el-select v-model="editForm.addkf" style="width: 100%">
                            <el-option label="打开" :value="1"></el-option>
                            <el-option label="关闭" :value="0"></el-option>
                        </el-select>
                    </el-form-item>
                    <el-form-item label="修改费率扣费">
                        <el-select v-model="editForm.gjkf" style="width: 100%">
                            <el-option label="打开" :value="1"></el-option>
                            <el-option label="关闭" :value="0"></el-option>
                        </el-select>
                    </el-form-item>
                    <el-form-item label="状态">
                        <el-select v-model="editForm.status" style="width: 100%">
                            <el-option label="启用" :value="1"></el-option>
                            <el-option label="关闭" :value="0"></el-option>
                        </el-select>
                    </el-form-item>
                </el-form>
                <div slot="footer">
                    <el-button @click="dialogEdit = false">取 消</el-button>
                    <el-button type="primary" @click="submitEdit" :loading="loading">确 定</el-button>
                </div>
            </el-dialog>

            <!-- 添加弹窗 -->
            <el-dialog 
                title="添加等级" 
                :visible.sync="dialogAdd"
                width="500px"
                :close-on-click-modal="false">
                <el-form :model="addForm" label-width="100px" size="small">
                    <el-form-item label="排序">
                        <el-input v-model="addForm.sort" type="number"></el-input>
                    </el-form-item>
                    <el-form-item label="等级名称">
                        <el-input v-model="addForm.name"></el-input>
                    </el-form-item>
                    <el-form-item label="等级费率">
                        <el-input v-model="addForm.rate" type="number"></el-input>
                    </el-form-item>
                    <el-form-item label="开通价格">
                        <el-input v-model="addForm.money" type="number"></el-input>
                    </el-form-item>
                    <el-form-item label="添加用户扣费">
                        <el-select v-model="addForm.addkf" style="width: 100%">
                            <el-option label="打开" :value="1"></el-option>
                            <el-option label="关闭" :value="0"></el-option>
                        </el-select>
                    </el-form-item>
                    <el-form-item label="修改费率扣费">
                        <el-select v-model="addForm.gjkf" style="width: 100%">
                            <el-option label="打开" :value="1"></el-option>
                            <el-option label="关闭" :value="0"></el-option>
                        </el-select>
                    </el-form-item>
                </el-form>
                <div slot="footer">
                    <el-button @click="dialogAdd = false">取 消</el-button>
                    <el-button type="primary" @click="submitAdd" :loading="loading">确 定</el-button>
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
            currentPage: 1,
            pageSize: 10,
            isMobile: false,  // 添加移动端判断
            dialogEdit: false,
            dialogAdd: false,
            editForm: {
                id: '',
                sort: '',
                name: '',
                rate: '',
                money: '',
                addkf: 1,
                gjkf: 1,
                status: 1
            },
            addForm: {
                sort: '',
                name: '',
                rate: '',
                money: '',
                addkf: 1,
                gjkf: 1
            }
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
            this.$http.post("/apisub.php?act=djlist", {
                page: page || 1,
                limit: this.pageSize
            }).then(res => {
                if(res.data.code === 1) {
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

        // 编辑项目
        editItem(row) {
            this.editForm = {
                ...row,
                // 确保转换为数值类型
                addkf: Number(row.addkf),
                gjkf: Number(row.gjkf),
                status: Number(row.status)
            };
            this.dialogEdit = true;
        },

        // 提交编辑
        submitEdit() {
            this.loading = true;
            this.$http.post("/apisub.php?act=dj", {
                data: this.editForm,
                active: 2
            }).then(res => {
                if(res.data.code === 1) {
                    this.$message.success('更新成功');
                    this.dialogEdit = false;
                    this.get(this.currentPage);
                } else {
                    this.$message.error(res.data.msg || '更新失败');
                }
            }).catch(() => {
                this.$message.error('提交失败');
            }).finally(() => {
                this.loading = false;
            });
        },

        // 提交添加
        submitAdd() {
            this.loading = true;
            this.$http.post("/apisub.php?act=dj", {
                data: this.addForm,
                active: 1
            }).then(res => {
                if(res.data.code === 1) {
                    this.$message.success('添加成功');
                    this.dialogAdd = false;
                    this.get(1);
                } else {
                    this.$message.error(res.data.msg || '添加失败');
                }
            }).catch(() => {
                this.$message.error('提交失败');
            }).finally(() => {
                this.loading = false;
            });
        },

        // 删除
        del(id) {
            this.$confirm('确认要删除该等级吗？', '提示', {
                type: 'warning'
            }).then(() => {
                this.loading = true;
                this.$http.post("/apisub.php?act=dj_del", {
                    id: id
                }).then(res => {
                    if(res.data.code === 1) {
                        this.$message.success('删除成功');
                        this.get(this.currentPage);
                    } else {
                        this.$message.error(res.data.msg || '删除失败');
                    }
                }).catch(() => {
                    this.$message.error('操作失败');
                }).finally(() => {
                    this.loading = false;
                });
            }).catch(() => {});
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