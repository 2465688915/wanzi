<?php
$title='编辑用户密价';
require_once('head.php');
if($userrow['uid']!=1){exit("<script language='javascript'>window.location.href='login.php';</script>");}

$uid=$_GET['uid'];
?>

<div class="app-content-body" id="app">
    <el-container>
        <el-main>
            <el-card class="box-card">
                <div slot="header" class="clearfix">
                    <span>密价列表</span>
                    <el-button type="success" size="small" @click="dialogAdd = true">添加</el-button>
                </div>

                <!-- 添加搜索栏 -->
                <div class="search-bar" style="margin-bottom: 20px;">
                    <el-form :inline="true" :model="searchForm" size="small">
                        <el-form-item>
                            <el-select v-model="searchForm.type" placeholder="搜索类型">
                                <el-option label="用户ID" :value="1"></el-option>
                                <el-option label="课程名称" :value="2"></el-option>
                            </el-select>
                        </el-form-item>
                        <el-form-item>
                            <el-input v-model="searchForm.keyword" placeholder="请输入搜索关键词" clearable></el-input>
                        </el-form-item>
                        <el-form-item>
                            <el-button type="primary" @click="search">搜索</el-button>
                            <el-button @click="resetSearch">重置</el-button>
                        </el-form-item>
                    </el-form>
                </div>

                <!-- 表格部分 -->
                <el-table 
                    :data="row.data" 
                    stripe 
                    v-loading="loading"
                    border
                    style="width: 100%">
                    <el-table-column prop="mid" label="ID" width="80"></el-table-column>
                    <el-table-column prop="uid" label="UID" width="80"></el-table-column>
                    <el-table-column label="课程">
                        <template slot-scope="scope">
                            [{{scope.row.cid}}] {{scope.row.name}}
                        </template>
                    </el-table-column>
                    <el-table-column label="类型">
                        <template slot-scope="scope">
                            <el-tag :type="getTypeTag(scope.row.mode)">
                                {{getTypeText(scope.row.mode)}}
                            </el-tag>
                        </template>
                    </el-table-column>
                    <el-table-column prop="price" label="金额/倍数"></el-table-column>
                    <el-table-column prop="addtime" label="添加时间" width="160"></el-table-column>
                    <el-table-column label="操作" width="150" fixed="right">
                        <template slot-scope="scope">
                            <el-button-group>
                                <el-button type="primary" size="mini" @click="editItem(scope.row)">编辑</el-button>
                                <el-button type="danger" size="mini" @click="del(scope.row.mid)">删除</el-button>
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
                title="编辑密价" 
                :visible.sync="dialogEdit"
                width="500px"
                :close-on-click-modal="false">
                <el-form :model="editForm" label-width="100px" size="small">
                    <el-form-item label="UID">
                        <el-input v-model="editForm.uid" type="number"></el-input>
                    </el-form-item>
                    <el-form-item label="商品">
                        <el-select v-model="editForm.cid" style="width: 100%">
                            <?php
                                $a=$DB->query("select * from qingka_wangke_class where status=1");
                                while($b=$DB->fetch($a)){
                                    echo "<el-option label=\"[{$b['cid']}] {$b['name']}\" value=\"{$b['cid']}\"></el-option>";
                                }
                            ?>
                        </el-select>
                    </el-form-item>
                    <el-form-item label="类型">
                        <el-select v-model="editForm.mode" style="width: 100%">
                            <el-option label="价格的基础上扣除" :value="0"></el-option>
                            <el-option label="倍数的基础上扣除" :value="1"></el-option>
                            <el-option label="直接定价" :value="2"></el-option>
                        </el-select>
                    </el-form-item>
                    <el-form-item label="金额/倍数">
                        <el-input v-model="editForm.price" type="number"></el-input>
                    </el-form-item>
                </el-form>
                <div slot="footer">
                    <el-button @click="dialogEdit = false">取 消</el-button>
                    <el-button type="primary" @click="submitEdit" :loading="loading">确 定</el-button>
                </div>
            </el-dialog>

            <!-- 添加弹窗 -->
            <el-dialog 
                title="添加密价" 
                :visible.sync="dialogAdd"
                width="500px"
                :close-on-click-modal="false">
                <el-form :model="addForm" label-width="100px" size="small">
                    <el-form-item label="UID">
                        <el-input v-model="addForm.uid" type="number" :value="uid"></el-input>
                    </el-form-item>
                    <el-form-item label="商品">
                        <el-select v-model="addForm.cid" style="width: 100%">
                            <?php
                                $a=$DB->query("select * from qingka_wangke_class where status=1");
                                while($b=$DB->fetch($a)){
                                    echo "<el-option label=\"[{$b['cid']}] {$b['name']}\" value=\"{$b['cid']}\"></el-option>";
                                }
                            ?>
                        </el-select>
                    </el-form-item>
                    <el-form-item label="类型">
                        <el-select v-model="addForm.mode" style="width: 100%">
                            <el-option label="价格的基础上扣除" :value="0"></el-option>
                            <el-option label="倍数的基础上扣除" :value="1"></el-option>
                            <el-option label="直接定价" :value="2"></el-option>
                        </el-select>
                    </el-form-item>
                    <el-form-item label="金额/倍数">
                        <el-input v-model="addForm.price" type="number"></el-input>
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
            dialogEdit: false,
            dialogAdd: false,
            uid: "<?php echo $uid ?>",
            isMobile: false,  // 添加移动端判断
            editForm: {
                mid: '',
                uid: '',
                cid: '',
                mode: 0,
                price: ''
            },
            addForm: {
                uid: "<?php echo $uid ?>",
                cid: '',
                mode: 0,
                price: ''
            },
            searchForm: {
                type: 1,
                keyword: ''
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

        // 获取类型标签样式
        getTypeTag(mode) {
            const tags = ['success', 'warning', 'info'];
            return tags[mode] || 'info';
        },

        // 获取类型文字
        getTypeText(mode) {
            const texts = ['价格的基础上扣除', '倍数的基础上扣除', '直接定价'];
            return texts[mode] || '';
        },

        // 搜索方法
        search() {
            this.currentPage = 1;
            this.get(1);
        },

        // 重置搜索
        resetSearch() {
            this.searchForm.type = 1;
            this.searchForm.keyword = '';
            this.currentPage = 1;
            this.get(1);
        },

        // 获取列表数据
        get(page) {
            this.loading = true;
            this.$http.post("/apisub.php?act=mijialist", {
                uid: this.uid,
                page: page || 1,
                limit: this.pageSize,
                type: this.searchForm.type,
                keyword: this.searchForm.keyword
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
            this.editForm = {...row};
            this.dialogEdit = true;
        },

        // 提交编辑
        submitEdit() {
            this.loading = true;
            this.$http.post("/apisub.php?act=mijia", {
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
            this.$http.post("/apisub.php?act=mijia", {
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
        del(mid) {
            this.$confirm('确认要删除该密价吗？', '提示', {
                type: 'warning'
            }).then(() => {
                this.loading = true;
                this.$http.post("/apisub.php?act=mijia_del", {
                    mid: mid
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
.search-bar .el-form-item {
    margin-bottom: 0;
}
</style>

<?php require_once('footer.php');?>