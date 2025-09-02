<?php
$mod='blank';
$title='商品说明';
require_once('head.php');
$fl=$DB->count("select addprice from qingka_wangke_user where uid='{$userrow['uid']}'");
?>
<div id="app">
    <div class="app-content-body">
        <div class="wrapper-md control">
            <div class="row">
                <div class="col-sm-12">
                    <el-card>
                        <div slot="header" class="clearfix">
                            <span>商品说明</span>
                        </div>
                        
                        <el-input
                            v-model="searchQuery"
                            placeholder="搜索商品名称..."
                            prefix-icon="el-icon-search"
                            clearable
                            @clear="handleClear"
                            style="margin-bottom: 20px;">
                        </el-input>

                        <el-table
                            :data="filteredTableData"
                            stripe
                            border
                            style="width: 100%">
                            <el-table-column
                                prop="cid"
                                label="对接ID"
                                width="120">
                            </el-table-column>
                            <el-table-column
                                prop="fenlei"
                                label="分类ID"
                                width="120">
                            </el-table-column>
                            <el-table-column
                                prop="name"
                                label="商品名称">
                            </el-table-column>
                            <el-table-column
                                prop="content"
                                label="商品说明">
                            </el-table-column>
                            <el-table-column
                                prop="price"
                                label="你的价格"
                                width="120">
                            </el-table-column>
                        </el-table>
                    </el-card>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
new Vue({
    el: '#app',
    data() {
        return {
            searchQuery: '',
            tableData: [
                <?php 
                $a=$DB->query("select * from qingka_wangke_class where status=1 ");
                while($rs=$DB->fetch($a)){
                    echo "{
                        cid: '".$rs['cid']."',
                        fenlei: '".$rs['fenlei']."',
                        name: '".$rs['name']."',
                        content: '".$rs['content']."',
                        price: '".($rs['price']*$fl)."'
                    },";
                }
                ?>
            ]
        }
    },
    computed: {
        filteredTableData() {
            const search = this.searchQuery.toLowerCase();
            return this.tableData.filter(data => {
                return Object.values(data).some(value => 
                    String(value).toLowerCase().includes(search)
                );
            });
        }
    },
    methods: {
        handleClear() {
            this.searchQuery = '';
        }
    }
});
</script>

<style>
.el-card {
    margin-bottom: 20px;
}
.el-table {
    margin-top: 10px;
}
.clearfix:before,
.clearfix:after {
    display: table;
    content: "";
}
.clearfix:after {
    clear: both;
}
</style>

