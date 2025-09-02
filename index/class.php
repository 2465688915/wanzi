<?php
$title='编辑平台网课';
require_once('head.php');
if($userrow['uid']!=1){exit("<script language='javascript'>window.location.href='login.php';</script>");}
?>

<div class="app-content-body" id="app">
    <el-container>
        <el-main>
            <el-card class="box-card">
            <div slot="header" class="clearfix">
                    <span>平台列表</span>
                    <el-button type="success" size="small" @click="dialogAdd = true">添加网课</el-button>
                </div>
                <!-- 搜索栏 -->
                <div class="search-bar">
                    <el-form :inline="!isMobile" size="small">
                        <el-row :gutter="20">
                            <el-col :xs="24" :sm="24" :md="24" :lg="24">
                                <div class="search-form-container" style="justify-content: flex-start;">
                                    <div class="search-inputs">
                                        <el-form-item class="search-item">
                                            <el-select v-model="searchType" placeholder="查询条件" clearable>
                                                <el-option label="平台名字" value="name"></el-option>
                                                <el-option label="查询接口" value="cx_name"></el-option>
                                                <el-option label="交单接口" value="add_name"></el-option>
                                                <el-option label="分类" value="fenlei"></el-option>
                                            </el-select>
                                        </el-form-item>
                                        <el-form-item class="search-item">
                                            <el-input v-model="keyword" placeholder="请输入查询内容" clearable></el-input>
                                        </el-form-item>
                                        <el-form-item class="search-item">
                                            <el-select v-model="status" placeholder="状态" clearable>
                                                <el-option label="全部" value=""></el-option>
                                                <el-option label="上架中" :value="1"></el-option>
                                                <el-option label="已下架" :value="0"></el-option>
                                            </el-select>
                                        </el-form-item>
                                    </div>
                                    
                                    <!-- 按钮组容器 -->
                                    <div class="search-btn-container" style="margin-bottom: 18px;">
                                        <el-button size="small" type="primary" icon="el-icon-search" @click="search">查询</el-button>
                                        <el-button size="small" type="info" icon="el-icon-refresh" @click="resetSearch">重置</el-button>
                                        <el-button size="small" type="danger" @click="batchDelete" :disabled="!selectedRows.length">批量删除</el-button>
                                        <el-button size="small" type="warning" @click="toggleStatus" :disabled="!selectedRows.length">一键上下架</el-button>
                                        <el-button size="small" type="info" @click="openPriceDialog" :disabled="!selectedRows.length">一键修改价格</el-button>
                                    </div>
                                </div>
                            </el-col>
                        </el-row>
                    </el-form>
                </div>



                <!-- 表格部分 -->
                <el-table 
                    :data="row.data" 
                    stripe 
                    v-loading="loading"
                    border
                    @selection-change="handleSelectionChange"
                    style="width: 100%"
                    class="platform-table">
                    <el-table-column type="selection" width="55" fixed="left"></el-table-column>
                    <el-table-column prop="cid" label="ID" width="80"></el-table-column>
                    <el-table-column prop="sort" label="排序" width="80"></el-table-column>
                    <el-table-column prop="name" label="平台名字" min-width="120" show-overflow-tooltip></el-table-column>
                    <el-table-column prop="price" label="定价" width="80"></el-table-column>
                    <el-table-column prop="cx_name" label="查询接口" min-width="50"></el-table-column>
                    <el-table-column prop="add_name" label="交单接口" min-width="50"></el-table-column>
                    <el-table-column prop="getnoun" label="查询参数" min-width="50"></el-table-column>
                    <el-table-column prop="noun" label="对接参数" min-width="50"></el-table-column>
                    <el-table-column label="下单计算" width="100">
                        <template slot-scope="scope">
                            {{scope.row.yunsuan == '*' ? '乘法' : '加法'}}
                        </template>
                    </el-table-column>
                    <el-table-column label="所在分类" width="100">
                        <template slot-scope="scope">
                            <el-tag size="small" type="success">{{scope.row.fenlei_name}}</el-tag>
                        </template>
                    </el-table-column>
                    <el-table-column label="状态" width="100">
                        <template slot-scope="scope">
                            <el-tag :type="scope.row.status == 1 ? 'success' : 'danger'" size="small">
                                {{scope.row.status == 1 ? '上架中' : '已下架'}}
                            </el-tag>
                        </template>
                    </el-table-column>
                    <el-table-column label="操作" width="180" fixed="right">
                        <template slot-scope="scope">
                            <el-button-group>
                                <el-button type="primary" size="mini" @click="editItem(scope.row)">编辑</el-button>
                                <el-button type="danger" size="mini" @click="del(scope.row.cid)">删除</el-button>
                            </el-button-group>
                        </template>
                    </el-table-column>
                </el-table>

                <!-- 分页 -->
                <div class="pagination-container">
                    <el-pagination
                        @size-change="handleSizeChange"
                        @current-change="handleCurrentChange"
                        :current-page="currentPage"
                        :page-sizes="[10, 20, 30, 50]"
                        :page-size="pageSize"
                        :pager-count="isMobile ? 5 : 7"
                        :small="isMobile"
                        layout="total, sizes, prev, pager, next, jumper"
                        :total="row.total">
                    </el-pagination>
                    <div class="pagination-info">
                        共 {{row.total}} 条记录
                    </div>
                </div>
            </el-card>

            <!-- 编辑弹窗 -->
            <el-dialog 
                title="平台修改" 
                :visible.sync="dialogEdit"
                width="500px"
                :close-on-click-modal="false">
                <el-form :model="storeInfo" label-width="100px" size="small">
                    <el-form-item label="排序" required>
                        <el-input v-model="storeInfo.sort" type="number" placeholder="输入数字,商品排序从小到大"></el-input>
                    </el-form-item>
                    <el-form-item label="平台名字" required>
                        <el-input v-model="storeInfo.name" placeholder="输入平台名字"></el-input>
                    </el-form-item>
                    <el-form-item label="定价" required>
                        <el-input v-model="storeInfo.price" placeholder="输入价格"></el-input>
                    </el-form-item>
                    <el-form-item label="查询参数">
                        <el-input v-model="storeInfo.getnoun" placeholder="输入标识"></el-input>
                    </el-form-item>
                    <el-form-item label="对接参数">
                        <el-input v-model="storeInfo.noun" placeholder="输入标识"></el-input>
                    </el-form-item>
                    <el-form-item label="查询平台">
                        <el-select v-model="storeInfo.queryplat" placeholder="请选择" style="width: 100%">
                            <el-option label="自营" value="0"></el-option>
                            <?php
                            $a=$DB->query("select * from qingka_wangke_huoyuan");
                            while($b=$DB->fetch($a)){
                                echo "<el-option label=\"{$b['name']}\" value=\"{$b['hid']}\"></el-option>";
                            }
                            ?>
                        </el-select>
                    </el-form-item>
                    <el-form-item label="交单平台">
                        <el-select v-model="storeInfo.docking" placeholder="请选择" style="width: 100%">
                            <el-option label="自营" value="0"></el-option>
                            <?php
                            $a=$DB->query("select * from qingka_wangke_huoyuan");
                            while($b=$DB->fetch($a)){
                                echo "<el-option label=\"{$b['name']}\" value=\"{$b['hid']}\"></el-option>";
                            }
                            ?>
                        </el-select>
                    </el-form-item>
                    <el-form-item label="下单算法">
                        <el-select v-model="storeInfo.yunsuan" placeholder="请选择" style="width: 100%">
                            <el-option label="乘法" value="*"></el-option>
                            <el-option label="加法" value="+"></el-option>
                        </el-select>
                    </el-form-item>
                    <el-form-item label="状态">
                        <el-select v-model="storeInfo.status" placeholder="请选择" style="width: 100%">
                            <el-option label="上架" :value="1"></el-option>
                            <el-option label="下架" :value="0"></el-option>
                        </el-select>
                    </el-form-item>
                    <el-form-item label="分类">
                        <el-select v-model="storeInfo.fenlei" placeholder="请选择" style="width: 100%">
                            <el-option label="无" value=""></el-option>
                            <?php
                            $a=$DB->query("select * from qingka_wangke_fenlei ORDER BY `sort` ASC");
                            while($b=$DB->fetch($a)){
                                echo "<el-option label=\"{$b['name']}\" value=\"{$b['id']}\"></el-option>";
                            }
                            ?>
                        </el-select>
                    </el-form-item>
                </el-form>
                <div slot="footer">
                    <el-button @click="dialogEdit = false">取消</el-button>
                    <el-button type="primary" @click="form('update')" :loading="loading">确定</el-button>
                </div>
            </el-dialog>

            <!-- 添加弹窗 -->
            <el-dialog 
                title="平台添加" 
                :visible.sync="dialogAdd"
                width="500px"
                :close-on-click-modal="false">
                <el-form :model="addInfo" label-width="100px" size="small">
                    <el-form-item label="排序">
                        <el-input v-model="addInfo.sort" type="number" placeholder="输入数字,不填默认10,商品排序从小到大"></el-input>
                    </el-form-item>
                    <el-form-item label="平台名字" required>
                        <el-input v-model="addInfo.name" placeholder="输入平台名字"></el-input>
                    </el-form-item>
                    <el-form-item label="定价" required>
                        <el-input v-model="addInfo.price" placeholder="输入价格"></el-input>
                    </el-form-item>
                    <el-form-item label="查询参数">
                        <el-input v-model="addInfo.getnoun" placeholder="输入标识"></el-input>
                    </el-form-item>
                    <el-form-item label="对接参数">
                        <el-input v-model="addInfo.noun" placeholder="输入标识"></el-input>
                    </el-form-item>
                    <el-form-item label="说明">
                        <el-input type="textarea" v-model="addInfo.content" :rows="3"></el-input>
                    </el-form-item>
                    <el-form-item label="查询平台">
                        <el-select v-model="addInfo.queryplat" placeholder="请选择" style="width: 100%">
                            <el-option label="自营" value="0"></el-option>
                            <?php
                            $a=$DB->query("select * from qingka_wangke_huoyuan");
                            while($b=$DB->fetch($a)){
                                echo "<el-option label=\"{$b['name']}\" value=\"{$b['hid']}\"></el-option>";
                            }
                            ?>
                        </el-select>
                    </el-form-item>
                    <el-form-item label="交单平台">
                        <el-select v-model="addInfo.docking" placeholder="请选择" style="width: 100%">
                            <el-option label="自营" value="0"></el-option>
                            <?php
                            $a=$DB->query("select * from qingka_wangke_huoyuan");
                            while($b=$DB->fetch($a)){
                                echo "<el-option label=\"{$b['name']}\" value=\"{$b['hid']}\"></el-option>";
                            }
                            ?>
                        </el-select>
                    </el-form-item>
                    <el-form-item label="下单算法">
                        <el-select v-model="addInfo.yunsuan" placeholder="请选择" style="width: 100%">
                            <el-option label="乘法" value="*"></el-option>
                            <el-option label="加法" value="+"></el-option>
                        </el-select>
                    </el-form-item>
                    <el-form-item label="状态">
                        <el-select v-model="addInfo.status" placeholder="请选择" style="width: 100%">
                            <el-option label="上架" :value="1"></el-option>
                            <el-option label="下架" :value="0"></el-option>
                        </el-select>
                    </el-form-item>
                    <el-form-item label="分类">
                        <el-select v-model="addInfo.fenlei" placeholder="请选择" style="width: 100%">
                            <el-option label="无" value=""></el-option>
                            <?php
                            $a=$DB->query("select * from qingka_wangke_fenlei ORDER BY `sort` ASC");
                            while($b=$DB->fetch($a)){
                                echo "<el-option label=\"{$b['name']}\" value=\"{$b['id']}\"></el-option>";
                            }
                            ?>
                        </el-select>
                    </el-form-item>
                </el-form>
                <div slot="footer">
                    <el-button @click="dialogAdd = false">取消</el-button>
                    <el-button type="primary" @click="form('add')" :loading="loading">确定</el-button>
                </div>
            </el-dialog>

            <!-- 修改价格弹窗 -->
            <el-dialog 
                title="修改价格" 
                :visible.sync="dialogUpdatePrice"
                width="400px"
                :close-on-click-modal="false">
                <el-form :model="priceInfo" label-width="100px" size="small">
                    <el-form-item label="加价倍数" required>
                        <el-input v-model="priceInfo.percentage" type="number" placeholder="请输入加价倍数" :min="1"></el-input>
                    </el-form-item>
                </el-form>
                <div slot="footer">
                    <el-button @click="dialogUpdatePrice = false">取消</el-button>
                    <el-button type="primary" @click="applyPriceIncrease" :loading="loading">确定</el-button>
                </div>
            </el-dialog>
        </el-main>
    </el-container>
</div>
<?php require_once('footer.php');?>
<script>
new Vue({
    el: '#app',
    data() {
        return {
            row: {
                data: [],
                total: 0
            },
            loading: false,
            dialogEdit: false,
            dialogAdd: false,
            currentPage: 1,
            pageSize: 10,
            isMobile: false,
            storeInfo: {},
            addInfo: {
                sort: '',
                name: '',
                price: '',
                getnoun: '',
                noun: '',
                content: '',
                queryplat: '0',
                docking: '0',
                yunsuan: '*',
                status: 1,
                fenlei: ''
            },
            selectedRows: [],
            searchType: '',
            keyword: '',
            status: '',
            dialogUpdatePrice: false,
            priceInfo: {}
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

        search() {
            this.currentPage = 1;
            this.get(1);
        },

        get(page) {
            this.loading = true;
            this.$http.post("/apisub.php?act=classlist", {
                page: page,
                limit: this.pageSize,
                type: this.searchType,
                keyword: this.keyword,
                status: this.status
            }).then(res => {
                if(res.data.code === 1) {
                    if (res.data.data) {
                        res.data.data = res.data.data.map(item => ({
                            ...item,
                            status: parseInt(item.status)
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

        editItem(row) {
            this.storeInfo = {...row};
            this.dialogEdit = true;
        },

        del(id) {
            this.$confirm('确定要删除该平台吗？', '警告', {
                type: 'warning'
            }).then(() => {
                this.loading = true;
                this.$http.post("/apisub.php?act=cl_del", {
                    ids: [id],
                    type: 'single'
                }).then(res => {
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

        form(type) {
            const formData = type === 'add' ? this.addInfo : this.storeInfo;
            const action = type === 'add' ? 'add' : 'update';
            
            if(!formData.name || !formData.price) {
                this.$message.error('请填写必填项');
                return;
            }

            this.loading = true;
            this.$http.post("/apisub.php?act=upclass", {
                data: `action=${action}&${this.serializeForm(formData)}`
            }).then(res => {
                if(res.data.code === 1) {
                    this.$message.success(res.data.msg);
                    this.dialogAdd = false;
                    this.dialogEdit = false;
                    this.get(1);
                    if(type === 'add') {
                        this.resetAddForm();
                    }
                } else {
                    this.$message.error(res.data.msg || '操作失败');
                }
            }).finally(() => {
                this.loading = false;
            });
        },

        serializeForm(obj) {
            return Object.keys(obj)
                .map(k => `${encodeURIComponent(k)}=${encodeURIComponent(obj[k])}`)
                .join('&');
        },

        resetAddForm() {
            this.addInfo = {
                sort: '',
                name: '',
                price: '',
                getnoun: '',
                noun: '',
                content: '',
                queryplat: '0',
                docking: '0',
                yunsuan: '*',
                status: 1,
                fenlei: ''
            };
        },

        checkDevice() {
            this.isMobile = window.innerWidth <= 768;
        },

        handleSelectionChange(val) {
            this.selectedRows = val;
        },
        
        batchDelete() {
            if(!this.selectedRows.length) {
                this.$message.warning('请至少选择一条记录');
                return;
            }
            
            const ids = this.selectedRows.map(row => row.cid);
            
            this.$confirm(`确定要删除选中的 ${ids.length} 条记录吗？`, '警告', {
                type: 'warning'
            }).then(() => {
                this.loading = true;
                this.$http.post("/apisub.php?act=delclass", {
                    ids: ids,
                    type: 'batch'
                }).then(res => {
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

        resetSearch() {
            this.searchType = '';
            this.keyword = '';
            this.status = '';
            this.get(1);
        },

        toggleStatus() {
            const ids = this.selectedRows.map(row => row.cid);
            this.$http.post("/apisub.php?act=toggleStatus", { ids: ids }).then(res => {
                if(res.data.code === 1) {
                    this.$message.success(res.data.msg);
                    this.get(this.currentPage);
                } else {
                    this.$message.error(res.data.msg || '操作失败');
                }
            });
        },
        
        openPriceDialog() {
            this.dialogUpdatePrice = true;
        },

        applyPriceIncrease() {
            const ids = this.selectedRows.map(row => row.cid);
            const percentage = this.priceInfo.percentage;
            if (percentage !== null && percentage !== '') {
                this.loading = true;
                this.$http.post("/apisub.php?act=updatePrice", {
                    ids: ids,
                    percentage: percentage
                }).then(res => {
                    if(res.data.code === 1) {
                        this.$message.success(res.data.msg);
                        this.get(this.currentPage);
                    } else {
                        this.$message.error(res.data.msg || '操作失败');
                    }
                }).finally(() => {
                    this.loading = false;
                    this.dialogUpdatePrice = false;
                });
            }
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
<?php require_once("footer.php");?>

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