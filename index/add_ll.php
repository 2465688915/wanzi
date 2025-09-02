<?
$title='提交订单';
require_once('head.php');
$addsalt=md5(mt_rand(0,999).time());
$_SESSION['addsalt']=$addsalt;

?>

<div class="app-content-body" id="app">
  <el-container>
    <el-main>
      <!-- 订单提交卡片 -->
      <el-card class="box-card" shadow="hover">
        <div slot="header" class="clearfix">
          <span>订单提交</span>
        </div>
        
        <el-form ref="orderForm" :model="form" :rules="rules" label-width="120px" size="medium">
          <!-- 项目分类 -->
          <el-form-item label="项目分类" prop="category">
            <div class="category-tags">
              <?
              // 获取所有网课总数
              $total = $DB->query("SELECT COUNT(*) as count from qingka_wangke_class");
              $total = $DB->fetch($total)['count'];
              ?>
              <el-tag 
                :type="form.category === '' ? 'primary' : ''"
                class="category-tag" 
                @click.stop="handleCategoryClick('')"
                :effect="form.category === '' ? 'dark' : 'plain'">
                全部(<?=$total?>)
              </el-tag>
              <?php
              $a=$DB->query("select * from qingka_wangke_fenlei where status=1 ORDER BY `sort` asc");
              while($rs=$DB->fetch($a)){
                $count_query = $DB->query("SELECT COUNT(*) as count from qingka_wangke_class WHERE fenlei='{$rs['id']}'");
                $count = $DB->fetch($count_query)['count'];
              ?>
              <el-tag 
                :type="form.category === '<?=$rs['id']?>' ? 'primary' : ''"
                class="category-tag"
                @click.stop="handleCategoryClick('<?=$rs['id']?>')"
                :effect="form.category === '<?=$rs['id']?>' ? 'dark' : 'plain'"
                :disabled="<?=$count?> === 0">
                <?=$rs['name']?>(<?=$count?>)
              </el-tag>
              <?php } ?>
            </div>
          </el-form-item>

          <!-- 选择平台 -->
          <el-form-item label="选择平台" prop="cid">
            <el-input
              v-model="searchKeyword"
              placeholder="输入关键词搜索平台..."
              prefix-icon="el-icon-search"
              clearable
              @input="handleSearch"
              style="margin-bottom: 10px;">
            </el-input>
            
            <el-select 
              v-model="form.cid"
              filterable
              clearable
              placeholder="点击选择下单平台"
              style="width: 100%"
              @change="handlePlatformChange">
              <el-option
                v-for="item in searchKeyword ? filteredPlatforms : platformList"
                :key="item.cid"
                :label="isMobile ? formatPlatformName(item) : `${item.name}(${item.price}积分)`"
                :value="item.cid">
                <span>{{ isMobile ? formatPlatformName(item) : `${item.name}(${item.price}积分)` }}</span>
              </el-option>
            </el-select>
          </el-form-item>

          <!-- 信息填写 -->
          <el-form-item label="信息填写" prop="userinfo">
            <el-input
              type="textarea"
              v-model="form.userinfo"
              :rows="4"
              placeholder="请输入下单信息，格式：学校 账号 密码（空格分开）&#10;支持批量下单，每行一个账号"
              :autosize="{ minRows: 4, maxRows: 8 }">
            </el-input>
          </el-form-item>

          <!-- 网课说明 -->
          <el-form-item label="网课说明">
            <div v-if="content">
              <el-card 
                shadow="never" 
                class="content-card">
                <div class="content-wrapper" v-html="content"></div>
              </el-card>
            </div>
            <el-alert
              v-else
              type="info"
              :closable="false"
              show-icon
              title="请选择平台查看说明">
            </el-alert>
          </el-form-item>

          <!-- 操作按钮 -->
          <el-form-item>
            <div class="button-container">
              <el-button
                type="primary"
                @click="handleQuery"
                :disabled="!form.cid || !form.userinfo"
                size="medium">
                <i class="el-icon-search"></i> 
                立即查询
              </el-button>
              <el-button
                type="success"
                @click="handleSubmit"
                :loading="submitting"
                :disabled="check_row.length === 0"
                size="medium"
                class="submit-button">
                <i class="el-icon-check"></i>
                {{submitting ? '提交中...' : '提交订单'}}
              </el-button>
            </div>
          </el-form-item>
        </el-form>
      </el-card>

      <!-- 查询结果卡片 -->
      <el-card class="box-card mt-20" shadow="hover" v-if="row.length > 0">
        <div slot="header" class="clearfix">
          <span>查询结果</span>
          <el-button
            style="float: right; padding: 3px 0"
            type="text"
            @click="handleSelectAll">
            全选
          </el-button>
        </div>

        <el-collapse v-model="activeNames">
          <el-collapse-item 
            v-for="(item, index) in row"
            :key="index"
            :name="index">
            <template slot="title">
              <el-tag :type="item.msg=='查询成功' ? 'success' : 'danger'" size="small">
                {{item.msg}}
              </el-tag>
              <span class="ml-10">{{item.userinfo}}</span>
            </template>
            
            <!-- 为每个账号创建独立的 checkbox group -->
            <el-checkbox-group 
              v-model="item.selectedCourses" 
              style="display: flex; flex-direction: column;"
              @change="(val) => handleGroupChange(val, item)">
              <el-checkbox 
                v-for="course in item.data"
                :key="`${item.userinfo}-${course.id}`"
                :label="`${item.userinfo} ${course.id} ${course.name}`">
                {{course.name}}
                <el-tag size="mini" type="info" v-if="course.id">ID:{{course.id}}</el-tag>
              </el-checkbox>
            </el-checkbox-group>
          </el-collapse-item>
        </el-collapse>
      </el-card>
    </el-main>
  </el-container>
</div>

<script>
new Vue({
  el: '#app',
  data() {
    return {
      form: {
        category: '',
        cid: '',
        userinfo: ''
      },
      rules: {
        category: [
          { required: false }
        ],
        cid: [
          { required: true, message: '请选择下单平台', trigger: 'change' }
        ],
        userinfo: [
          { required: true, message: '请输入下单信息', trigger: 'blur' },
          { 
            validator: (rule, value, callback) => {
              if (!value) {
                callback(new Error('请输入下单信息'));
              } else {
                // 检查每行格式是否正确
                const lines = value.split('\n');
                for (let line of lines) {
                  if (line.trim()) {  // 忽略空行
                    const parts = line.trim().split(' ');
                    // 允许2-3个参数的格式
                    if (parts.length < 2) {
                      callback(new Error('格式错误，请按照以下格式输入：\n1. 手机号 密码\n2. 学校名称 手机号 密码'));
                      return;
                    }
                  }
                }
                callback();
              }
            },
            trigger: 'blur'
          }
        ]
      },
      platformList: [],
      content: '',
      loading: false,
      submitting: false,
      row: [],
      check_row: [],
      selectedCourses: [],
      activeNames: [],
      currentPrice: 0,
      showContent: false,
      isMobile: window.innerWidth <= 768,
      searchKeyword: '',
      filteredPlatforms: []
    }
  },
  computed: {
    totalFees() {
      return this.check_row.length * this.currentPrice;
    }
  },
  methods: {
    // 修改分类点击处理方法
    handleCategoryClick(id) {
      this.form.category = id;
      this.handleCategoryChange(id);
    },
    // 分类切换
    handleCategoryChange(id) {
      this.loading = true;
      
      // 使用Element UI的加载指示器替代消息提示
      const loadingInstance = this.$loading({
        lock: true,
        text: '加载中...',
        spinner: 'el-icon-loading',
        background: 'rgba(255, 255, 255, 0.7)'
      });
      
      this.$http.post("/apisub.php?act=getclassfl", {id}).then(res => {
        if(res.data.code == 1) {
          this.platformList = res.data.data;
          // 不显示成功消息，静默加载完成
        } else {
          this.$message.error(res.data.msg);
        }
      }).catch(() => {
        this.$message.error('加载失败，请重试');
      }).finally(() => {
        this.loading = false;
        loadingInstance.close();
      });
    },

    // 平台切换
    handlePlatformChange(cid) {
      this.searchKeyword = '';
      this.filteredPlatforms = this.platformList;
      
      this.platformList.forEach(item => {
        if(item.cid === cid) {
          this.content = item.content;
          this.currentPrice = parseFloat(item.price) || 0;
        }
      });
    },

    // 处理查询
    async handleQuery() {
      if(!this.form.cid || !this.form.userinfo) {
        this.$message.warning('请选择平台并输入账号信息');
        return;
      }

      this.row = [];
      this.selectedCourses = [];
      this.check_row = [];
      
      try {
        const accounts = this.form.userinfo.split('\n').filter(line => line.trim());
        
        if(accounts.length === 0) {
          this.$message.warning('请输入有效的账号信息');
          return;
        }

        const loadingInstance = this.$loading({
          lock: true,
          text: `正在查询 (0/${accounts.length})`,
          spinner: 'el-icon-loading',
          background: 'rgba(0, 0, 0, 0.7)'
        });

        const batchSize = 3;
        for(let i = 0; i < accounts.length; i += batchSize) {
          const batch = accounts.slice(i, i + batchSize);
          const promises = batch.map(async (account) => {
            try {
              const res = await this.$http.post('/apisub.php?act=get', {
                cid: this.form.cid,
                userinfo: account.trim()
              });
              
            //   if(res.data.code === 1) {
                const accountResult = {
                  msg: res.data.msg || '查询失败',
                  userinfo: account.trim(),
                  userName: res.data.data?.userName || "",
                  data: (res.data.data || []).map(course => ({
                    name: course.name,
                    id: course.id,
                  })),
                  selectedCourses: []
                };
                console.log('查询结果:', accountResult);
                this.row.push(accountResult);
            //   } else {
            //     this.row.push({
            //       msg: res.data.msg || '查询失败',
            //       userinfo: account.trim(),
            //       userName: "",
            //       data: [],
            //       selectedCourses: []
            //     });
            //   }
              
              loadingInstance.text = `正在查询 (${Math.min(i + batch.length, accounts.length)}/${accounts.length})`;
            } catch(err) {
              console.error('查询失败:', account, err);
              this.row.push({
                msg: '查询异常',
                userinfo: account.trim(),
                userName: '未知用户',
                data: [],
                selectedCourses: []
              });
            }
          });

          await Promise.all(promises);
        }

        loadingInstance.close();
        
        if(this.row.length === 0) {
          this.$message.error('未查询到可用课程');
        } else {
          console.log('查询结果:', this.row);
          this.$message.success(`查询完成，共查询到 ${this.row.length} 个账号的课程信息`);
          this.activeNames = this.row.map((_, index) => index);
        }
      } catch(error) {
        console.error('查询出错:', error);
        this.$message.error('查询失败，请重试');
      }
    },

    // 提交订单
    handleSubmit() {
      if(this.check_row.length === 0) {
        this.$message.warning("请先选择课程");
        return;
      }

      // 显示确认弹窗
      this.$confirm(
        `<div style="text-align: left;">
          <div style="margin-bottom: 10px;">
            <strong>订单信息确认：</strong>
          </div>
          <div style="color: #606266; margin-bottom: 10px;">
            已选择：${this.check_row.length} 门课程
          </div>
          <div style="color: #F56C6C; margin-bottom: 10px;">
            预计扣费：${this.totalFees} 积分
          </div>
        </div>`,
        '提交确认',
        {
          confirmButtonText: '确定提交',
          cancelButtonText: '取消',
          dangerouslyUseHTMLString: true,
          customClass: 'custom-confirm-box',
          closeOnClickModal: true,
          closeOnPressEscape: true
        }
      ).then(() => {
        // 用户确认提交
        this.submitting = true;
        this.$http.post("/apisub.php?act=add", {
          cid: this.form.cid,
          data: this.check_row,
          userinfo: this.form.userinfo
        }).then(res => {
          if(res.data.code == 1) {
            // 清空相关数据
            this.row = [];
            this.check_row = [];
            this.selectedCourses = [];
            this.form.userinfo = '';
            this.$message.success('提交成功');
          } else if(res.data.code == 2) { // 处理重复订单
            // 显示重复订单确认弹窗
            const duplicateList = res.data.duplicate_orders.map(order => 
              `${order.user} - ${order.kcname}`
            ).join('\n');

            this.$confirm(
              `<div style="text-align: left;">
                <div style="margin-bottom: 10px;">
                  <strong>检测到以下重复订单：</strong>
                </div>
                <div style="max-height: 200px; overflow-y: auto; font-size: 13px; color: #F56C6C;">
                  ${duplicateList.split('\n').map(item => 
                    `<div style="padding: 5px 0; border-bottom: 1px dashed #EBEEF5;">
                      ${item}
                    </div>`
                  ).join('')}
                </div>
                <div style="margin-top: 10px;">是否继续提交？</div>
              </div>`,
              '重复订单提醒',
              {
                confirmButtonText: '继续提交',
                cancelButtonText: '取消',
                type: 'warning',
                dangerouslyUseHTMLString: true
              }
            ).then(() => {
              // 用户确认继续提交
              this.$http.post("/apisub.php?act=add", {
                cid: this.form.cid,
                data: this.check_row,
                force: true // 添加强制提交标记
              }).then(res => {
                if(res.data.code == 1) {
                  this.$message.success(res.data.msg);
                  // 清空相关数据
                  this.row = [];
                  this.check_row = [];
                  this.selectedCourses = [];
                  this.form.userinfo = '';
                } else {
                  this.$message.error(res.data.msg);
                }
              });
            }).catch(() => {
              this.$message.info('已取消提交');
            });
          } else {
            this.$message.error(res.data.msg);
          }
        }).finally(() => {
          this.submitting = false;
        });
      }).catch(() => {
        // 用户取消提交
      });
    },

    // 处理整组课程变化
    handleGroupChange(selectedCourses, account) {
      console.log('选中的课程信息:', selectedCourses);
      console.log('账号信息:', account);

      // 先移除该账号之前的所有选择
      this.check_row = this.check_row.filter(item => 
        item.userinfo !== account.userinfo
      );

      // 添加新的选择
      selectedCourses.forEach(courseInfo => {
        // 在account.data中找到对应的课程信息
        const course = account.data.find(c => 
          `${account.userinfo} ${c.id} ${c.name}` === courseInfo
        );
        
        if (course) {
          this.check_row.push({
            userinfo: account.userinfo,
            userName: account.userName,
            data: {
              name: course.name,
              id: course.id  // 使用完整的ID，不做任何拆分
            }
          });
        }
      });

      console.log('更新后的check_row:', this.check_row);
    },

    // 全选处理
    handleSelectAll() {
      if(this.row.some(account => account.selectedCourses.length > 0)) {
        // 如果有选中的，清空所有选择
        this.row.forEach(account => {
          account.selectedCourses = [];
        });
        this.check_row = [];
      } else {
        // 如果都没选中，全部选中
        this.row.forEach(account => {
          if (account.data && account.data.length > 0) {
            // 构建正确的课程信息字符串，使用空格分隔
            account.selectedCourses = account.data.map(course => 
              `${account.userinfo} ${course.id} ${course.name}`
            );
            // 触发选择变化
            this.handleGroupChange(account.selectedCourses, account);
          }
        });
      }
    },
    // 检查设备类型
    checkDevice() {
      this.isMobile = window.innerWidth <= 768;
    },
    // 格式化平台名称
    formatPlatformName(item) {
      // 移动端直接显示完整名称和价格
      return `${item.name}(${item.price}积分)`;
    },
    // 处理搜索
    handleSearch(value) {
      if (!value) {
        this.filteredPlatforms = this.platformList;
        return;
      }
      
      this.filteredPlatforms = this.platformList.filter(item => 
        item.name.toLowerCase().includes(value.toLowerCase())
      );
    },
    // 选择平台
    selectPlatform(item) {
      this.form.cid = item.cid;
      this.handlePlatformChange(item.cid);
      this.searchKeyword = '';
      this.filteredPlatforms = [];
    }
  },
  mounted() {
    // 初始化加载分类数据
    this.handleCategoryClick('');
    
    // 监听row数据变化，设置默认展开
    this.$watch('row', function(newVal) {
      if(newVal.length > 0) {
        this.activeNames = newVal.map((_, index) => index);
      }
    });
    // 监听窗口大小变化
    window.addEventListener('resize', this.checkDevice);
  },
  beforeDestroy() {
    // 移除监听器
    window.removeEventListener('resize', this.checkDevice);
  }
});
</script>

<style>
/* 分类标签样式 */
.category-tags {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
}

.category-tag {
  cursor: pointer;
  user-select: none;
  transition: all 0.3s;
  height: 32px;
  line-height: 30px;
  padding: 0 15px;
  margin: 0 !important;
}

/* 表单样式 */
.el-form-item {
  margin-bottom: 22px;
}

/* 按钮容器 */
.button-container {
  display: flex;
  gap: 20px;
}

/* 确认框样式 */
.custom-confirm-box {
  width: 90% !important;
  max-width: 320px !important;
}

.custom-confirm-box .el-message-box__content {
  padding: 15px;
}

.custom-confirm-box .el-message-box__header {
  padding: 12px 15px;
}

.custom-confirm-box .el-message-box__btns {
  padding: 10px 15px;
}

.custom-confirm-box .el-message-box__title {
  font-size: 16px;
}

.custom-confirm-box .el-message-box__message {
  font-size: 14px;
  line-height: 1.4;
}

.custom-confirm-box .el-button {
  padding: 8px 15px;
  font-size: 14px;
}

/* 说明内容卡片样式 */
.content-card {
  margin-bottom: 0;
  border: none;
  background-color: #f9fafc;
}

.content-card .el-card__body {
  padding: 12px 15px;
}

.content-wrapper {
  max-height: 200px;
  overflow-y: auto;
  font-size: 14px;
  line-height: 1.6;
  color: #606266;
}

/* 搜索结果样式 */
.search-results {
  margin-top: 15px;
}

.result-title {
  font-size: 14px;
  color: #909399;
  margin-bottom: 10px;
}

.platform-list {
  margin-top: 10px;
}

.platform-item {
  margin-bottom: 10px;
}

.platform-card {
  cursor: pointer;
  transition: all 0.3s;
}

.platform-card:hover {
  transform: translateY(-2px);
}

.platform-info {
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.platform-name {
  font-size: 14px;
  color: #303133;
}

.platform-price {
  font-size: 13px;
  color: #409EFF;
}

.no-result {
  text-align: center;
  color: #909399;
  padding: 20px 0;
  font-size: 14px;
}

/* 移动端适配 */
@media screen and (max-width: 768px) {
  .platform-item {
    margin-bottom: 8px;
  }
  
  .platform-card {
    padding: 10px;
  }
  
  .platform-name {
    font-size: 13px;
  }
  
  .platform-price {
    font-size: 12px;
  }
}
</style>