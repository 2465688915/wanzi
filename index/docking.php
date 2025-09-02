<?php
$mod = 'blank';
$title = '平台对接';
require_once('head.php');
$fl = $DB->count("select addprice from qingka_wangke_user where uid='{$userrow['uid']}'");
require_once('head.php');
?>

<div id="app">
  <el-container>
    <el-main>
      <el-card class="box-card" shadow="hover">
        <div slot="header" class="clearfix">
          <span>对接文档</span>
        </div>
        
        <!-- 上部分：对接账号信息 -->
        <div class="api-info-content">
          <div class="warning-text">
            <i class="el-icon-warning-outline"></i>
            请妥善保管您的 UID 和 key，这是您对接系统的唯一凭证
          </div>
          <div class="info-row">
            <div class="info-item">
              <div class="label">商户ID (UID)：</div>
              <div class="value"><?php echo !empty($userrow['uid']) ? $userrow['uid'] : '未开通'; ?></div>
            </div>
            <div class="info-item">
              <div class="label">商户密钥 (KEY)：</div>
              <div class="value key-wrapper">
                <template v-if="!hasKey">
                  <span class="no-key">未开通</span>
                  <el-button type="primary" size="small" @click="ktapi" :loading="loading">开通KEY</el-button>
                </template>
                <template v-else>
                  <span class="key-text">{{userKey}}</span>
                  <div class="key-actions">
                    <el-button type="warning" size="small" @click="ghapi" :loading="loading">更换</el-button>
                    <el-button type="danger" size="small" @click="gbapi" :loading="loading">关闭</el-button>
                  </div>
                </template>
              </div>
            </div>
          </div>
        </div>

        <!-- 分割线 -->
        <el-divider></el-divider>

        <!-- 下部分：标签页内容 -->
        <el-tabs>
          <el-tab-pane label="课程列表">
            <!-- 添加价格展示卡片 -->
            <div>
              <!-- 搜索栏 -->
              <div class="search-bar">
                <el-form :inline="true" size="small">
                  <el-row :gutter="20">
                    <el-col :xs="24" :sm="18" :md="18" :lg="18">
                      <el-form-item class="search-item">
                        <el-select v-model="searchType" placeholder="搜索类型">
                          <el-option label="分类ID" value="1"></el-option>
                          <el-option label="平台名称" value="2"></el-option>
                        </el-select>
                      </el-form-item>
                      <el-form-item class="search-item">
                        <el-input v-model="searchQuery" placeholder="请输入搜索内容" @keyup.enter.native="getCourseList(1)">
                          <el-button slot="append" icon="el-icon-search" @click="getCourseList(1)"></el-button>
                        </el-input>
                      </el-form-item>
                    </el-col>
                  </el-row>
                </el-form>
              </div>

              <!-- 价格展示表格 -->
              <el-table
                :data="courseList"
                border
                stripe
                style="width: 100%">
                <el-table-column
                  prop="cid"
                  label="cid"
                  width="100"
                  align="center">
                </el-table-column>
                <el-table-column
                  prop="fenlei"
                  label="分类ID"
                  width="120"
                  align="center">
                </el-table-column>
                <el-table-column
                  prop="fenlei_name"
                  label="所属分类"
                  width="120"
                  align="center">
                </el-table-column>
                <el-table-column
                  prop="name"
                  label="平台名称"
                  min-width="180">
                </el-table-column>
                <el-table-column
                  prop="myPrice"
                  label="我的价格"
                  width="120"
                  align="center">
                  <template slot-scope="scope">
                    <span class="price-text">￥{{ (scope.row.price * userRate).toFixed(2) }}</span>
                  </template>
                </el-table-column>
              </el-table>

              <!-- 分页器 -->
              <div class="pagination-container">
                <el-pagination
                  @current-change="handleCurrentChange"
                  :current-page="currentPage"
                  :page-size="pageSize"
                  layout="total, prev, pager, next, jumper"
                  :total="totalCourses">
                </el-pagination>
              </div>
            </div>
          </el-tab-pane>
          <el-tab-pane label="分类列表">
            <div>
              <!-- 分类列表表格 -->
              <el-table
                :data="categoryList"
                border
                stripe
                style="width: 100%"
                v-loading="categoryLoading">
                <el-table-column
                  prop="id"
                  label="分类ID"
                  width="120"
                  align="center">
                </el-table-column>
                <el-table-column
                  prop="name" 
                  label="分类名称"
                  min-width="180">
                </el-table-column>
                <el-table-column
                  prop="sort"
                  label="排序"
                  width="120"
                  align="center">
                </el-table-column>
                <el-table-column
                  prop="status"
                  label="状态"
                  width="120"
                  align="center">
                  <template slot-scope="scope">
                    <el-tag :type="scope.row.status == 1 ? 'success' : 'danger'">
                      {{scope.row.status == 1 ? '启用' : '禁用'}}
                    </el-tag>
                  </template>
                </el-table-column>
              </el-table>

              <!-- 分页 -->
              <div class="pagination-container">
                <el-pagination
                  @current-change="handleCategoryPageChange"
                  :current-page.sync="categoryPage"
                  :page-size="10"
                  layout="total, prev, pager, next"
                  :total="categoryTotal">
                </el-pagination>
              </div>
            </div>
          </el-tab-pane>
          <el-tab-pane label="对接代码">
            <div class="api-docs">
              <el-collapse v-model="activeNames" accordion>
                <!-- 标识 -->
                <el-collapse-item name="1">
                  <template slot="title">
                    <i class="el-icon-info"></i>
                    <span>标识说明</span>
                  </template>
                  <div class="code-section">
                    <div class="code-header">
                      <span class="file-path">/Checkorder/xdjk.php</span>
                      <el-button size="mini" type="text" class="copy-btn" @click="copyCode('wanzi" => "丸子",')">
                        <i class="el-icon-document-copy"></i> 复制代码
                      </button>
                    </div>
                    <pre class="code-block"><code><span class="comment">//本站标识</span>
"wanzi" => "丸子",</code></pre>
                  </div>
                </el-collapse-item>

                <!-- 29查课代码 -->
                <el-collapse-item name="2">
                  <template slot="title">
                    <i class="el-icon-search"></i>
                    <span>查课接口</span>
                  </template>
                  <div class="code-section">
                    <div class="code-header">
                      <span class="file-path">/Checkorder/ckjk.php</span>
                      <el-button size="mini" type="text" class="copy-btn" @click="copyCode('if ($type == "29") {
    $data = array(
        "uid" => $a["user"],
        "key" => $a["pass"],
        "school" => $school,
        "user" => $user,
        "pass" => $pass,
        "platform" => $noun,
        "kcid" => $kcid
    );
    $ace_rl = $a["url"];
    $ace_url = "$ace_rl/api.php?act=get";
    $result = get_url($ace_url, $data);
    $result = json_decode($result, true);
    return $result;
}')">
                      <i class="el-icon-document-copy"></i> 复制代码
                    </button>
                  </div>
                  <pre class="code-block"><code><span class="comment">//本站学习平台查课接口</span>
if ($type == "29") {
    $data = array(
        "uid" => $a["user"],
        "key" => $a["pass"],
        "school" => $school,
        "user" => $user,
        "pass" => $pass,
        "platform" => $noun,
        "kcid" => $kcid
    );
    $ace_rl = $a["url"];
    $ace_url = "$ace_rl/api.php?act=get";
    $result = get_url($ace_url, $data);
    $result = json_decode($result, true);
    return $result;
}</code></pre>
                </div>
              </el-collapse-item>

                <!-- 29进度代码 -->
                <el-collapse-item name="3">
                  <template slot="title">
                    <i class="el-icon-time"></i>
                    <span>进度接口</span>
                  </template>
                  <div class="code-section">
                    <div class="code-header">
                      <span class="file-path">/Checkorder/ckjk.php</span>
                      <el-button size="mini" type="text" class="copy-btn" @click="copyCode('if ($type == "29") {
                        $data = array("username" => $user);
                        $dx_rl = $huoyuan["url"];
                        $dx_url = "$dx_rl/api.php?act=chadan";
                        $result = get_url($dx_url, $data);
                        $result = json_decode($result, true);
                  
                        if ($result["code"] == "1") {
                          foreach ($result["data"] as $res) {
                            if($yid == $res["id"]){
                              $yid = $res["id"];
                              $kcname = $res["kcname"];
                              $status = $res["status"];
                              $process = $res["process"];
                              $remarks = $res["remarks"];
                              $kcks = $res["courseStartTime"];
                              $kcjs = $res["courseEndTime"];
                              $ksks = $res["examStartTime"];
                              $ksjs = $res["examEndTime"];
                              $info[] = array("code" => 1, "msg" => "查询成功", "yid" => $yid, "kcname" => $kcname, "user" => $user, "pass" => $pass, "ksks" => $ksks, "ksjs" => $ksjs, "status_text" => $status, "process" => $process, "remarks" => $remarks);
                            }
                          }
                        } else {
                          $info[] = array("code" => -1, "msg" => $result["msg"]);
                        }
                        return $info;
                      }')">
                      <i class="el-icon-document-copy"></i> 复制代码
                    </el-button>
                  </div>
                  <pre class="code-block"><code><span class="comment">//本站学习平台查课接口</span>
if ($type == "29") {
    $data = array("username" => $user);
    $dx_rl = $huoyuan["url"];
    $dx_url = "$dx_rl/api.php?act=chadan";
    $result = get_url($dx_url, $data);
    $result = json_decode($result, true);
  
    if ($result["code"] == "1") {
      foreach ($result["data"] as $res) {
        if($yid == $res["id"]){
          $yid = $res["id"];
          $kcname = $res["kcname"];
          $status = $res["status"];
          $process = $res["process"];
          $remarks = $res["remarks"];
          $kcks = $res["courseStartTime"];
          $kcjs = $res["courseEndTime"];
          $ksks = $res["examStartTime"];
          $ksjs = $res["examEndTime"];
          $info[] = array("code" => 1, "msg" => "查询成功", "yid" => $yid, "kcname" => $kcname, "user" => $user, "pass" => $pass, "ksks" => $ksks, "ksjs" => $ksjs, "status_text" => $status, "process" => $process, "remarks" => $remarks);
        }
      }
    } else {
      $info[] = array("code" => -1, "msg" => $result["msg"]);
    }
    return $info;
  }</code></pre>
                </div>
              </el-collapse-item>

                <!-- 29下单代码 -->
                <el-collapse-item name="4">
                  <template slot="title">
                    <i class="el-icon-plus"></i>
                    <span>下单接口</span>
                  </template>
                  <div class="code-section">
                    <div class="code-header">
                      <span class="file-path">/Checkorder/xdjk.php</span>
                      <el-button size="mini" type="text" class="copy-btn" @click="copyCode('if ($type == "29") {
                        $data = array("uid" => $a["user"], "key" => $a["pass"], "platform" => $noun, "school" => $school, "user" => $user, "pass" => $pass, "kcname" => $kcname, "kcid" => $kcid);
                        $ace_rl = $a["url"];
                        $ace_url = "$ace_rl/api.php?act=add";
                        $result = get_url($ace_url, $data);
                        $result = json_decode($result, true);
                        if ($result["code"] == "0") {
                          $b = array("code" => 1, "msg" => "下单成功");
                        } else {
                          $b = array("code" => -1, "msg" => $result["msg"]);
                        }
                        return $b;
                      }')">
                      <i class="el-icon-document-copy"></i> 复制代码
                    </el-button>
                  </div>
                  <pre class="code-block"><code><span class="comment">//本站学习平台下单接口放在checkorder/xdjk.php内</span>
if ($type == "29") {
    $data = array("uid" => $a["user"], "key" => $a["pass"], "platform" => $noun, "school" => $school, "user" => $user, "pass" => $pass, "kcname" => $kcname, "kcid" => $kcid);
    $ace_rl = $a["url"];
    $ace_url = "$ace_rl/api.php?act=add";
    $result = get_url($ace_url, $data);
    $result = json_decode($result, true);
    if ($result["code"] == "0") {
      $b = array("code" => 1, "msg" => "下单成功");
    } else {
      $b = array("code" => -1, "msg" => $result["msg"]);
    }
    return $b;
  }</code></pre>
                </div>
              </el-collapse-item>

                <!-- 29补刷代码 -->
                <el-collapse-item name="5">
                  <template slot="title">
                    <i class="el-icon-refresh"></i>
                    <span>补刷接口</span>
                  </template>
                  <div class="code-section">
                    <div class="code-header">
                      <span class="file-path">/Checkorder/bsjk.php</span>
                      <el-button size="mini" type="text" class="copy-btn" @click="copyCode('if ($type == "29") {
                        $data = array("uid" => $a["user"], "key" => $a["pass"], "id" => $yid);
                        $ace_rl = $a["url"];
                        $ace_url = "$ace_rl/api.php?act=budan";
                        $result = get_url($ace_url, $data);
                        $result = json_decode($result, true);
                        return $result;
                      }')">
                      <i class="el-icon-document-copy"></i> 复制代码
                    </el-button>
                  </div>
                  <pre class="code-block"><code><span class="comment">//本站学习平台补刷接口放在checkorder/bsjk.php内</span>
if ($type == "29") {
    $data = array("uid" => $a["user"], "key" => $a["pass"], "id" => $yid);
    $ace_rl = $a["url"];
    $ace_url = "$ace_rl/api.php?act=budan";
    $result = get_url($ace_url, $data);
    $result = json_decode($result, true);
    return $result;
  }</code></pre>
                </div>
              </el-collapse-item>
              </el-collapse>
            </div>
          </el-tab-pane>
        </el-tabs>
      </el-card>
    </el-main>
  </el-container>
</div>

<?php require_once("footer.php"); ?>

<script>
new Vue({
    el: '#app',
    data() {
        return {
            activeNames: [],
            courseList: [], // 课程列表数据
            userRate: <?php echo $userrow['addprice']; ?>, // 用户费率
            searchType: '1', // 搜索类型
            searchQuery: '', // 搜索内容
            currentPage: 1, // 当前页
            pageSize: 10, // 每页显示数量
            totalCourses: 0, // 总课程数
            categoryList: [], // 分类列表数据
            categoryPage: 1, // 当前页码
            categoryTotal: 0, // 总记录数
            categoryLoading: false, // 加载状态
            loading: false, // 加载状态
            userKey: '<?php echo $userrow['key']; ?>', // 用户的key
            hasKey: <?php echo !empty($userrow['key']) ? 'true' : 'false'; ?>, // 是否有key
        }
    },
    mounted() {
        this.getCourseList(1);
        this.getCategoryList(); // 获取分类列表
    },
    methods: {
        // 获取课程列表
        getCourseList(page) {
            this.loading = true;
            this.$http.post('/apisub.php?act=getCourseList', {
                search: this.searchType,
                keyword: this.searchQuery,
                page: page || 1,
                limit: this.pageSize
            })
            .then(response => {
                if(response.data.code === 1) {
                    this.courseList = response.data.data.courses;
                    this.totalCourses = response.data.data.total;
                    this.currentPage = page || 1;
                } else {
                    this.$message.error(response.data.msg || '获取课程列表失败');
                }
            })
            .catch(error => {
                console.error('获取课程列表失败:', error);
                this.$message.error('获取课程列表失败');
            })
            .finally(() => {
                this.loading = false;
            });
        },

        // 获取分类列表
        getCategoryList(page = 1) {
            this.categoryLoading = true;
            this.$http.post('/apisub.php?act=fllist', {
                page: page,
                limit: 10
            })
            .then(response => {
                if(response.data.code === 1) {
                    this.categoryList = response.data.data;
                    this.categoryTotal = response.data.total;
                    this.categoryPage = response.data.current_page;
                } else {
                    this.$message.error(response.data.msg || '获取分类列表失败');
                }
            })
            .catch(error => {
                console.error('获取分类列表失败:', error);
                this.$message.error('获取分类列表失败');
            })
            .finally(() => {
                this.categoryLoading = false;
            });
        },

        // 分页切换
        handleCategoryPageChange(page) {
            this.getCategoryList(page);
        },

        // 处理分页变化
        handleCurrentChange(page) {
            this.getCourseList(page);
        },

        // 开通API
        ktapi() {
            this.$confirm('后台剩余积分满300积分可免费开通，反之需花费10积分开通', '温馨提示', {
                confirmButtonText: '确定',
                cancelButtonText: '取消',
                type: 'warning'
            }).then(() => {
                this.loading = true;
                this.$http.get("/apisub.php?act=ktapi&type=1")
                    .then(res => {
                        if(res.data.code == 1) {
                            this.$message.success(res.data.msg);
                            window.location.reload();
                        } else {
                            this.$message.error(res.data.msg);
                        }
                    })
                    .finally(() => {
                        this.loading = false;
                    });
            });
        },

        // 更换KEY
        ghapi() {
            this.$confirm('确定更换key吗，更换之后原有的key将失效！', '温馨提示', {
                confirmButtonText: '确定',
                cancelButtonText: '取消',
                type: 'warning'
            }).then(() => {
                this.loading = true;
                this.$http.get("/apisub.php?act=ktapi&type=3")
                    .then(res => {
                        if(res.data.code == 1) {
                            this.$message.success(res.data.msg);
                            setTimeout(() => {
                                window.location.reload();
                            }, 1500);
                        } else {
                            this.$message.error(res.data.msg);
                        }
                    })
                    .finally(() => {
                        this.loading = false;
                    });
            });
        },

        // 关闭KEY
        gbapi() {
            this.$confirm('确定关闭key吗，关闭之后无法使用对接功能！', '温馨提示', {
                confirmButtonText: '确定',
                cancelButtonText: '取消',
                type: 'warning'
            }).then(() => {
                this.loading = true;
                this.$http.get("/apisub.php?act=ktapi&type=4")
                    .then(res => {
                        if(res.data.code == 1) {
                            this.$message.success(res.data.msg);
                            setTimeout(() => {
                                window.location.reload();
                            }, 1500);
                        } else {
                            this.$message.error(res.data.msg);
                        }
                    })
                    .finally(() => {
                        this.loading = false;
                    });
            });
        },

        // 复制代码功能
        copyCode(code) {
            navigator.clipboard.writeText(code).then(() => {
                this.$message({
                    message: '代码已复制到剪贴板',
                    type: 'success',
                    duration: 2000
                });
            }).catch(() => {
                this.$message.error('复制失败，请手动复制');
            });
        }
    }
});
</script>
<?php require_once("footer.php"); ?>
<style>
/* 搜索栏样式 */
.search-bar {
    margin-bottom: 20px;
    background: #fff;
}

.search-bar .search-item {
    margin-bottom: 0;
}

.search-bar .el-form-item {
    margin-right: 10px;
}

.search-bar .el-select,
.search-bar .el-input {
    width: 100%;
}

/* 分页器样式 */
.pagination-container {
    margin-top: 20px;
    padding: 15px 0;
    text-align: right;
    background: #fff;
    border-top: 1px solid #EBEEF5;
}

/* 移动端适配 */
@media (max-width: 768px) {
    .search-bar .el-form-item {
        margin-right: 5px;
        width: calc(50% - 5px);
        display: inline-block;
    }
    
    .search-bar .el-form-item:last-child {
        margin-right: 0;
    }
    
    .search-bar .el-select,
    .search-bar .el-input {
        width: 100%;
    }
}

/* 价格文本样式 */
.price-text {
    color: #67C23A;
    font-weight: 500;
}

/* 表格对齐和间距 */
.el-table th {
    background-color: #f5f7fa;
    color: #606266;
    font-weight: 500;
}

.el-table td, .el-table th {
    padding: 8px 0;
}

/* 代码块样式 */
.code-blocks {
    margin: 20px 0;
}

.code-block {
    background-color: #1e1e1e;
    color: #d4d4d4;
    padding: 15px;
    border-radius: 4px;
    font-family: Consolas, Monaco, 'Andale Mono', 'Ubuntu Mono', monospace;
    font-size: 14px;
    line-height: 1.5;
    overflow-x: auto;
    margin: 0;
    white-space: pre-wrap;
}

/* 折叠面板样式优化 */
.el-collapse {
    border: none;
}

.el-collapse-item__header {
    font-size: 15px;
    background-color: #f5f7fa;
    padding: 0 15px;
    border-radius: 4px;
}

.el-collapse-item__content {
    padding: 15px;
    background-color: #f8f9fa;
    border-radius: 0 0 4px 4px;
}

/* 代码注释颜色 */
.code-block .comment {
    color: #6A9955;
}

/* 移动端适配 */
@media (max-width: 768px) {
    .code-block {
        font-size: 12px;
        padding: 10px;
    }
    
    .el-collapse-item__header {
        font-size: 14px;
    }
}

.api-info-card {
    margin-bottom: 20px;
}

.api-info-card .el-card__header {
    background: #f7fafd;
}

.api-info-card .el-card__header i {
    color: #E6A23C;
    margin-right: 5px;
}

.api-info-content {
    padding: 10px 0;
}

.warning-text {
    display: flex;
    align-items: center;
    gap: 8px;
    color: #E6A23C;
    font-size: 14px;
    margin-bottom: 15px;
    padding: 8px 12px;
    background: #fdf6ec;
    border-radius: 4px;
}

.warning-text i {
    font-size: 16px;
}

.info-row {
    display: flex;
    flex-wrap: wrap;
    gap: 20px;
}

.info-item {
    flex: 1;
    min-width: 250px;
    padding: 15px;
    background: #f5f7fa;
    border-radius: 8px;
}

.info-item .label {
    color: #606266;
    font-size: 14px;
    margin-bottom: 8px;
}

.info-item .value {
    color: #409EFF;
    font-size: 16px;
    font-weight: 500;
    word-break: break-all;
    font-family: Monaco, Consolas, monospace;
}

@media screen and (max-width: 768px) {
    .info-row {
        flex-direction: column;
    }
    
    .info-item {
        min-width: auto;
    }
}

/* KEY管理相关样式 */
.key-wrapper {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
}

.key-text {
    font-family: Monaco, Consolas, monospace;
    color: #67C23A;
    flex: 1;
    word-break: break-all;
}

.no-key {
    color: #F56C6C;
}

.key-actions {
    display: flex;
    gap: 8px;
    flex-shrink: 0;
}

@media screen and (max-width: 768px) {
    .key-wrapper {
        flex-direction: column;
        align-items: flex-start;
    }
    
    .key-actions {
        margin-top: 8px;
        width: 100%;
    }
    
    .key-actions .el-button {
        flex: 1;
    }
}

/* API文档样式 */
.api-docs {
    padding: 10px 0;
}

.el-collapse-item__header {
    font-size: 15px !important;
    font-weight: 500;
    padding: 12px 20px !important;
    background: #f7fafd !important;
    border-radius: 6px !important;
    margin-bottom: 2px;
}

.el-collapse-item__header.is-active {
    border-bottom-left-radius: 0;
    border-bottom-right-radius: 0;
}

.el-collapse-item__header i {
    margin-right: 8px;
    font-size: 16px;
}

.el-collapse-item__content {
    padding: 0 !important;
}

.code-section {
    background: #282c34;
    border-radius: 0 0 6px 6px;
    overflow: hidden;
}

.code-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 8px 16px;
    background: #21252b;
    border-bottom: 1px solid #3e4451;
}

.file-path {
    color: #abb2bf;
    font-family: Monaco, Consolas, monospace;
    font-size: 13px;
}

.copy-btn {
    color: #abb2bf !important;
    transition: color 0.2s;
}

.copy-btn:hover {
    color: #fff !important;
}

.code-block {
    margin: 0;
    padding: 16px;
    background: #282c34;
    color: #abb2bf;
    font-family: Monaco, Consolas, monospace;
    font-size: 14px;
    line-height: 1.6;
    overflow-x: auto;
}

/* 代码高亮 */
.code-block .comment {
    color: #7f848e;
    font-style: italic;
}

.code-block code {
    display: block;
    white-space: pre;
}

/* 关键字高亮 */
.code-block .keyword {
    color: #c678dd;
}

.code-block .string {
    color: #98c379;
}

.code-block .variable {
    color: #e06c75;
}

.code-block .function {
    color: #61afef;
}

/* 滚动条美化 */
.code-block::-webkit-scrollbar {
    width: 8px;
    height: 8px;
}

.code-block::-webkit-scrollbar-track {
    background: #282c34;
}

.code-block::-webkit-scrollbar-thumb {
    background: #4b5263;
    border-radius: 4px;
}

.code-block::-webkit-scrollbar-thumb:hover {
    background: #5c6370;
}

/* 移动端适配 */
@media screen and (max-width: 768px) {
    .el-collapse-item__header {
        padding: 10px 15px !important;
        font-size: 14px !important;
    }

    .code-header {
        padding: 6px 12px;
    }

    .file-path {
        font-size: 12px;
    }

    .code-block {
        padding: 12px;
        font-size: 13px;
    }
}
</style>



