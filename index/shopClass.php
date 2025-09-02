<?php
require_once('shopHead.php');
?>

<div class="app-content-body" id="app">
    <el-card class="box-card">
        <div slot="header" class="clearfix">
            <span>商城课程管理</span>
            <el-button style="float: right" type="primary" size="small" @click="showAddDialog">添加课程</el-button>
        </div>
        
        <!-- 搜索栏 -->
        <el-form :inline="true" size="small">
            <el-form-item>
                <el-input v-model="keyword" placeholder="请输入课程名称搜索"></el-input>
            </el-form-item>
            <el-form-item>
                <el-button type="primary" @click="search">搜索</el-button>
                <el-button @click="resetSearch">重置</el-button>
            </el-form-item>
        </el-form>

        <!-- 表格 -->
        <el-table
            :data="tableData"
            v-loading="loading"
            border
            style="width: 100%">
            <el-table-column
                prop="id"
                label="ID"
                width="80">
            </el-table-column>
            <el-table-column
                prop="sort"
                label="排序"
                width="80">
            </el-table-column>
            <el-table-column
                prop="name"
                label="课程名称">
            </el-table-column>
            <el-table-column
                prop="price"
                label="价格"
                width="100">
            </el-table-column>
            <el-table-column
                prop="status"
                label="状态"
                width="100">
                <template slot-scope="scope">
                    <el-tag :type="scope.row.status == 1 ? 'success' : 'info'">
                        {{scope.row.status == 1 ? '上架' : '下架'}}
                    </el-tag>
                </template>
            </el-table-column>
            <el-table-column
                label="操作"
                width="200"
                fixed="right">
                <template slot-scope="scope">
                    <el-button-group>
                        <el-button type="primary" size="mini" @click="editPrice(scope.row)">改价</el-button>
                        <el-button :type="scope.row.status == 1 ? 'warning' : 'success'" size="mini" 
                            @click="toggleStatus(scope.row)">
                            {{scope.row.status == 1 ? '下架' : '上架'}}
                        </el-button>
                        <el-button type="danger" size="mini" @click="deleteItem(scope.row)">删除</el-button>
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
                :page-sizes="[10, 20, 50, 100]"
                :page-size="pageSize"
                layout="total, sizes, prev, pager, next, jumper"
                :total="total">
            </el-pagination>
        </div>

        <!-- 添加课程弹窗 -->
        <el-dialog title="添加课程" :visible.sync="dialogVisible" width="800px">
            <div class="search-bar" style="margin-bottom: 15px;">
                <el-input
                    v-model="addCourseKeyword"
                    placeholder="请输入课程名称搜索"
                    style="width: 200px;"
                    size="small">
                </el-input>
                <el-button type="primary" size="small" @click="searchCourse" style="margin-left: 10px">搜索</el-button>
                <el-button size="small" @click="resetCourseSearch">重置</el-button>
            </div>
            
            <el-table
                :data="courseList"
                v-loading="courseLoading"
                @selection-change="handleSelectionChange"
                border
                style="width: 100%">
                <el-table-column
                    type="selection"
                    width="55">
                </el-table-column>
                <el-table-column
                    prop="cid"
                    label="ID"
                    width="80">
                </el-table-column>
                <el-table-column
                    prop="name"
                    label="课程名称">
                </el-table-column>
                <el-table-column
                    prop="price"
                    label="价格"
                    width="100">
                </el-table-column>
            </el-table>
            
            <div class="pagination-container">
                <el-pagination
                    @size-change="handleCoursePageSizeChange"
                    @current-change="handleCoursePageChange"
                    :current-page="coursePage"
                    :page-sizes="[10, 20, 50]"
                    :page-size="coursePageSize"
                    layout="total, sizes, prev, pager, next"
                    :total="courseTotal">
                </el-pagination>
            </div>
            
            <div slot="footer" class="dialog-footer">
                <el-button @click="dialogVisible = false">取 消</el-button>
                <el-button type="primary" @click="addCourse">确 定</el-button>
            </div>
        </el-dialog>

        <!-- 修改价格弹窗 -->
        <el-dialog title="修改商品" :visible.sync="priceDialogVisible" width="500px">
            <el-form :model="priceForm" label-width="80px">
                <el-form-item label="商品名称">
                    <el-input v-model="priceForm.name" placeholder="请输入商品名称"></el-input>
                </el-form-item>
                <el-form-item label="商品价格">
                    <el-input v-model="priceForm.price" type="number" placeholder="请输入价格"></el-input>
                </el-form-item>
                <el-form-item label="排序">
                    <el-input-number v-model="priceForm.sort" :min="0" placeholder="数字越大越靠前"></el-input-number>
                </el-form-item>
                <el-form-item label="商品描述">
                    <el-input type="textarea" v-model="priceForm.description" placeholder="请输入商品描述"></el-input>
                </el-form-item>
            </el-form>
            <div slot="footer" class="dialog-footer">
                <el-button @click="priceDialogVisible = false">取 消</el-button>
                <el-button type="primary" @click="updatePrice">确 定</el-button>
            </div>
        </el-dialog>
    </el-card>
</div>

<script>
new Vue({
    el: '#app',
    data() {
        return {
            loading: false,
            courseLoading: false,
            searchType: '1',
            keyword: '',
            tableData: [],
            allCourses: [],
            selectedRows: [],
            currentPage: 1,
            pageSize: 10,
            total: 0,
            dialogVisible: false,
            priceDialogVisible: false,
            priceForm: {
                id: '',
                price: '',
                name: '',
                description: '',
                sort: 0
            },
            addCourseKeyword: '',
            courseList: [],
            coursePage: 1,
            coursePageSize: 10,
            courseTotal: 0,
            multipleSelection: []
        }
    },
    mounted() {
        this.fetchData()
    },
    methods: {
        fetchData() {
            this.loading = true
            axios.post('/shopapi.php?act=getMyProducts', {
                page: this.currentPage,
                limit: this.pageSize,
                search: this.searchType,
                keyword: this.keyword
            }).then(res => {
                if(res.data.code === 1) {
                    this.tableData = res.data.data.products
                    this.total = res.data.data.total
                } else {
                    this.$message.error(res.data.msg || '获取数据失败')
                }
            }).finally(() => {
                this.loading = false
            })
        },
        showAddDialog() {
            this.dialogVisible = true
            this.coursePage = 1
            this.coursePageSize = 10
            this.addCourseKeyword = ''
            this.multipleSelection = []
            this.fetchCourseList()
        },
        getCourseList() {
            this.courseLoading = true
            axios.post('/shopapi.php?act=getCourseList').then(res => {
                if(res.data.code === 1) {
                    this.allCourses = res.data.data.courses
                } else {
                    this.$message.error(res.data.msg)
                }
            }).finally(() => {
                this.courseLoading = false
            })
        },
        handleSelectionChange(val) {
            this.multipleSelection = val
        },
        handleSizeChange(val) {
            this.pageSize = val
            this.fetchData()
        },
        handleCurrentChange(val) {
            this.currentPage = val
            this.fetchData()
        },
        search() {
            this.currentPage = 1
            this.fetchData()
        },
        resetSearch() {
            this.keyword = ''
            this.search()
        },
        addToShop() {
            if(!this.selectedRows.length) {
                this.$message.warning('请选择要添加的课程')
                return
            }
            
            const courseIds = this.selectedRows.map(row => row.cid)
            this.loading = true
            
            axios.post('/shopapi.php?act=addShopCourse', {
                course_ids: courseIds
            }).then(res => {
                if(res.data.code === 1) {
                    this.$message.success(res.data.msg)
                    this.dialogVisible = false
                    this.fetchData()
                } else {
                    this.$message.error(res.data.msg)
                }
            }).finally(() => {
                this.loading = false
            })
        },
        editPrice(row) {
            this.priceForm.id = row.id
            this.priceForm.price = row.price
            this.priceForm.name = row.name
            this.priceForm.description = row.description
            this.priceForm.sort = row.sort || 0
            this.priceDialogVisible = true
        },
        updatePrice() {
            if(!this.priceForm.price) {
                this.$message.warning('请输入价格')
                return
            }
            if(!this.priceForm.name) {
                this.$message.warning('请输入名称')
                return
            }
            
            this.loading = true
            axios.post('/shopapi.php?act=shopUpdatePrice', this.priceForm).then(res => {
                if(res.data.code === 1) {
                    this.$message.success(res.data.msg)
                    this.priceDialogVisible = false
                    this.fetchData()
                } else {
                    this.$message.error(res.data.msg)
                }
            }).finally(() => {
                this.loading = false
            })
        },
        toggleStatus(row) {
            this.loading = true
            axios.post('/shopapi.php?act=shopToggleStatus', {
                id: row.id
            }).then(res => {
                if(res.data.code === 1) {
                    this.$message.success(res.data.msg)
                    this.fetchData()
                } else {
                    this.$message.error(res.data.msg)
                }
            }).finally(() => {
                this.loading = false
            })
        },
        deleteItem(row) {
            this.$confirm('确定要删除该课程吗？', '提示', {
                type: 'warning'
            }).then(() => {
                this.loading = true
                axios.post('/shopapi.php?act=deleteProduct', {
                    id: row.id
                }).then(res => {
                    if(res.data.code === 1) {
                        this.$message.success(res.data.msg)
                        this.fetchData()
                    } else {
                        this.$message.error(res.data.msg)
                    }
                }).finally(() => {
                    this.loading = false
                })
            }).catch(() => {})
        },
        searchCourse() {
            this.coursePage = 1
            this.fetchCourseList()
        },
        resetCourseSearch() {
            this.addCourseKeyword = ''
            this.coursePage = 1
            this.fetchCourseList()
        },
        fetchCourseList() {
            this.courseLoading = true
            axios.post('/shopapi.php?act=getCourseList', {
                page: this.coursePage,
                limit: this.coursePageSize,
                keyword: this.addCourseKeyword
            }).then(res => {
                if(res.data.code === 1) {
                    this.courseList = res.data.data.courses
                    this.courseTotal = res.data.data.total
                } else {
                    this.$message.error(res.data.msg || '获取数据失败')
                }
            }).catch(err => {
                this.$message.error('网络错误')
                console.error(err)
            }).finally(() => {
                this.courseLoading = false
            })
        },
        handleCoursePageChange(page) {
            this.coursePage = page
            this.fetchCourseList()
        },
        handleCoursePageSizeChange(size) {
            this.coursePageSize = size
            this.coursePage = 1
            this.fetchCourseList()
        },
        addCourse() {
            if(this.multipleSelection.length === 0) {
                this.$message.warning('请选择要添加的课程')
                return
            }
            
            const courseIds = this.multipleSelection.map(item => item.cid)
            this.loading = true
            axios.post('/shopapi.php?act=addShopCourse', {
                course_ids: courseIds
            }).then(res => {
                if(res.data.code === 1) {
                    this.$message.success(res.data.msg)
                    this.dialogVisible = false
                    this.fetchData()  // 刷新主列表
                } else {
                    this.$message.error(res.data.msg)
                }
            }).finally(() => {
                this.loading = false
            })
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
.el-dialog__body {
    padding: 10px 20px;
}
</style>