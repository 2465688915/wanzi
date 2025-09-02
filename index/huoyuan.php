<?php
$title='编辑平台网课';
require_once('head.php');
?>

<div class="app-content-body" id="app">
    <el-container>
        <el-main>
            <el-card class="box-card">
                <div slot="header" class="clearfix">
                    <span>平台列表</span>
                    <el-button type="success" size="small" @click="dialogAdd = true">添加平台</el-button>
                </div>
                
                <!-- 表格部分 -->
                <el-table 
                    :data="row.data" 
                    stripe 
                    v-loading="loading"
                    border
                    style="width: 100%">
                    <el-table-column label="操作" width="200" fixed="right">
                        <template slot-scope="scope">
                            <el-button-group>
                                <el-button type="primary" size="mini" @click="editStore(scope.row)">编辑</el-button>
                                <el-button type="success" size="mini" @click="yjdj(scope.row.hid)">对接</el-button>
                                <el-button type="danger" size="mini" @click="del(scope.row.hid)">删除</el-button>
                            </el-button-group>
                        </template>
                    </el-table-column>
                    <el-table-column prop="hid" label="ID" width="80"></el-table-column>
                    <el-table-column prop="name" label="名称" min-width="120"></el-table-column>
                    <el-table-column prop="pt" label="平台" min-width="120"></el-table-column>
                    <el-table-column prop="user" label="账号" min-width="120"></el-table-column>
                    <el-table-column prop="pass" label="密码" min-width="120"></el-table-column>
                    <el-table-column prop="url" label="网址" min-width="180" show-overflow-tooltip></el-table-column>
                    <el-table-column prop="token" label="密钥/token" min-width="180" show-overflow-tooltip></el-table-column>
                    <el-table-column prop="addtime" label="添加时间" width="160"></el-table-column>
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
                title="编辑平台" 
                :visible.sync="dialogEdit"
                width="600px"
                :close-on-click-modal="false">
                <el-form :model="storeInfo" label-width="100px" size="small">
                    <el-form-item label="名称" required>
                        <el-input v-model="storeInfo.name" placeholder="输入自定义名称"></el-input>
                    </el-form-item>
                    <el-form-item label="平台" required>
                        <el-select v-model="storeInfo.pt" style="width: 100%">
                            <?php
                                $a=wkname();
                                foreach($a as $key => $value){ 
                                    echo "<el-option label=\"{$value}\" value=\"{$key}\"></el-option>";
                                }
                            ?>
                        </el-select>
                    </el-form-item>
                    <el-form-item label="域名">
                        <el-input v-model="storeInfo.url" placeholder="输入域名"></el-input>
                    </el-form-item>
                    <el-form-item label="账号">
                        <el-input v-model="storeInfo.user" placeholder="输入账号,27对接填uid"></el-input>
                    </el-form-item>
                    <el-form-item label="密码">
                        <el-input v-model="storeInfo.pass" placeholder="输入密码,27对接填key"></el-input>
                    </el-form-item>
                    <el-form-item label="密匙/token">
                        <el-input v-model="storeInfo.token" placeholder="输入密匙/token，没有则不输入"></el-input>
                    </el-form-item>
                    <el-form-item label="cookie">
                        <el-input type="textarea" v-model="storeInfo.cookie" rows="4" placeholder="没必要，不用输入"></el-input>
                    </el-form-item>
                </el-form>
                <div slot="footer">
                    <el-button @click="dialogEdit = false">取 消</el-button>
                    <el-button type="primary" @click="submitForm('edit')" :loading="loading">确 定</el-button>
                </div>
            </el-dialog>

            <!-- 添加弹窗 -->
            <el-dialog 
                title="添加平台" 
                :visible.sync="dialogAdd"
                width="600px"
                :close-on-click-modal="false">
                <el-form :model="storeInfo" label-width="100px" size="small">
                    <el-form-item label="名称" required>
                        <el-input v-model="storeInfo.name" placeholder="输入自定义名称"></el-input>
                    </el-form-item>
                    <el-form-item label="平台" required>
                        <el-select v-model="storeInfo.pt" style="width: 100%">
                            <?php
                                $a=wkname();
                                foreach($a as $key => $value){ 
                                    echo "<el-option label=\"{$value}\" value=\"{$key}\"></el-option>";
                                }
                            ?>
                        </el-select>
                    </el-form-item>
                    <el-form-item label="域名">
                        <el-input v-model="storeInfo.url" placeholder="输入域名"></el-input>
                    </el-form-item>
                    <el-form-item label="账号">
                        <el-input v-model="storeInfo.user" placeholder="输入账号,27对接填uid"></el-input>
                    </el-form-item>
                    <el-form-item label="密码">
                        <el-input v-model="storeInfo.pass" placeholder="输入密码,27对接填key"></el-input>
                    </el-form-item>
                    <el-form-item label="密匙/token">
                        <el-input v-model="storeInfo.token" placeholder="输入密匙/token，没有则不输入"></el-input>
                    </el-form-item>
                    <el-form-item label="cookie">
                        <el-input type="textarea" v-model="storeInfo.cookie" rows="4" placeholder="没必要，不用输入"></el-input>
                    </el-form-item>
                </el-form>
                <div slot="footer">
                    <el-button @click="dialogAdd = false">取 消</el-button>
                    <el-button type="primary" @click="submitForm('add')" :loading="loading">确 定</el-button>
                </div>
            </el-dialog>

            <!-- 一键对接弹窗 -->
            <el-dialog 
                title="一键对接设置" 
                :visible.sync="dialogYjdj" 
                width="500px"
                :close-on-click-modal="false">
                <el-form :model="yjdjForm" label-width="100px" size="small">
                    <el-form-item label="分类ID" required>
                        <el-input v-model="yjdjForm.categoryId" placeholder="请输入分类ID"></el-input>
                    </el-form-item>
                    <el-form-item label="分类名称" required>
                        <el-input v-model="yjdjForm.categoryName" placeholder="请输入分类名称"></el-input>
                    </el-form-item>
                    <el-form-item label="价格倍数" required>
                        <el-input-number 
                            v-model="yjdjForm.price" 
                            :precision="2" 
                            :step="0.1" 
                            :min="0.1"
                            :max="10"
                            controls-position="right"
                            placeholder="请输入价格倍数">
                        </el-input-number>
                        <div class="el-form-item-tip">默认为1，可输入小数</div>
                    </el-form-item>
                </el-form>
                <div slot="footer">
                    <el-button @click="dialogYjdj = false" :disabled="loading">取 消</el-button>
                    <el-button type="primary" @click="submitYjdj" :loading="loading">确 定</el-button>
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
            storeInfo: {
                name: '',
                pt: '',
                url: '',
                user: '',
                pass: '',
                token: '',
                cookie: ''
            },
            categoryId: '',
            categoryName: '',
            dialogEdit: false,
            dialogAdd: false,
            loading: false,
            dialogYjdj: false,
            yjdjForm: {
                categoryId: '',
                categoryName: '',
                price: 1,
                hid: ''
            },
            currentPage: 1,
            pageSize: 10,
            isMobile: false
        }
    },
    methods: {
        handleSizeChange(val) {
            this.pageSize = val;
            this.get(this.currentPage);
        },
        
        handleCurrentChange(val) {
            this.currentPage = val;
            this.get(val);
        },

        get(page) {
            this.loading = true;
            this.$http.post("/apisub.php?act=huoyuanlist", {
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

        submitForm(type = 'edit') {
            this.loading = true;
            
            const postData = {
                ...this.storeInfo,
                action: type === 'add' ? 'add' : 'edit'
            };

            this.$http.post("/apisub.php?act=uphuoyuan", postData).then(res => {
                if(res.data.code === 1) {
                    this.$message.success(type === 'add' ? '添加成功' : '更新成功');
                    this.dialogEdit = false;
                    this.dialogAdd = false;
                    this.get(type === 'add' ? 1 : this.row.current_page);
                } else {
                    this.$message.error(res.data.msg || (type === 'add' ? '添加失败' : '更新失败'));
                }
            }).catch(() => {
                this.$message.error('提交失败');
            }).finally(() => {
                this.loading = false;
            });
        },

        del(hid) {
            this.$confirm('确定要删除该平台吗？将会删除该平台下所有分类及网课!', '警告', {
                type: 'warning'
            }).then(() => {
                this.loading = true;
                this.$http.post("/apisub.php?act=del_huoyuan", { hid }).then(res => {
                    if(res.data.code === 1) {
                        this.$message.success('删除成功');
                        this.get(this.row.current_page);
                    } else {
                        this.$message.error(res.data.msg || '删除失败');
                    }
                }).finally(() => {
                    this.loading = false;
                });
            }).catch(() => {});
        },

        yjdj(hid) {
            this.yjdjForm.hid = hid;
            this.yjdjForm.categoryId = '';
            this.yjdjForm.categoryName = '';
            this.yjdjForm.price = 1;
            this.dialogYjdj = true;
        },
        submitYjdj() {
            if (!this.yjdjForm.categoryId || !this.yjdjForm.categoryName) {
                this.$message.error('请填写完整信息');
                return;
            }

            this.loading = true;
            this.$http.get(`/apisub.php?act=yjdj&hid=${this.yjdjForm.hid}&price=${this.yjdjForm.price}&categoryId=${this.yjdjForm.categoryId}&categoryName=${encodeURIComponent(this.yjdjForm.categoryName)}`).then(res => {
                if(res.data.code === 1) {
                    this.$message.success(res.data.msg);
                    this.dialogYjdj = false;
                } else {
                    this.$message.error(res.data.msg || '对接失败');
                }
            }).catch(() => {
                this.$message.error('操作失败');
            }).finally(() => {
                this.loading = false;
            });
        },
        editStore(row) {
            this.storeInfo = {...row};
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