<?php
$mod='blank';
$title='最新公告';
require_once('head.php');
?>

<div id="app">
  <el-container>
    <el-main>
      <el-card class="box-card">
        <div class="notice-section">
          <div class="notice-header">
            <span class="notice-title">最新公告</span>
          </div>
          <div class="notice-body" v-loading="gonggaoLoading">
            <el-empty v-if="gonggaoList.length === 0" description="暂无公告"></el-empty>
            <div v-else>
              <el-card
                v-for="item in gonggaoList"
                :key="item.id"
                class="gonggao-card"
                shadow="hover"
                @click.native="viewDetail(item.id)"
              >
                <div class="gonggao-header">
                  <span v-if="item.zhiding == 1" class="zhiding-tag">[置顶]</span>
                  <span class="gonggao-title">{{ item.title }}</span>
                </div>
                <div class="gonggao-time">{{ item.time }}</div>
              </el-card>
            </div>
          </div>
        </div>
      </el-card>
    </el-main>
  </el-container>
  
  <!-- 公告详情对话框 -->
  <el-dialog 
    :title="detailTitle" 
    :visible.sync="dialogVisible" 
    width="70%" 
    center
    :close-on-click-modal="false"
    custom-class="gonggao-detail-dialog">
    <div v-loading="detailLoading">
      <div class="gonggao-detail-header">
        <div class="gonggao-detail-title-container">
          <span v-if="detailData.zhiding == 1" class="zhiding-tag">[置顶]</span>
          <span class="gonggao-detail-title">{{ detailData.title }}</span>
        </div>
        <div class="gonggao-detail-info">
          <span><i class="el-icon-time"></i> {{ detailData.time }}</span>
          <span v-if="detailData.username"><i class="el-icon-user"></i> {{ detailData.username }}</span>
        </div>
      </div>
      <div class="gonggao-detail-content">{{ detailData.content }}</div>
    </div>
    <span slot="footer" class="dialog-footer">
      <el-button type="primary" @click="dialogVisible = false">关闭</el-button>
    </span>
  </el-dialog>
</div>

<script>
new Vue({
  el: '#app',
  data: {
    gonggaoList: [],
    gonggaoLoading: false,
    dialogVisible: false,
    detailLoading: false,
    detailTitle: '公告详情',
    detailData: {}
  },
  mounted() {
    this.getGonggaoList();
  },
  methods: {
    getGonggaoList() {
      this.gonggaoLoading = true;
      this.$http.post("/apisub.php?act=get_gonggao", { limit: 10 })
        .then(res => {
          if(res.data.code === 1) {
            this.gonggaoList = res.data.data || [];
          } else {
            this.gonggaoList = [];
          }
        })
        .catch(() => {
          this.gonggaoList = [];
        })
        .finally(() => {
          this.gonggaoLoading = false;
        });
    },
    viewDetail(id) {
      this.detailLoading = true;
      this.dialogVisible = true;
      this.detailData = {};
      
      this.$http.post("/apisub.php?act=gonggao_detail", { id: id })
        .then(res => {
          if(res.data.code === 1) {
            this.detailData = res.data.data || {};
          } else {
            this.$message.error(res.data.msg || '获取公告详情失败');
          }
        })
        .catch(() => {
          this.$message.error('网络请求失败');
        })
        .finally(() => {
          this.detailLoading = false;
        });
    }
  }
})
</script>

<style>
.notice-section {
  background: #fff;
  border-radius: 8px;
  box-shadow: 0 2px 12px 0 rgba(0,0,0,0.05);
  overflow: hidden;
  margin-top: 0;
}
.notice-header {
  background: #f5f7fa;
  padding: 0 16px;
  border-bottom: 1px solid #e4e7ed;
  height: 44px;
  display: flex;
  align-items: center;
  justify-content: space-between;
}
.notice-title {
  font-size: 18px;
  font-weight: bold;
  color: #409EFF;
}
.notice-body {
  background: #fff;
  padding: 10px 16px 0 16px;
  min-height: 80px;
}
.gonggao-card {
  margin-bottom: 18px;
  transition: box-shadow 0.2s;
  cursor: pointer;
}
.gonggao-header {
  display: flex;
  align-items: center;
  margin-bottom: 8px;
}
.zhiding-tag {
  color: #f56c6c;
  font-weight: bold;
  margin-right: 8px;
}
.gonggao-title {
  font-size: 16px;
  font-weight: 500;
  color: #333;
}
.gonggao-time {
  color: #909399;
  font-size: 13px;
  margin-top: 4px;
}
/* 公告详情样式 */
.gonggao-detail-dialog .el-dialog__header {
  background: #409EFF;
  padding: 15px 20px;
}

.gonggao-detail-dialog .el-dialog__title {
  color: #fff;
  font-weight: bold;
  font-size: 18px;
}

.gonggao-detail-dialog .el-dialog__headerbtn .el-dialog__close {
  color: #fff;
}

.gonggao-detail-dialog .el-dialog__body {
  padding: 25px;
}

.gonggao-detail-dialog .el-dialog__footer {
  padding: 10px 20px 20px;
  text-align: center;
}

.gonggao-detail-header {
  margin-bottom: 20px;
  padding-bottom: 15px;
  border-bottom: 1px solid #ebeef5;
}

.gonggao-detail-title-container {
  display: flex;
  align-items: center;
  margin-bottom: 10px;
}

.gonggao-detail-title {
  font-size: 18px;
  font-weight: bold;
  color: #303133;
}

.gonggao-detail-info {
  color: #909399;
  font-size: 14px;
  display: flex;
  justify-content: space-between;
}

.gonggao-detail-info span {
  display: flex;
  align-items: center;
}

.gonggao-detail-info i {
  margin-right: 5px;
}

.gonggao-detail-content {
  font-size: 15px;
  line-height: 1.8;
  color: #606266;
  white-space: pre-wrap;
  word-break: break-all;
  padding: 10px;
  background: #f9f9f9;
  border-radius: 4px;
  min-height: 150px;
}
</style>
<?php require_once("footer.php");?>

