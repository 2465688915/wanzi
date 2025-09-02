<?php
include('../confing/common.php');
if($userrow['uid']!=1){exit("<script language='javascript'>window.location.href='login.php';</script>");}

// 将所有API处理逻辑放在前面
if(isset($_GET['act'])) {
    $act = daddslashes($_GET['act']);
    $hid = isset($_GET['hid']) ? intval($_GET['hid']) : 0;
    $pricee = isset($_GET['pricee']) ? floatval($_GET['pricee']) : 0;

    // API处理部分
    switch($act) {
        case 'getHuoyuan':
            $list = $DB->query("SELECT hid, name, url FROM qingka_wangke_huoyuan WHERE status=1 ORDER BY hid DESC");
            $data = array();
            while ($row = $DB->fetch($list)) {
                $data[] = $row;
            }
            exit(json_encode(['code' => 0, 'data' => $data]));
            
        case 'getCategories':
            $a = $DB->get_row("SELECT * FROM qingka_wangke_huoyuan WHERE hid='{$hid}'");
            if (!$a) {
                jsonReturn(-1, "货源信息不存在");
            }
            $data = array("uid" => $a["user"], "key" => $a["pass"],"token" => $a["token"]);
            $er_url = "{$a["url"]}/api.php?act=getclass";
            $result = get_url($er_url, $data);
            $result1 = json_decode($result, true);
            
            if (json_last_error() !== JSON_ERROR_NONE || !isset($result1["data"])) {
                jsonReturn(-1, "API 返回数据格式错误或缺失");
            }
            
            // 提取并去重分类信息，同时统计每个分类的商品数量
            $categories = array();
            $seen = array();
            foreach ($result1["data"] as $item) {
                $fenlei = $item['fenlei'];
                if (!isset($seen[$fenlei])) {
                    $categories[] = array(
                        'fenlei' => $fenlei,
                        'category_name' => isset($item['category_name']) && !empty($item['category_name']) ? $item['category_name'] : $fenlei,
                        'count' => 1
                    );
                    $seen[$fenlei] = count($categories) - 1;
                } else {
                    $categories[$seen[$fenlei]]['count']++;
                }
            }
            
            exit(json_encode(['code' => 0, 'data' => $categories]));
            
        case 'yijiankelong':
            $a = $DB->get_row("SELECT * FROM qingka_wangke_huoyuan WHERE hid='{$hid}'");
            if (!$a) {
                jsonReturn(-1, "货源信息不存在");
            }
            
            // 获取选中的分类
            $selectedCategories = isset($_GET['categories']) ? json_decode($_GET['categories'], true) : [];
            if(empty($selectedCategories)) {
                jsonReturn(-1, "请选择要同步的分类");
            }
            
            $data = array("uid" => $a["user"], "key" => $a["pass"],"token" => $a["token"]);
            $er_url = "{$a["url"]}/api.php?act=getclass";
            $result = get_url($er_url, $data);
            $result1 = json_decode($result, true);
            
            if (json_last_error() !== JSON_ERROR_NONE || !isset($result1["data"])) {
                jsonReturn(-1, "API 返回数据格式错误或缺失");
            }
            
            $categories = $result1["data"];
            $numItemsInserted = 0;
            $numItemsUpdated = 0;
            
            // 获取自定义分类名称
            $customNames = isset($_GET['customNames']) ? json_decode($_GET['customNames'], true) : [];
            
            foreach ($categories as $value) {
                // 只处理选中的分类

if (in_array($value['fenlei'], $selectedCategories)) {
                    // 直接使用传过来的自定义名称
                    $categoryName = $customNames[$value['fenlei']];
                    
                    $existingCategory = $DB->get_row("SELECT * FROM qingka_wangke_fenlei WHERE fenlei='{$value['fenlei']}' and hid ='{$hid}'");
                    
                    if (!$existingCategory) {
                        $DB->query("INSERT INTO qingka_wangke_fenlei (sort, name, status, time, fenlei, hid) 
                                   VALUES ('0', '{$categoryName}', '1', NOW(), '{$value['fenlei']}', '{$hid}')");
                    } else {
                        // 更新分类名称
                        $DB->query("UPDATE qingka_wangke_fenlei SET name='{$categoryName}' 
                                   WHERE fenlei='{$value['fenlei']}' AND hid='{$hid}'");
                    }
                }
            }
            
            foreach ($categories as $value) {
                // 获取对应的分类ID
                $fenleiInfo = $DB->get_row("SELECT id FROM qingka_wangke_fenlei WHERE fenlei='{$value['fenlei']}' AND hid='{$hid}'");
                if (!$fenleiInfo) {
                    continue;
                }
                $fenleiId = $fenleiInfo['id'];
                if (in_array($value['fenlei'], $selectedCategories)) {
                    $price = $value['price'] * $pricee;
                    $sort = $numItemsInserted + $numItemsUpdated + 1;
                    $existingProduct = $DB->get_row("SELECT * FROM qingka_wangke_class WHERE docking='{$hid}' AND noun='{$value['cid']}'");
                    if ($existingProduct) {
                        // 只有当价格发生变化时才更新
                        if ($existingProduct['price'] != $price) {
                            $DB->query("UPDATE qingka_wangke_class SET price='{$price}', content='{$value['content']}', fenlei='{$fenleiId}' WHERE docking='{$hid}' AND noun='{$value['cid']}'");
                            $numItemsUpdated++;
                        }
                    } else {
                        $DB->query("INSERT INTO qingka_wangke_class (name, getnoun, noun, fenlei, queryplat, docking, price, sort, content, addtime, status) 
                                    VALUES ('{$value['name']}', '{$value['cid']}', '{$value['cid']}', '{$fenleiId}', '$hid', '$hid', '{$price}', '{$sort}', '{$value['content']}', NOW(), '1')");
                        $numItemsInserted++;
                    }
                }
            }
            exit(json_encode(['code' => 0, 'msg' => "本次对接上架了{$numItemsInserted}个新商品，更新了{$numItemsUpdated}个商品的价格"]));
    }
}

// 如果不是API请求，则显示HTML页面
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>商品上架与价格同步</title>
    <!-- 修改引入顺序和版本 -->
    <link rel="stylesheet" href="//unpkg.com/element-ui/lib/theme-chalk/index.css">
    <script src="//unpkg.com/vue@2.6.14/dist/vue.js"></script>
    <script src="//unpkg.com/element-ui/lib/index.js"></script>
    <script src="//unpkg.com/axios/dist/axios.min.js"></script>
</head>
<body>
    <div id="app">
        <el-container>
            <el-main>
                <el-card class="box-card" style="max-width: 800px; margin: 20px auto;">
                    <template slot="header">
                        <div class="card-header">
                            <h2 class="text-center">商品上架与价格同步工具</h2>
                        </div>
                    </template>

                    <!-- 步骤条 -->
                    <el-steps :active="step" finish-status="success" class="mb-4">
                        <el-step title="选择货源"></el-step>
                        <el-step title="选择分类"></el-step>
                        <el-step title="价格提升"></el-step>
                        <el-step title="开始同步"></el-step>
                    </el-steps>

                    <!-- 第一步 -->
                    <div v-if="step === 1">
                        <el-form label-position="top">
                            <el-form-item label="选择货源">
                                <el-select v-model="hid" placeholder="请选择货源" class="w-100">
                                    <el-option
                                        v-for="item in huoyuanList"
                                        :key="item.hid"
                                        :label="`${item.name} (ID:${item.hid})`"
                                        :value="item.hid">
                                    </el-option>
                                </el-select>
                            </el-form-item>
                        </el-form>
                    </div>

                    <!-- 第二步 -->
                    <div v-if="step === 2">
                        <el-form label-position="top">
                            <el-form-item label="选择要同步的分类">
                                <el-table 
                                    v-loading="categoriesLoading"
                                    element-loading-text="加载分类中..."
                                    element-loading-spinner="el-icon-loading"
                                    element-loading-background="rgba(255, 255, 255, 0.8)"
                                    :data="categories" 
                                    :max-height="400"
                                    @selection-change="handleSelectionChange"
                                    style="width: 100%">
                                    <el-table-column 
                                        type="selection" 
                                        width="55"
                                        fixed>
                                    </el-table-column>
                                    <el-table-column 
                                        prop="fenlei" 
                                        label="分类ID"
                                        width="100">
                                    </el-table-column>
                                    <el-table-column 
                                        prop="category_name" 
                                        label="分类名称"
                                        min-width="200">
                                        <template slot-scope="scope">
                                            <template v-if="editingCategory === scope.row.fenlei">
                                                <el-input 
                                                    v-model="categoryNames[scope.row.fenlei]" 
                                                    size="small"
                                                    @keyup.enter="saveCategoryName(scope.row.fenlei)"
                                                    placeholder="请输入分类名称">
                                                </el-input>
                                            </template>
                                            <template v-else>
                                                <span>{{categoryNames[scope.row.fenlei] || scope.row.category_name}}</span>
                                            </template>
                                        </template>
                                    </el-table-column>
                                    <el-table-column 
                                        prop="count" 
                                        label="网课数量"
                                        width="100"
                                        align="center">
                                        <template slot-scope="scope">
                                            <el-tag size="small" type="info">{{scope.row.count || 0}}个</el-tag>
                                        </template>
                                    </el-table-column>
                                    <el-table-column 
                                        width="120"
                                        fixed="right">
                                        <template slot-scope="scope">
                                            <template v-if="editingCategory === scope.row.fenlei">
                                                <el-button type="success" size="small" @click="saveCategoryName(scope.row.fenlei)">保存</el-button>
                                            </template>
                                            <template v-else>
                                                <el-button type="primary" size="small" @click="editCategoryName(scope.row.fenlei)">编辑</el-button>
                                            </template>
                                        </template>
                                    </el-table-column>
                                </el-table>
                            </el-form-item>
                        </el-form>
                    </div>

                    <!-- 第三步 -->
                    <div v-if="step === 3">
                        <el-form label-position="top">
                            <el-form-item label="设置价格提升比例">
                                <el-input-number 
                                    v-model="priceRate" 
                                    :precision="2" 
                                    :step="0.01" 
                                    :min="1"
                                    class="w-100">
                                </el-input-number>
                                <div class="el-form-item__description">
                                    原价的倍数，如1.35表示提价35%
                                </div>
                            </el-form-item>
                        </el-form>
                    </div>

                    <!-- 第四步 -->
                    <div v-if="step === 4">
                        <el-button 
                            type="primary" 
                            :loading="syncing"
                            @click="startSync">
                            {{syncing ? '同步中...' : '开始同步'}}
                        </el-button>
                        <el-alert
                            v-if="syncResult"
                            :title="syncResult"
                            type="success"
                            show-icon
                            class="mt-3">
                        </el-alert>
                    </div>

                    <!-- 导航按钮 -->
                    <div class="mt-4 d-flex justify-content-between">
                        <el-button @click="prevStep" v-if="step > 1">上一步</el-button>
                        <el-button type="primary" @click="nextStep" v-if="step < 4">下一步</el-button>
                    </div>
                </el-card>
            </el-main>
        </el-container>
    </div>

    <style>
    .w-100 {
        width: 100%;
    }
    .mt-3 {
        margin-top: 1rem;
    }
    .mt-4 {
        margin-top: 1.5rem;
    }
    .mb-4 {
        margin-bottom: 1.5rem;
    }
    .d-flex {
        display: flex;
    }
    .justify-content-between {
        justify-content: space-between;
    }
    .text-center {
        text-align: center;
    }
    </style>

    <script>
    // 配置axios作为Vue的原型属性
    Vue.prototype.$http = axios;

    new Vue({
        el: '#app',
        data() {
            return {
                step: 1,
                hid: '',
                huoyuanList: [],
                priceRate: 1.35,
                categories: [],
                selectedCategories: [],
                categoryNames: {},
                editingCategory: null,
                syncing: false,
                syncResult: '',
                loading: false,
                categoriesLoading: false
            }
        },
        mounted() {
            this.fetchHuoyuanList()
        },
        methods: {
            prevStep() {
                if (this.step > 1) this.step--
            },
            nextStep() {
                if (this.step === 1 && !this.hid) {
                    this.$message.warning('请选择货源')
                    return
                }
                if (this.step === 2 && !this.selectedCategories.length) {
                    this.$message.warning('请至少选择一个分类')
                    return
                }
                if (this.step === 3 && !this.priceRate) {
                    this.$message.warning('请输入价格提升比例')
                    return
                }
                if (this.step < 4) {
                    this.step++
                    if (this.step === 2) {
                        this.fetchCategories()
                    }
                }
            },
            async fetchHuoyuanList() {
                this.loading = true
                try {
                    const response = await this.$http.get('yjdj.php?act=getHuoyuan')
                    if (response.data.code === 0) {
                        this.huoyuanList = response.data.data
                    } else {
                        this.$message.error('获取货源列表失败')
                    }
                } catch (error) {
                    console.error('获取货源列表失败:', error)
                    this.$message.error('获取货源列表失败，请检查网络连接')
                } finally {
                    this.loading = false
                }
            },
            async fetchCategories() {
                this.categoriesLoading = true
                try {
                    const response = await this.$http.get(`yjdj.php?act=getCategories&hid=${this.hid}`)
                    if (response.data.code === 0) {
                        this.categories = response.data.data
                        // 初始化分类名称
                        this.categories.forEach(cat => {
                            this.$set(this.categoryNames, cat.fenlei, cat.category_name)
                        })
                    } else {
                        this.$msgbox({
                            title: '错误',
                            message: response.data.msg || '获取分类列表失败',
                            type: 'error'
                        })
                    }
                } catch (error) {
                    console.error('获取分类失败:', error)
                    this.$msgbox({
                        title: '错误',
                        message: '获取分类失败，请检查网络连接',
                        type: 'error'
                    })
                } finally {
                    this.categoriesLoading = false
                }
            },
            editCategoryName(fenlei) {
                // 确保有初始值
                if (!this.categoryNames[fenlei]) {
                    this.$set(this.categoryNames, fenlei, '')
                }
                this.editingCategory = fenlei
            },
            saveCategoryName(fenlei) {
                const newName = this.categoryNames[fenlei]
                if (!newName || newName.trim() === '') {
                    // 如果名称为空，恢复原始名称
                    const category = this.categories.find(c => c.fenlei === fenlei)
                    this.$set(this.categoryNames, fenlei, category.category_name)
                }
                this.editingCategory = null
            },
            handleSelectionChange(val) {
                // 更新选中的分类列表
                this.selectedCategories = val.map(item => item.fenlei)
            },
            async startSync() {
                try {
                    await this.$confirm('确定要开始同步吗？', '提示', {
                        confirmButtonText: '确定',
                        cancelButtonText: '取消',
                        type: 'warning'
                    })
                } catch (err) {
                    return
                }
                
                this.syncing = true
                try {
                    const params = new URLSearchParams({
                        act: 'yijiankelong',
                        hid: this.hid,
                        pricee: this.priceRate,
                        categories: JSON.stringify(this.selectedCategories),
                        customNames: JSON.stringify(this.categoryNames)
                    })
                    
                    const response = await this.$http.get(`yjdj.php?${params.toString()}`)
                    if (response.data.code === 0) {
                        this.syncResult = response.data.msg
                        this.$message.success('同步成功')
                    } else {
                        this.$message.error(response.data.msg || '同步失败')
                    }
                } catch (error) {
                    console.error('同步失败:', error)
                    this.$message.error('同步失败，请检查网络或联系管理员')
                } finally {
                    this.syncing = false
                }
            }
        }
    })
    </script>
</body>
</html>