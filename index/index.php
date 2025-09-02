<?php
$mod='blank';
$title='控制台';
require_once('head.php');
?>

<body>
<div id="app">
  <div class="main-aside-overlay" 
       :class="{'show': !isCollapse && isMobile}" 
       @click="handleOverlayClick">
  </div>
  <el-container>
    <!-- 侧边栏 -->
    <el-aside :width="isCollapse ? '64px' : '220px'" class="main-aside" :class="{'is-collapse': isCollapse}" style="min-width: unset;">
      <!-- 添加logo -->
      <div class="logo" v-show="!isCollapse">
        <div style="width: 100%; height: 60px; display: flex; align-items: center; justify-content: center; background-color: #ffffff; color: #409EFF; font-size: 20px; font-weight: 500;">
          <?php echo $conf['sitename'] ?>
        </div>
      </div>
      <el-menu
        :default-active="activeMenu"
        class="el-menu-vertical"
        :collapse="isCollapse"
        @select="handleSelect"
        background-color="#ffffff"
        text-color="#333333"
        :collapse-transition="false"
        :style="{ width: '220px' }">
        <template v-for="menu in menuConfig">
          <!-- 无子菜单 -->
          <el-menu-item 
            v-if="!menu.children"
            :key="menu.key"
            :index="menu.key"
            v-show="!menu.adminOnly || isAdmin">
            <i :class="menu.icon"></i>
            <span slot="title">{{menu.title}}</span>
          </el-menu-item>
          
          <!-- 有子菜单 -->
          <el-submenu 
            v-else
            :key="menu.key" 
            :index="menu.key"
            v-show="!menu.adminOnly || isAdmin">
            <template slot="title">
              <i :class="menu.icon"></i>
              <span>{{menu.title}}</span>
            </template>
            

            <!-- 递归处理子菜单 -->
            <template v-for="subMenu in menu.children">
              <!-- 二级无子菜单 -->
            <el-menu-item
                v-if="!subMenu.children"
                :key="subMenu.key"
                :index="subMenu.key"
                v-show="!subMenu.adminOnly || isAdmin">
                <i :class="subMenu.icon"></i>
                <span slot="title">{{subMenu.title}}</span>
              </el-menu-item>

              <!-- 二级有子菜单(三级菜单) -->
              <el-submenu 
                v-else
                :key="subMenu.key"
                :index="subMenu.key"
                v-show="!subMenu.adminOnly || isAdmin">
                <template slot="title">
                  <i :class="subMenu.icon"></i>
                  <span>{{subMenu.title}}</span>
                </template>

                <!-- 三级菜单项 -->
                <el-menu-item
                  v-for="thirdMenu in subMenu.children"
                  :key="thirdMenu.key"
                  :index="thirdMenu.key"
                  v-show="!thirdMenu.adminOnly || isAdmin">
                  <i :class="thirdMenu.icon"></i>
                  <span slot="title">{{thirdMenu.title}}</span>
            </el-menu-item>
          </el-submenu>
        </template>
          </el-submenu>
        </template>
      </el-menu>
    </el-aside>

    <el-container>
      <!-- 顶部导航 -->
      <el-header>
        <div class="header-top">
          <div class="header-left">
            <i :class="isCollapse ? 'el-icon-s-unfold' : 'el-icon-s-fold'"
              @click="toggleCollapse"></i>
            <i class="el-icon-refresh" @click="refreshPage"></i>
            <el-breadcrumb separator="/">
              <el-breadcrumb-item>首页</el-breadcrumb-item>
              <el-breadcrumb-item v-if="currentPath !== '首页'">{{currentPath}}</el-breadcrumb-item>
            </el-breadcrumb>
          </div>
          
          <div class="header-right">
            <el-dropdown @command="handleCommand">
              <span class="el-dropdown-link">
                <el-avatar size="small" src="//q1.qlogo.cn/g?b=qq&nk=<?php echo $userrow['user']?>&s=100">
                </el-avatar>
                <?php echo $userrow['user']?>
                <i class="el-icon-arrow-down el-icon--right"></i>
              </span>
              <el-dropdown-menu slot="dropdown">
                <el-dropdown-item command="password">修改密码</el-dropdown-item>
                <el-dropdown-item command="logout">退出登录</el-dropdown-item>
              </el-dropdown-menu>
            </el-dropdown>
          </div>
        </div>
        
        <!-- 标签页导航 -->
        <div class="tabs-view-container">
          <div class="tabs-control tabs-control-left">
            <i class="el-icon-arrow-left tabs-control-prev" @click="scrollTabsLeft" title="向左滚动"></i>
          </div>
          <div class="tabs-content" ref="tabsContent">
            <el-tabs 
              v-model="activeTab"
              type="card"
              @tab-click="handleTabClick"
              @tab-remove="removeTab">
              <el-tab-pane
                v-for="item in visitedViews"
                :key="item.path"
                :label="item.title"
                :name="item.path"
                :closable="item.path !== 'home.php'">
              </el-tab-pane>
            </el-tabs>
          </div>
          <div class="tabs-control tabs-control-right">
            <el-dropdown class="tabs-control-dropdown" placement="bottom" @command="handleTabDropdownCommand">
              <i class="el-icon-arrow-down tabs-control-icon"></i>
              <el-dropdown-menu slot="dropdown">
                <el-dropdown-item 
                  v-for="item in visitedViews" 
                  :key="item.path" 
                  :command="{type: 'switch', path: item.path}">
                  <i class="el-icon-check" v-if="activeTab === item.path"></i>
                  {{ item.title }}
                </el-dropdown-item>
                <el-dropdown-item divided :command="{type: 'closeOthers'}" v-if="visitedViews.length > 1">关闭其他</el-dropdown-item>
                <el-dropdown-item :command="{type: 'closeRight'}" v-if="hasRightTabs">关闭右侧</el-dropdown-item>
                <el-dropdown-item :command="{type: 'closeAll'}" v-if="visitedViews.length > 1">关闭所有</el-dropdown-item>
                <el-dropdown-item :command="{type: 'refresh'}">刷新当前</el-dropdown-item>
              </el-dropdown-menu>
            </el-dropdown>
            <i class="el-icon-arrow-right tabs-control-next" @click="scrollTabsRight" title="向右滚动"></i>
          </div>
        </div>
      </el-header>

      <!-- 主要内容区 -->
      <el-main>
        <!-- 使用iframe池替换单个iframe -->
        <div class="iframe-container">
          <div v-for="item in visitedViews" 
               :key="item.path" 
               class="iframe-wrapper" 
               :class="{ active: activeTab === item.path }"
               v-loading="item.loading"
               element-loading-text="页面加载中..."
               element-loading-spinner="el-icon-loading"
               element-loading-background="rgba(255, 255, 255, 0.9)">
            <iframe 
              :src="item.path"
              @load="handleIframeLoad($event, item.path)"
              frameborder="0">
            </iframe>
          </div>
        </div>
      </el-main>
    </el-container>
  </el-container>
</div>
<style>
body {
    margin: 0;
    padding: 0;
}
.el-container {
  min-width: 1200px;
  height: 100vh;
  overflow-x: hidden;
}
.el-aside {
  background-color: #ffffff !important;
  transition: all 0.3s ease;
  width: auto !important;
  padding: 0;
  min-width: 260px !important;
  height: 100vh;
  display: flex;
  flex-direction: column;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
  overflow: hidden;
}
.logo {
  transition: all 0.3s ease;
  display: flex;
  justify-content: center;
  height: 60px;
  background-color: #ffffff !important;
  flex-shrink: 0;
}
.logo div {
  width: 100%;
  height: 100% !important;
  display: flex;
  align-items: center;
  justify-content: center;
  background-color: #ffffff !important;
  color: #409EFF !important;
  font-size: 20px;
  font-weight: 550;
  border: 1px solid #e6f2ff;
}
.logo img {
  max-width: 80%;
  height: auto;
  max-height: 60px;
}
.el-submenu .el-menu {
  background-color: #ffffff !important;
  padding: 0 10px;
}
.el-menu-vertical {
  background-color: #ffffff !important;
  border-right: none;
  height: calc(100vh - 60px);
  transition: all 0.3s ease;
  width: auto !important;
  overflow-y: auto;
  overflow-x: hidden;
}
.el-menu {
  border-right: none;
  width: 100%;
}
.el-menu-item, 
.el-submenu__title {
  height: 50px !important;
  line-height: 50px !important;
  font-size: 14px !important;
  color: #333333 !important;
  background-color: #ffffff !important;
  white-space: nowrap;
  padding-right: 20px !important;
}
.el-menu-item:hover,
.el-submenu__title:hover {
  background-color: #e6f7ff !important;
  color: #1890ff !important;
}
.el-menu-item.is-active {
  background-color: #e6f7ff !important;
  color: #1890ff !important;
  font-weight: bold;
}

.el-submenu .el-menu-item {
  min-width: auto;
  padding-left: 48px !important;
}
.el-submenu .el-submenu .el-menu-item {
  padding-left: 70px !important;
}
.el-menu--popup {
  position: absolute;
  margin-left: 0 !important;
  background-color: #ffffff !important;
  padding: 5px 0;
  border-radius: 4px;
  box-shadow: 0 2px 12px 0 rgba(0, 0, 0, 0.1);
}
.el-menu--popup .el-menu-item {
  color: #333333 !important;
  background-color: #ffffff !important;
  height: 40px !important;
  line-height: 40px !important;
}
.el-menu-item [class^=el-icon-],
.el-submenu [class^=el-icon-] {
  color: #666666 !important;
  margin-right: 10px;
  width: 24px;
  text-align: center;
  font-size: 16px;
  vertical-align: middle;
}
.el-menu-item.is-active [class^=el-icon-],
.el-menu-item:hover [class^=el-icon-],
.el-submenu__title:hover [class^=el-icon-] {
  color: #1890ff !important;
}
.el-header {
  background-color: #fff;
  padding: 0;
  height: auto !important;
  box-shadow: 0 1px 4px rgba(0,21,41,.08);
}

.header-top {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 0 20px;
  height: 60px;
}

.header-left {
  display: flex;
  align-items: center;
  overflow: hidden;
}

.header-left i {
  font-size: 20px;
  margin-right: 20px;
  cursor: pointer;
  transition: transform 0.3s;
}

.header-left i.el-icon-refresh:hover {
  transform: rotate(360deg);
}

.header-right {
  display: flex;
  align-items: center;
}

.el-dropdown-link {
  display: flex;
  align-items: center;
  cursor: pointer;
}
.el-avatar {
  margin-right: 8px;
}
.el-breadcrumb {
  line-height: 60px;
  white-space: nowrap;
  overflow: hidden;
}
.el-breadcrumb__item {
  color: #606266;
}
.el-main {
  height: calc(100vh - 94px);
  overflow: hidden;
  box-sizing: border-box;
  display: flex;
  flex-direction: column;
  padding: 0;
}
.iframe-container {
  flex: 1;
  position: relative;
  width: 100%;
  height: 100%;
  overflow: auto;
}
.iframe-container iframe {
  position: absolute;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  border: none;
}
.el-tabs--card>.el-tabs__header .el-tabs__nav{
    border:none;
}
.tabs-view-container {
  padding: 0;
  width: 100%;
  border-bottom: 1px solid #e6e6e6;
  border-top: 1px solid #e6e6e6;
  position: relative;
  display: flex;
  align-items: center;
  height: 35px;
  overflow: hidden;
}

.tabs-content {
  flex: 1;
  overflow: hidden;
  width: calc(100% - 110px);
  margin: 0 5px;
}

.tabs-control {
  display: flex;
  align-items: center;
  height: 100%;
  z-index: 10;
}

.tabs-control-left {
  position: relative;
  padding-left: 10px;
}

.tabs-control-right {
  position: relative;
  padding-right: 10px;
}

.tabs-control i {
  padding: 0 5px;
  cursor: pointer;
  height: 100%;
  display: flex;
  align-items: center;
  color: #909399;
  font-size: 16px;
}

.tabs-control i:hover {
  color: #409EFF;
}

.tabs-control-dropdown {
  margin: 0 5px;
}

.tabs-control-icon {
  font-size: 12px;
}

.tabs-view-container .el-tabs__header {
  margin: 0;
  padding: 0;
  overflow: hidden;
  border-bottom: none;
}

.tabs-view-container .el-tabs__nav-wrap {
  margin-bottom: 0;
  width: 100%;
}

.tabs-view-container .el-tabs__nav-scroll {
  overflow: hidden;
}

.tabs-view-container .el-tabs__nav {
  border: none !important;
  user-select: none;
  white-space: nowrap;
  position: relative;
  transition: transform 0.3s;
  display: flex;
  align-items: center;
}

.tabs-view-container .el-tabs--card>.el-tabs__header .el-tabs__nav {
  border: none !important;
  border-radius: 0;
}

.tabs-view-container .el-tabs--card>.el-tabs__header .el-tabs__item {
  border: none !important;
  border-radius: 0;
  height: 35px;
  line-height: 35px;
  font-size: 13px;
  color: #606266;
  background-color: transparent;
  transition: all 0.2s ease;
  margin: 0 3px 0 0;
  padding: 0 15px !important;
  border-right: 1px solid #e6e6e6 !important;
}

.tabs-view-container .el-tabs--card>.el-tabs__header .el-tabs__item:first-child {
  border-left: none !important;
}

.tabs-view-container .el-tabs--card>.el-tabs__header .el-tabs__item:last-child {
  margin-right: 0;
}

.tabs-view-container .el-tabs--card>.el-tabs__header .el-tabs__item.is-active {
  background-color: #fff;
  color: #409EFF;
  border-bottom: none;
  font-weight: 500;
}

.tabs-view-container .el-tabs__item .el-icon-close {
  width: 14px;
  height: 14px;
  vertical-align: middle;
  position: relative;
  top: -1px;
  right: -3px;
  border-radius: 50%;
  transition: all 0.2s ease;
  color: #909399;
  font-weight: bold;
}

.tabs-view-container .el-tabs__item .el-icon-close:hover {
  background-color: #ff4d4f;
  color: #fff;
}

.el-tabs__item {
  display: inline-flex !important;
  align-items: center !important;
}

/* iframe相关样式 */
.iframe-wrapper {
  display: none;
  position: relative;
  width: 100%;
  height: 100%;
  background-image: url('http://api.mysqil.com/api.php');
  background-position: center center;
  background-attachment: fixed;
  background-size: cover;
  background-repeat: no-repeat;
}

.iframe-wrapper::before {
  content: "";
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background-color: rgba(255, 255, 255, 0.85);
  z-index: 0;
}

.iframe-wrapper.active {
  display: block;
  height: 100%;
}

.iframe-wrapper iframe {
  width: 100%;
  height: 100%;
  background: transparent;
  position: relative;
  z-index: 1;
  border: none;
}

/* 合并loading样式 */
.el-loading-spinner {
  margin-top: -30px !important;
}

.el-loading-spinner .el-loading-text {
  color: #409EFF;
  font-size: 14px;
  margin: 8px 0;
}

.el-loading-spinner .el-icon-loading {
  font-size: 30px;
  color: #409EFF;
}

/* 移动端适配 */
@media screen and (max-width: 768px) {
  .main-aside-overlay {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0, 0, 0, 0.5);
    z-index: 1000;
  }
  
  .main-aside-overlay.show {
    display: block;
  }
  
  .main-aside {
    position: fixed;
    transform: translateX(-100%);
    top: 0;
    bottom: 0;
    z-index: 1001;
    transition: transform 0.3s;
  }
  
  .main-aside:not(.is-collapse) {
    transform: translateX(0);
  }
  
  .header-left {
    flex: 1;
    min-width: 0;
  }
  
  .el-breadcrumb {
    flex: 1;
    min-width: 0;
    font-size: 13px;
  }
  
  .header-left i {
    margin-right: 12px;
    font-size: 24px;
  }
  
  .el-loading-spinner .el-loading-text {
    font-size: 13px;
  }
  
  .el-loading-spinner .el-icon-loading {
    font-size: 24px;
  }
  
  /* 标签页导航移动端适配 */
  .tabs-view-container {
    height: 32px;
  }
  
  .tabs-content {
    width: calc(100% - 80px);
    margin: 0 2px;
  }
  
  .tabs-control-left {
    padding-left: 5px;
  }
  
  .tabs-control-right {
    padding-right: 5px;
  }
  
  .tabs-control i {
    padding: 0 3px;
    font-size: 14px;
  }
  
  .tabs-control-dropdown {
    margin: 0 2px;
  }
  
  .tabs-view-container .el-tabs--card>.el-tabs__header .el-tabs__item {
    height: 32px;
    line-height: 32px;
    font-size: 12px;
    padding: 0 10px !important;
  }
  
  /* 确保在移动端只显示一个左右控制按钮 */
  .tabs-view-container .el-tabs__nav-prev,
  .tabs-view-container .el-tabs__nav-next {
    display: none !important;
  }
}
.el-aside.is-collapse {
  width: 64px !important;
  min-width: 64px !important;
}
.el-aside:not(.is-collapse) {
  width: 220px !important;
  min-width: 220px !important;
}
@media screen and (max-width: 1220px) {
  .el-container {
    min-width: 100%;
  }
  
  .el-aside {
    min-width: 260px !important;
  }
}

/* 美化滚动条样式 */
.el-menu-vertical::-webkit-scrollbar {
  width: 6px;
  height: 6px;
}
.el-menu-vertical::-webkit-scrollbar-thumb {
  background: #c1c1c1;
  border-radius: 3px;
}
.el-menu-vertical::-webkit-scrollbar-thumb:hover {
  background: #a8a8a8;
}
.el-menu-vertical::-webkit-scrollbar-track {
  background: #f1f1f1;
  border-radius: 3px;
}
</style>

<script>
window.app = new Vue({
  el: '#app',
  data: {
    isCollapse: window.innerWidth <= 768,
    isMobile: window.innerWidth <= 768,
    activeMenu: 'home.php',
    currentPath: '首页',
    currentUrl: 'home.php',
    menuConfig: [],
    loading: false,
    transferDialog: false,
    transferForm: {
      uid: '',
      yqm: ''
    },
    activeTab: 'home.php',
    visitedViews: [{ 
      path: 'home.php', 
      title: '首页',
      loading: false  // 添加loading状态
    }],
    isAdmin: <?php echo $userrow['uid'] == 1 ? 'true' : 'false'; ?>
  },
  computed: {
    hasRightTabs() {
      if (this.visitedViews.length <= 1) return false;
      const currentIndex = this.visitedViews.findIndex(v => v.path === this.activeTab);
      return currentIndex < this.visitedViews.length - 1;
    }
  },
  created() {
    this.getMenuConfig()
  },
  methods: {
    // 获取菜单配置
    getMenuConfig() {
      this.loading = true;
      this.$http.post('../apisub.php?act=menu_list').then(res => {
        if(res.data.code === 1) {
          this.menuConfig = res.data.data;
          console.log('菜单数据:', this.menuConfig);
        } else {
          this.$message.error(res.data.msg || '获取菜单失败');
        }
      }).catch(() => {
        this.$message.error('获取菜单失败');
      }).finally(() => {
        this.loading = false;
      });
    },
    // 添加 addTab 方法
    addTab(view) {
      if (this.visitedViews.some(v => v.path === view.path)) {
        // 切换到已存在的标签页时，不需要重新触发loading和重载iframe
        this.activeTab = view.path;
        return;
      }
      
      // 只有新建标签页时才需要loading
      this.visitedViews.push({
        ...view,
        loading: true
      });
      this.activeTab = view.path;
      this.startLoading(view.path);
      
      // 添加标签后，确保标签可见
      this.$nextTick(() => {
        this.ensureVisibleTab(view.path);
      });
    },
    handleSelect(index, indexPath) {
      if (!index) return;
      
      // 查找对应的菜单项
      let menuItem = null;
      const findMenuItem = (menus) => {
        for(let menu of menus) {
          if(menu.key === index) {
            menuItem = menu;
            return true;
          }
          if(menu.children && menu.children.length) {
            if(findMenuItem(menu.children)) return true;
          }
        }
        return false;
      };
      
      findMenuItem(this.menuConfig);
      if(!menuItem || !menuItem.path) return;

      // 更新当前路径和URL
      this.currentUrl = menuItem.path;
      this.currentPath = menuItem.title;
      this.activeMenu = index;

      // 添加到访问记录
      this.addTab({
        title: menuItem.title,
        path: index
      });

      // 移动端自动收起菜单
      if(window.innerWidth <= 768) {
        this.isCollapse = true;
      }
    },
    toggleCollapse() {
      this.isCollapse = !this.isCollapse;
    },
    handleCommand(command) {
      switch(command) {
        case 'transfer':
          this.transferDialog = true;
          break;
        case 'password':
          // 添加修改密码标签页
          this.addTab({
            title: '修改密码',
            path: 'passwd.php'
          });
          break;
        case 'logout':
          this.logout();
          break;
      }
    },
    logout() {
      this.$confirm('确认退出登录?', '提示', {
        confirmButtonText: '确定',
        cancelButtonText: '取消',
        type: 'warning'
      }).then(() => {
        window.location.href = '../apisub.php?act=logout';
      }).catch(() => {});
    },
    handleTabClick(tab) {
      const menuItem = this.findMenuItem(this.menuConfig, tab.name);
      if(menuItem) {
        this.currentUrl = menuItem.path;
        this.currentPath = menuItem.title;
        this.activeMenu = tab.name;
        
        // 切换标签页时不需要loading，因为内容已经加载过了
        const targetView = this.visitedViews.find(v => v.path === tab.name);
        if(targetView) {
          targetView.loading = false;
        }
        
        // 确保标签可见
        this.ensureVisibleTab(tab.name);
      }
    },
    removeTab(targetPath) {
      if(targetPath === '/home' || targetPath === 'home.php') return;
      
      const tabs = this.visitedViews;
      let activePath = this.activeTab;
      
      if(activePath === targetPath) {
        tabs.forEach((tab, index) => {
          if(tab.path === targetPath) {
            const nextTab = tabs[index + 1] || tabs[index - 1];
            if(nextTab) {
              activePath = nextTab.path;
            }
          }
        });
      }
      
      this.activeTab = activePath;
      this.visitedViews = tabs.filter(tab => tab.path !== targetPath);
      
      const menuItem = this.findMenuItem(this.menuConfig, activePath);
      if(menuItem) {
        this.currentUrl = menuItem.path;
        this.currentPath = menuItem.title;
      }
    },
    findMenuItem(menus, path) {
      for(let menu of menus) {
        if(menu.key === path) return menu;
        if(menu.children && menu.children.length) {
          const found = this.findMenuItem(menu.children, path);
          if(found) return found;
        }
      }
      return null;
    },
    refreshPage() {
      const currentView = this.visitedViews.find(v => v.path === this.activeTab);
      if(currentView) {
        this.startLoading(currentView.path);
        const iframe = document.querySelector(`.iframe-wrapper.active iframe`);
        if(iframe) {
          try {
            const timestamp = new Date().getTime();
            let newSrc = iframe.src.replace(/([?&])t=\d+(&|$)/, '$1');
            newSrc = newSrc.replace(/&$/, '');
            const separator = newSrc.includes('?') ? '&' : '?';
            iframe.src = newSrc + `${separator}t=${timestamp}`;
          } catch(e) {
            console.error('refresh error:', e);
            this.stopLoading(currentView.path);
          }
        }
      }
    },
    handleOverlayClick() {
      if (this.isMobile) {
        this.isCollapse = true;
      }
    },
    handleResize() {
      this.isMobile = window.innerWidth <= 768;
      if (this.isMobile) {
        this.isCollapse = true;
      }
    },
    handleIframeLoad(event, path) {
      // 确保iframe加载成功
      const iframe = event.target;
      try {
        // 尝试访问iframe内容，如果成功则表示加载完成
        if(iframe.contentWindow) {
          this.stopLoading(path);
        }
      } catch(e) {
        console.warn('iframe load warning:', e);
        this.stopLoading(path);
      }
    },
    startLoading(path) {
      const targetView = this.visitedViews.find(v => v.path === path);
      if(targetView) {
        targetView.loading = true;
      }
    },
    stopLoading(path) {
      const targetView = this.visitedViews.find(v => v.path === path);
      if(targetView) {
        targetView.loading = false;
      }
    },
    // 确保选中的标签在视图中可见
    ensureVisibleTab(tabPath) {
      this.$nextTick(() => {
        try {
          const tabsNav = this.$el.querySelector('.el-tabs__nav');
          const tabsNavContainer = this.$el.querySelector('.el-tabs__nav-scroll');
          const activeTab = this.$el.querySelector('.el-tabs__item.is-active');
          
          if (!activeTab || !tabsNav || !tabsNavContainer) return;
          
          // 计算当前偏移
          const currentTransform = tabsNav.style.transform;
          let currentOffset = 0;
          if (currentTransform) {
            const match = currentTransform.match(/translateX\((-?\d+)px\)/);
            if (match) {
              currentOffset = parseInt(match[1]);
            }
          }
          
          // 计算标签位置
          const tabOffsetLeft = activeTab.offsetLeft;
          const tabWidth = activeTab.offsetWidth;
          const containerWidth = tabsNavContainer.offsetWidth;
          
          // 计算可视区域
          const leftVisibleEdge = -currentOffset;
          const rightVisibleEdge = -currentOffset + containerWidth;
          
          // 标签完全可见的判断条件：标签的左边缘在可视区域内，且标签的右边缘也在可视区域内
          const isFullyVisible = tabOffsetLeft >= leftVisibleEdge && (tabOffsetLeft + tabWidth) <= rightVisibleEdge;
          
          if (!isFullyVisible) {
            let newOffset = currentOffset;
            
            // 如果标签右边缘在可视区域外（超出右侧）
            if (tabOffsetLeft + tabWidth > rightVisibleEdge) {
              // 计算新的偏移量使标签靠右对齐，但不过度移动
              // 保留20px的边距，避免标签靠得太近边缘
              newOffset = -(tabOffsetLeft + tabWidth - containerWidth + 20);
            } 
            // 如果标签左边缘在可视区域外（超出左侧）
            else if (tabOffsetLeft < leftVisibleEdge) {
              // 计算新的偏移量使标签靠左对齐，保留20px边距
              newOffset = -(tabOffsetLeft - 20);
            }
            
            // 确保不超出滚动限制
            const maxOffset = 0; // 最左边不能超过0
            const minOffset = containerWidth - tabsNav.offsetWidth; // 最右边不能显示超过宽度
            newOffset = Math.min(maxOffset, Math.max(minOffset, newOffset));
            
            // 应用新偏移量
            tabsNav.style.transform = `translateX(${newOffset}px)`;
          }
        } catch (e) {
          console.error('调整标签可见性失败:', e);
        }
      });
    },
    handleTabDropdownCommand(command) {
      if (!command) return;
      
      switch (command.type) {
        case 'switch':
          this.activeTab = command.path;
          const menuItem = this.findMenuItem(this.menuConfig, command.path);
          if (menuItem) {
            this.currentUrl = menuItem.path;
            this.currentPath = menuItem.title;
          }
          break;
        case 'closeOthers':
          const homeTab = this.visitedViews.find(v => v.path === 'home.php');
          const currentTab = this.visitedViews.find(v => v.path === this.activeTab);
          
          if (!homeTab || !currentTab) return;
          
          if (this.activeTab === 'home.php') {
            // 如果当前是首页，只保留首页
            this.visitedViews = [homeTab];
          } else {
            // 否则保留首页和当前页
            this.visitedViews = [homeTab, currentTab];
          }
          break;
        case 'closeRight':
          const currentIndex = this.visitedViews.findIndex(v => v.path === this.activeTab);
          if (currentIndex === -1) return;
          
          this.visitedViews = this.visitedViews.filter((item, index) => 
            index <= currentIndex || item.path === 'home.php'
          );
          break;
        case 'closeAll':
          // 关闭所有页面，只保留首页
          const home = this.visitedViews.find(v => v.path === 'home.php');
          if (home) {
            this.visitedViews = [home];
            this.activeTab = 'home.php';
            this.currentPath = '首页';
          }
          break;
        case 'refresh':
          this.refreshPage();
          break;
      }
    },
    // 优化向左滚动方法
    scrollTabsLeft() {
      const tabsNav = this.$el.querySelector('.el-tabs__nav');
      const tabsNavContainer = this.$el.querySelector('.el-tabs__nav-scroll');
      
      if (!tabsNav || !tabsNavContainer) return;
      
      // 获取当前偏移
      const currentTransform = tabsNav.style.transform;
      let currentOffset = 0;
      if (currentTransform) {
        const match = currentTransform.match(/translateX\((-?\d+)px\)/);
        if (match) {
          currentOffset = parseInt(match[1]);
        }
      }
      
      // 检查是否需要滚动
      const navWidth = tabsNav.offsetWidth;
      const containerWidth = tabsNavContainer.offsetWidth;
      
      // 如果标签总宽度小于或等于容器宽度，则不需要滚动
      if (navWidth <= containerWidth) {
        // 重置为0，确保标签居左显示
        tabsNav.style.transform = 'translateX(0px)';
        return;
      }
      
      // 当前已经是最左边了，不能再向左滚动
      if (currentOffset >= 0) return;
      
      // 计算新的偏移量 - 向左滚动三分之一窗口宽度，使移动更明显但不过度
      const scrollAmount = Math.floor(containerWidth / 3);
      const newOffset = Math.min(0, currentOffset + scrollAmount);
      
      // 应用新偏移量
      tabsNav.style.transform = `translateX(${newOffset}px)`;
      
      console.log('向左滚动: 当前偏移', currentOffset, '新偏移', newOffset, '容器宽度', containerWidth, '导航宽度', navWidth);
    },
    
    // 优化向右滚动方法
    scrollTabsRight() {
      const tabsNav = this.$el.querySelector('.el-tabs__nav');
      const tabsNavContainer = this.$el.querySelector('.el-tabs__nav-scroll');
      
      if (!tabsNav || !tabsNavContainer) return;
      
      // 获取当前偏移
      const currentTransform = tabsNav.style.transform;
      let currentOffset = 0;
      if (currentTransform) {
        const match = currentTransform.match(/translateX\((-?\d+)px\)/);
        if (match) {
          currentOffset = parseInt(match[1]);
        }
      }
      
      // 计算可滚动的最大距离
      const navWidth = tabsNav.offsetWidth;
      const containerWidth = tabsNavContainer.offsetWidth;
      const maxOffset = containerWidth - navWidth; // 这个值通常是负的
      
      // 如果标签总宽度小于或等于容器宽度，则不需要滚动
      if (navWidth <= containerWidth) {
        // 重置为0，确保标签居左显示
        tabsNav.style.transform = 'translateX(0px)';
        return;
      }
      
      // 如果已经滚动到最右边，不能再向右滚动
      if (currentOffset <= maxOffset) return;
      
      // 计算新的偏移量 - 向右滚动三分之一窗口宽度
      const scrollAmount = Math.floor(containerWidth / 3);
      const newOffset = Math.max(maxOffset, currentOffset - scrollAmount);
      
      // 应用新偏移量
      tabsNav.style.transform = `translateX(${newOffset}px)`;
      
      console.log('向右滚动: 当前偏移', currentOffset, '新偏移', newOffset, '容器宽度', containerWidth, '导航宽度', navWidth, '最大偏移', maxOffset);
    },
  },
  mounted() {
    window.addEventListener('resize', this.handleResize);
  },
  beforeDestroy() {
    window.removeEventListener('resize', this.handleResize);
  }
})
</script>
</body>
</html>


