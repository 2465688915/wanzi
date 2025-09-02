<?php
$mod='blank';
$title='控制台';
require_once('head.php');
?>

<div id="app">
  <el-container>
    <el-main>
      <el-card class="box-card">

        
        <el-row >
          <div class="dashboard-row">
            <!-- 账户积分卡片 -->
            <div class="dashboard-card2" v-loading="loading">
              <div class="inner bg1">
                <div class="title">账户积分</div>
                <div class="value">{{userInfo.money || '<?php echo $userrow['money']; ?>'}}</div>
              </div>
            </div>

            <!-- 待处理订单卡片 -->
            <div class="dashboard-card2" v-loading="loading">
              <div class="inner bg2">
                <div class="title">待处理订单</div>
                <div class="value">
                  <?php
                  if($userrow['uid']!="1"){
                    echo $DB->count("select count(*) from qingka_wangke_order where status='待处理' and uid='{$userrow['uid']}'");
                  }else{
                    echo $DB->count("select count(*) from qingka_wangke_order where status='待处理'");
                  }
                  ?>
                </div>
              </div>
            </div>

            <!-- 已完成订单卡片 -->
            <div class="dashboard-card2" v-loading="loading">
              <div class="inner bg3">
                <div class="title">已完成订单</div>
                <div class="value">
                  <?php
                  if($userrow['uid']!="1"){
                    echo $DB->count("select count(*) from qingka_wangke_order where status='已完成' and uid='{$userrow['uid']}'");
                  }else{
                    echo $DB->count("select count(*) from qingka_wangke_order where status='已完成'");
                  }
                  ?>
                </div>
              </div>
            </div>

            <!-- 代理个数卡片 -->
            <div class="dashboard-card2" v-loading="loading">
              <div class="inner bg4">
                <div class="title">代理个数</div>
                <div class="value">
                  <?php 
                  if($userrow['uid']!="1"){
                    echo $DB->count("select count(*) from qingka_wangke_user where  uuid='{$userrow['uid']}'");
                  }else{
                    echo $DB->count("select count(*) from qingka_wangke_user");
                  }
                  ?>
                </div>
              </div>
            </div>
          </div>
        </el-row>

        <!-- 用户个人信息区域 -->
        <el-col :span="24" v-loading="loading" class="mt-20">
          <div class="user-profile-section">
            <div class="user-profile-left">
              <div class="user-avatar">
                <img :src="'http://q2.qlogo.cn/headimg_dl?dst_uin=' + (userInfo.user || '10000') + '&spec=100'" class="avatar-img">
              </div>
              <div class="user-info">
                <div class="user-name">
                  {{userInfo.name || '<?=$conf['sitename']?>'}}
                  <span class="user-tag">UID: {{userInfo.uid || '<?=$userrow['uid']?>'}}</span>
                </div>
                <div class="user-detail">
                  <span>用户名: {{userInfo.user || '<?=$userrow['user']?>'}}</span>
                  <span>专属折扣: {{userInfo.addprice || '<?=$userrow['addprice']?>%'}}</span>
                </div>
              </div>
            </div>
            <div class="user-profile-right">
              <el-button 
                v-if="conf && conf.sign_in_switch == 1"
                :type="canSignIn ? 'primary' : 'success'"
                size="small"
                @click="handleSignIn"
                :loading="signInLoading"
                :disabled="!canSignIn"
                class="sign-in-button">
                <i :class="canSignIn ? 'el-icon-medal-1' : 'el-icon-check'"></i> 
                {{ canSignIn ? '签到' : '已签到' }}
                <span v-if="canSignIn" class="sign-bonus">+{{conf.sign_in_min}}~{{conf.sign_in_max}}</span>
              </el-button>
              <el-button type="primary" size="small" @click="navigate('userinfo')" icon="el-icon-user">个人资料</el-button>
            </div>
          </div>
        </el-col>

        <!-- 公告区域重构 -->
        <el-col :span="24" class="mt-20">
          <div class="notice-section">
            <div class="notice-header">
              <div class="notice-tabs">
                <div 
                  v-for="tab in ['system', 'superior']" 
                  :key="tab"
                  :class="['notice-tab', { active: activeTab === tab }]"
                  @click="activeTab = tab"
                >
                  {{tab === 'system' ? '系统公告' : '上级公告'}}
                </div>
              </div>
            </div>
            <div class="notice-body" v-loading="loading">
              <div v-show="activeTab === 'system'" class="notice-content">
                <?php if(trim($conf['notice']) != ''): ?>
                  <div class="notice-text"><?=$conf['notice'];?></div>
                <?php else: ?>
                  <el-empty description="暂无系统公告"></el-empty>
                <?php endif; ?>
              </div>
              <div v-show="activeTab === 'superior'" class="notice-content">
                <?php if(trim($sj['notice']) != ''): ?>
                  <div class="notice-text"><?=$sj['notice'];?></div>
                <?php else: ?>
                  <el-empty description="暂无上级公告"></el-empty>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </el-col>

        <!-- 快捷操作区 -->
        <el-col :span="24" class="mt-20">
          <div class="quick-actions">
            <el-row :gutter="20">
              <el-col :xs="12" :sm="6" :md="6" v-for="(action, index) in quickActions" :key="index">
                <div class="action-btn" @click="navigate(action.path)">
                  <i :class="action.icon"></i>
                  <span>{{action.name}}</span>
                </div>
              </el-col>
            </el-row>
          </div>
        </el-col>
      </el-card>
    </el-main>
  </el-container>
</div>

<script>
new Vue({
  el: '#app',
  data: {
    activeTab: 'system',
    loading: false,
    quickActions: [
      { name: '新建订单', path: 'add_ll', icon: 'el-icon-plus' },
      { name: '订单管理', path: 'list', icon: 'el-icon-document' },
      { name: '充值中心', path: 'pay', icon: 'el-icon-money' },
      { name: '订单反馈', path: 'gongdan', icon: 'el-icon-question' }
    ],
    canSignIn: false,
    conf: null,
    signInLoading: false,
    userInfo: {}
  },
  mounted() {
    this.getUserInfo();
  },
  methods: {
    // 获取用户信息和签到状态
    getUserInfo() {
      this.loading = true;
      this.$http.post("/apisub.php?act=userinfo")
        .then(res => {
          if(res.data.code == 1) {
            this.conf = res.data.conf;
            this.userInfo = res.data;
            
            // 检查是否可以签到
            const today = new Date().toISOString().split('T')[0];
            const lastSignInDate = res.data.last_sign_in_date ? 
              res.data.last_sign_in_date.split(' ')[0] : null;
            
            this.canSignIn = !lastSignInDate || lastSignInDate !== today;
          }
        })
        .catch(() => {
          this.$message.error('获取用户信息失败');
        })
        .finally(() => {
          this.loading = false;
        });
    },

    // 处理签到
    handleSignIn() {
      if (this.signInLoading) return;
      
      this.signInLoading = true;
      this.$http.post("/apisub.php?act=signIn")
        .then(res => {
          if(res.data.code == 1) {
            this.$message.success(res.data.msg);
            this.canSignIn = false;
            // 刷新用户信息
            this.getUserInfo();
          } else {
            this.$message.error(res.data.msg);
          }
        })
        .catch(() => {
          this.$message.error('签到失败，请稍后重试');
        })
        .finally(() => {
          this.signInLoading = false;
        });
    },

    navigate(path) {
      // 处理个人资料页面导航
      if(path === 'userinfo') {
        window.parent.app.addTab({
          title: '个人资料',
          path: path
        });
        return;
      }
      
      // 获取菜单名称
      const actionItem = this.quickActions.find(item => item.path === path);
      if (actionItem) {
        // 通过父窗口创建新标签
        window.parent.app.addTab({
          title: actionItem.name,
          path: path
        });
      }
    }
  }
})
</script>

<style>
/* 基础样式 */
.mt-20 { 
  margin-top: 20px; 
}

/* 统计卡片布局 */
.dashboard-row {
  display: flex;
  flex-wrap: wrap;
  margin: -8px;
}

.dashboard-card2 {
  flex: 0 0 25%;
  padding: 8px;
  box-sizing: border-box;
}

.dashboard-card2 .inner {
  border-radius: 12px;
  box-shadow: 0 1px 6px 0 rgba(0,0,0,0.04);
  padding: 16px 18px 12px 18px;
  display: flex;
  flex-direction: column;
  position: relative;
  color: #fff;
  transition: box-shadow .2s;
}

/* 不同卡片的背景色 */
.dashboard-card2 .inner.bg1 { background: #409EFF; }
.dashboard-card2 .inner.bg2 { background: #17c3b2; }
.dashboard-card2 .inner.bg3 { background: #7c3aed; }
.dashboard-card2 .inner.bg4 { background: #f25f5c; }

.dashboard-card2 .icon {
  font-size: 22px;
  margin-bottom: 6px;
  opacity: 0.85;
}

.dashboard-card2 .title {
  font-size: 13px;
  font-weight: 500;
  margin-bottom: 4px;
  opacity: 0.95;
}

.dashboard-card2 .value {
  font-size: 22px;
  font-weight: bold;
  margin-bottom: 4px;
  letter-spacing: 1px;
}

/* 移动端适配 */
@media screen and (max-width: 768px) {
  .dashboard-card2 {
    flex: 0 0 50%;
  }
}

/* 用户个人信息区域样式 */
.user-profile-section {
  display: flex;
  justify-content: space-between;
  align-items: center;
  background: #fff;
  border-radius: 8px;
  padding: 15px 20px;
  margin-bottom: 20px;
  box-shadow: 0 2px 8px rgba(0,0,0,0.05);
}

/* 添加移动端适配样式 */
@media screen and (max-width: 768px) {
  .user-profile-section {
    flex-direction: column;
    align-items: flex-start;
    gap: 15px;
  }
  
  .user-profile-left {
    width: 100%;
  }
  
  .user-info {
    flex: 1;
    width: 100%;
  }
  
  .user-detail {
    flex-direction: column;
    gap: 5px;
  }
  
  .user-profile-right {
    width: 100%;
    justify-content: flex-start;
  }
  
  .user-name {
    flex-wrap: wrap;
    gap: 5px;
  }
}

.user-profile-left {
  display: flex;
  align-items: center;
  gap: 15px;
}

.user-avatar {
  width: 55px;
  height: 55px;
  border-radius: 6px;
  overflow: hidden;
}

.avatar-img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.user-info {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.user-name {
  font-size: 16px;
  font-weight: 500;
  color: #303133;
  display: flex;
  align-items: center;
  gap: 10px;
}

.user-tag {
  font-size: 12px;
  color: #409EFF;
  background: rgba(64, 158, 255, 0.1);
  padding: 2px 8px;
  border-radius: 4px;
  font-weight: normal;
}

.user-detail {
  display: flex;
  gap: 15px;
  color: #606266;
  font-size: 13px;
}

.user-profile-right {
  display: flex;
  gap: 10px;
  align-items: center;
}

/* 签到按钮样式 */
.sign-in-button {
  display: flex;
  align-items: center;
}

.sign-bonus {
  margin-left: 3px;
  font-size: 12px;
  background-color: rgba(255, 255, 255, 0.2);
  padding: 1px 5px;
  border-radius: 10px;
}

/* 已签到按钮样式 */
.el-button.is-disabled.el-button--success {
  background-color: #67c23a;
  border-color: #67c23a;
  color: #fff;
  opacity: 0.8;
}

/* 公告区域样式 */
.notice-section {
  background: #fff;
  border-radius: 8px;
  box-shadow: 0 2px 12px 0 rgba(0,0,0,0.05);
  overflow: hidden;
}

.notice-header {
  background: #f5f7fa;
  padding: 0 20px;
  border-bottom: 1px solid #e4e7ed;
}

.notice-tabs {
  display: flex;
  height: 40px;
  line-height: 40px;
}

.notice-tab {
  padding: 0 20px;
  font-size: 14px;
  color: #606266;
  cursor: pointer;
  position: relative;
  transition: all 0.3s;
}

.notice-tab.active {
  color: #409EFF;
}

.notice-tab.active:after {
  content: '';
  position: absolute;
  bottom: 0;
  left: 0;
  right: 0;
  height: 2px;
  background: #409EFF;
}

.notice-body {
  background: #fff;
}

.notice-content {
  padding: 20px;
  min-height: 120px;
}

.notice-text {
  line-height: 1.8;
  color: #606266;
  font-size: 14px;
  white-space: pre-wrap;
}

/* 快捷操作区样式 */
.quick-actions {
  margin-top: 20px;
}

.action-btn {
  background: #fff;
  padding: 20px;
  height: 90px;
  border-radius: 8px;
  cursor: pointer;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  transition: all 0.3s;
  box-shadow: 0 2px 12px 0 rgba(0,0,0,0.05);
}

.action-btn:hover {
  transform: translateY(-3px);
  background: #ecf5ff;
  box-shadow: 0 8px 15px rgba(0,0,0,0.1);
}

.action-btn i {
  font-size: 28px;
  color: #409EFF;
  margin-bottom: 10px;
}

.action-btn span {
  font-size: 14px;
  color: #606266;
}

/* 滚动条美化 */
::-webkit-scrollbar {
  width: 8px;
  height: 8px;
}

::-webkit-scrollbar-thumb {
  background: #dcdfe6;
  border-radius: 4px;
}

::-webkit-scrollbar-track {
  background: #f5f7fa;
}

/* Element UI 组件样式覆盖 */
.el-card {
  border: none;
}

.el-card__header {
  padding: 15px 20px;
  border-bottom: 1px solid #ebeef5;
}

.el-empty {
  padding: 40px 0;
}

.el-empty__description {
  margin-top: 15px;
  color: #909399;
}

/* 简化按钮样式 */
.el-button--small {
  padding: 8px 15px;
  font-size: 13px;
}
</style>
</body>
</html>

