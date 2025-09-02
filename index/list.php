<?php
$mod='blank';
$title='订单列表';
require_once('head.php');
?>

<div class="app-content-body" id="app">
  <el-container>
    <el-main>
      <el-card class="box-card" shadow="hover">
        <div slot="header" class="clearfix">
          <span>订单列表</span>
        </div>
            <!-- 搜索区域 -->
            <div class="search-bar">
              <el-form :model="cx" size="small">
                <!-- 常用搜索条件 -->
                <el-row :gutter="10">
                  <el-col :xs="24" :sm="12" :md="8" :lg="6">
                    <el-form-item>
                      <el-input v-model="cx.kcname" placeholder="课程名称" prefix-icon="el-icon-reading"></el-input>
                    </el-form-item>
                  </el-col>
                  
                  <el-col :xs="24" :sm="12" :md="8" :lg="6">
                    <el-form-item>
                      <el-input v-model="cx.qq" placeholder="下单账号" prefix-icon="el-icon-user"></el-input>
                    </el-form-item>
                  </el-col>

                  <el-col :xs="24" :sm="12" :md="8" :lg="6">
                    <el-form-item>
                      <el-select v-model="cx.status_text" filterable placeholder="订单状态" style="width: 100%">
                        <el-option label="全部状态" value=""></el-option>
                        <el-option-group label="进行中">
                          <el-option label="待处理" value="待处理"></el-option>
                          <el-option label="已提交" value="已提交"></el-option>
                          <el-option label="进行中" value="进行中"></el-option>
                          <el-option label="队列中" value="队列中"></el-option>
                          <el-option label="考试中" value="考试中"></el-option>
                        </el-option-group>
                        <el-option-group label="已完成">
                          <el-option label="已完成" value="已完成"></el-option>
                          <el-option label="已取消" value="已取消"></el-option>
                          <el-option label="已退款" value="已退款"></el-option>
                        </el-option-group>
                        <el-option-group label="异常状态">
                          <el-option label="待重刷" value="待重刷"></el-option>
                          <el-option label="补刷中" value="补刷中"></el-option>
                          <el-option label="异常" value="异常"></el-option>
                        </el-option-group>
                      </el-select>
                    </el-form-item>
                  </el-col>

                  <el-col :xs="24" :sm="12" :md="8" :lg="6">
                    <el-form-item>
                      <el-button-group style="width: 100%">
                        <el-button type="primary" icon="el-icon-search" @click="get(1)" style="width: 50%">查询</el-button>
                        <el-button type="info" icon="el-icon-refresh-left" @click="resetSearch" style="width: 50%">重置</el-button>
                      </el-button-group>
                    </el-form-item>
                  </el-col>
                </el-row>

                <!-- 高级搜索折叠面板 -->
                <el-collapse v-model="activeCollapse">
                  <el-collapse-item title="高级搜索" name="advanced">
                    <el-row :gutter="10">
                      <el-col :xs="24" :sm="12" :md="8" :lg="6">
                        <el-form-item label="商品分类">
                          <el-select v-model="cx.cid" filterable placeholder="选择分类" style="width: 100%">
                            <el-option label="全部分类" value=""></el-option>
                            <?php
                              $a=$DB->query("select * from qingka_wangke_class where status=1 ");
                              while($row=$DB->fetch($a)){
                                echo '<el-option label="'.$row['name'].'" value="'.$row['cid'].'"></el-option>';
                              }
                            ?>
                          </el-select>
                        </el-form-item>
                      </el-col>

                      <el-col :xs="24" :sm="12" :md="8" :lg="6">
                        <el-form-item label="订单ID">
                          <el-input v-model="cx.oid" placeholder="订单ID"></el-input>
                        </el-form-item>
                      </el-col>

                      <template v-if="row.uid==1">
                        <el-col :xs="24" :sm="12" :md="8" :lg="6">
                          <el-form-item label="处理状态">
                            <el-select v-model="cx.dock" filterable placeholder="处理状态" style="width: 100%">
                              <el-option label="全部状态" value=""></el-option>
                              <el-option label="待处理" value="0"></el-option>
                              <el-option label="处理成功" value="1"></el-option>
                              <el-option label="处理失败" value="2"></el-option>
                              <el-option label="重复下单" value="3"></el-option>
                              <el-option label="已取消" value="4"></el-option>
                              <el-option label="我的" value="99"></el-option>
                            </el-select>
                          </el-form-item>
                        </el-col>

                        <el-col :xs="24" :sm="12" :md="8" :lg="6">
                          <el-form-item label="用户UID">
                            <el-input v-model="cx.uid" placeholder="用户UID"></el-input>
                          </el-form-item>
                        </el-col>
                      </template>

                    </el-row>
                  </el-collapse-item>
                </el-collapse>
              </el-form>
            </div>

            <!-- 批量操作按钮组和管理员操作按钮 -->
            <div class="batch-actions">
              <el-row :gutter="10">
                <el-col :xs="24" :sm="24" :md="24" :lg="24">
                  <div class="button-wrapper">
                    <el-button size="small" type="primary" @click="selectAll">全选</el-button>
                    <el-button size="small" type="warning" @click="pltb(sex)" :disabled="!sex.length">批量同步</el-button>
                    <el-button size="small" type="success" @click="plbs(sex)" :disabled="!sex.length">批量补刷</el-button>
                  
                    <!-- 管理员操作按钮 -->
                    <template v-if="row.uid==1">
                      <el-button size="small" type="danger" @click="plduijie(sex)" :disabled="!sex.length">批量对接</el-button>
                      <el-button size="small" type="danger" @click="sc(sex)" :disabled="!sex.length">批量删除</el-button>
                      <el-button size="small" type="primary" @click="showStatusDialog" :disabled="!sex.length">修改订单状态</el-button>
                      <el-button size="small" type="primary" @click="showDockDialog" :disabled="!sex.length">修改对接状态</el-button>
                    </template>
                  </div>
                </el-col>
              </el-row>
            </div>

            <!-- 订单表格 -->
            <el-table
              ref="table"
              :data="row.data"
              style="width: 100%"
              v-loading="loading"
              :header-cell-style="{
                background: '#f5f7fa',
                color: '#606266',
                fontWeight: 500,
                fontSize: '13px',
                height: '45px',
                padding: '0',
                borderBottom: '1px solid #EBEEF5'
              }"
              :cell-style="{
                fontSize: '13px',
                padding: '8px 0'
              }"
              border
              stripe
              @selection-change="handleSelectionChange">
              <el-table-column type="selection" width="45" fixed="left"></el-table-column>
              
              <el-table-column label="操作" width="130" fixed="left">
                <template slot-scope="scope">
                  <el-button 
                    size="mini" 
                    type="primary" 
                    @click="ddinfo(scope.row)">
                    详情
                  </el-button>
                  <el-button 
                    size="mini" 
                    type="success" 
                    @click="up(scope.row.oid)">
                    同步
                  </el-button>
                  <!--<el-button -->
                  <!--  size="mini" -->
                  <!--  type="warning" -->
                  <!--  @click="bs(scope.row.oid)">-->
                  <!--  补刷-->
                  <!--</el-button>-->
                </template>
              </el-table-column>

              <el-table-column
                label="平台"
                min-width="150"
                show-overflow-tooltip>
                <template slot-scope="scope">
                  <div class="platform-cell">
                    <span>{{scope.row.ptname}}</span>
                  </div>
                </template>
              </el-table-column>

                <el-table-column
                  label="账号信息"
                  min-width="180"
                  show-overflow-tooltip>
                  <template slot-scope="scope">
                    {{scope.row.school !== '自动识别' ? scope.row.school + ' ' : ''}}{{scope.row.user}} {{scope.row.pass}}
                  </template>
                </el-table-column>

              <el-table-column
                label="课程名称"
                prop="kcname"
                min-width="200"
                show-overflow-tooltip>
              </el-table-column>

              <el-table-column
                label="任务状态"
                width="100">
                <template slot-scope="scope">
                  <el-tag size="small" :type="getStatusType(scope.row.status)">{{scope.row.status}}</el-tag>
                </template>
              </el-table-column>

              <el-table-column
                label="商品金额"
                prop="fees"
                width="100"
               >
                <template slot-scope="scope">
                  <span class="amount">¥{{scope.row.fees}}</span>
                </template>
              </el-table-column>

              <el-table-column
                label="进度"
                width="180">
                <template slot-scope="scope">
                  <div class="progress-cell">
                    <el-progress 
                      :percentage="getProgressPercentage(scope.row.process)" 
                      :format="format"
                      :status="scope.row.status === '异常' ? 'exception' : ''">
                    </el-progress>
                  </div>
                </template>
              </el-table-column>

              <el-table-column
                label="备注"
                prop="remarks"
                min-width="120"
                show-overflow-tooltip>
              </el-table-column>

              <el-table-column
                label="提交时间"
                prop="addtime"
                width="160">
              </el-table-column>

              <el-table-column
                label="处理状态"
                width="100"
                v-if="row.uid==1">
                <template slot-scope="scope">
                  <el-tag 
                    size="small"
                    :type="getDockStatusType(scope.row.dockstatus)" 
                    @click="duijie(scope.row.oid)">
                    {{getDockStatusText(scope.row.dockstatus)}}
                  </el-tag>
                </template>
              </el-table-column>

              <el-table-column
                label="UID"
                prop="uid"
                width="80"
                v-if="row.uid==1">
              </el-table-column>
            </el-table>

            <!-- 分页器 -->
            <div class="pagination-container">
              <div class="pagination-info">
                  共 {{row.total}} 条记录
              </div>
              <el-pagination
                  @size-change="handleSizeChange"
                  @current-change="handleCurrentChange"
                  :current-page="currentPage"
                  :page-size="Number(cx.pagesize)"
                  :pager-count="isPhone ? 5 : 7"
                  :small="isPhone"
                  layout="prev, pager, next, jumper"
                  :total="Number(row.total)">
              </el-pagination>
            </div>
      </el-card>
    </el-main>
  </el-container>

  <!-- 订单详情弹窗 -->
  <el-dialog 
    title="订单详情" 
    :visible.sync="dialogVisible" 
    :width="isPhone ? '90%' : '500px'"
    :close-on-click-modal="false"
    :destroy-on-close="true"
    custom-class="order-detail-dialog">
    <div class="order-detail" v-if="ddinfo3.info">
      <!-- 单个卡片包含所有信息 -->
      <div class="detail-card">
        <div class="detail-content">
          <div class="detail-item">
            <div class="item-label">课程名称</div>
            <div class="item-value">{{ddinfo3.info.kcname}}</div>
          </div>
          <div class="detail-item">
            <div class="item-label">账号</div>
            <div class="item-value">{{ddinfo3.info.user}}</div>
          </div>
          <div class="detail-item">
            <div class="item-label">密码</div>
            <div class="item-value">{{ddinfo3.info.pass}}</div>
          </div>
          <div class="detail-item">
            <div class="item-label">订单状态</div>
            <div class="item-value">
              <el-tag :type="getStatusType(ddinfo3.info.status)" size="small">
                {{ddinfo3.info.status}}
              </el-tag>
            </div>
          </div>
          <div class="detail-item">
            <div class="item-label">进度</div>
            <div class="item-value" style="flex: 1;">
              <el-progress 
                :percentage="parseFloat(ddinfo3.info.process)" 
                :format="format"
                :status="ddinfo3.info.status === '异常' ? 'exception' : ''">
              </el-progress>
            </div>
          </div>
        </div>
      </div>

      <!-- 操作按钮区域 -->
      <div class="detail-actions">
        <!--<el-button -->
        <!--  size="mini" -->
        <!--  type="primary" -->
        <!--  @click="up(ddinfo3.info.oid)">-->
        <!--  <i class="el-icon-refresh"></i> 更新-->
        <!--</el-button>-->
        <el-button 
          size="mini" 
          type="warning" 
          @click="bs(ddinfo3.info.oid)">
          <i class="el-icon-refresh-right"></i> 补刷
        </el-button>
        <el-button 
          size="mini" 
          type="danger" 
          @click="zt(ddinfo3.info.oid)"
          :disabled="ddinfo3.info.status === '已停止'">
          <i class="el-icon-video-pause"></i> 暂停
        </el-button>
        <el-button 
          size="mini" 
          type="success" 
          @click="ms(ddinfo3.info.oid)"
          :disabled="ddinfo3.info.status === '已完成' || ddinfo3.info.status === '已退款' || ddinfo3.info.dockstatus === '99'">
          <i class="el-icon-video-play"></i> 转秒
        </el-button>
         <el-button 
          size="mini" 
          type="success" 
          @click="xgmm(ddinfo3.info.oid)"
          :disabled="ddinfo3.info.status === '已完成' || ddinfo3.info.status === '已退款' || ddinfo3.info.dockstatus === '99'">
          <i class="el-icon-video-play"></i> 改密
        </el-button>
      </div>
    </div>
    <div slot="footer" class="dialog-footer">
      <el-button size="small" @click="dialogVisible = false">关 闭</el-button>
    </div>
  </el-dialog>

  <!-- 任务状态选择弹框 -->
  <el-dialog
    title="选择任务状态"
    :visible.sync="statusDialogVisible"
    width="300px"
    :close-on-click-modal="false">
    <div class="status-options">
      <el-button v-for="status in statusOptions" 
        :key="status"
        type="primary"
        plain
        size="medium"
        style="margin: 5px; width: calc(50% - 10px);"
        @click="handleStatusSelect(status)">
        {{ status }}
      </el-button>
    </div>
  </el-dialog>

  <!-- 处理状态选择弹框 -->
  <el-dialog
    title="选择处理状态"
    :visible.sync="dockDialogVisible"
    width="300px"
    :close-on-click-modal="false">
    <div class="status-options">
      <el-button v-for="(label, value) in dockOptions" 
        :key="value"
        type="primary"
        plain
        size="medium"
        style="margin: 5px; width: calc(50% - 10px);"
        @click="handleDockSelect(value)">
        {{ label }}
      </el-button>
    </div>
  </el-dialog>
</div>

<script>
new Vue({
  el: '.app-content-body',
  data() {
    return {
      loading: false,
      currentPage: 1,
      dialogVisible: false,
      showAdvanced: false,
      row: {
        data: [],
        total: 0,
        uid: ''
      },
      cx: {
        cid: '',
        status_text: '',
        dock: '',
        pagesize: '10',
        oid: '',
        qq: '',
        kcname: '',
        uid: ''
      },
      sex: [],
      ddinfo3: {
        info: null
      },
      isPhone: false,
      statusDialogVisible: false,
      dockDialogVisible: false,
      statusOptions: ['待处理', '已完成', '已考试', '进行中', '队列中', '异常', '已取消'],
      dockOptions: {
        '0': '待处理',
        '1': '处理成功',
        '2': '处理失败',
        '3': '重复下单',
        '4': '已取消',
        '99': '自营订单'
      },
      activeCollapse: []
    }
  },
  created() {
    this.checkDevice();
    window.addEventListener('resize', this.checkDevice);
    this.get(1)
  },
  methods: {
    // 添加设备检测方法
    checkDevice() {
      let check = false;
      (function(a){if(/(android|bb\d+|meego).+mobile|avantgo|bada\/|blackberry|blazer|compal|elaine|fennec|hiptop|iemobile|ip(hone|od)|iris|kindle|lge |maemo|midp|mmp|mobile.+firefox|netfront|opera m(ob|in)i|palm( os)?|phone|p(ixi|re)\/|plucker|pocket|psp|series(4|6)0|symbian|treo|up\.(browser|link)|vodafone|wap|windows ce|xda|xiino/i.test(a)||/1207|6310|6590|3gso|4thp|50[1-6]i|770s|802s|a wa|abac|ac(er|oo|s\-)|ai(ko|rn)|al(av|ca|co)|amoi|an(ex|ny|yw)|aptu|ar(ch|go)|as(te|us)|attw|au(di|\-m|r |s )|avan|be(ck|ll|nq)|bi(lb|rd)|bl(ac|az)|br(e|v)w|bumb|bw\-(n|u)|c55\/|capi|ccwa|cdm\-|cell|chtm|cldc|cmd\-|co(mp|nd)|craw|da(it|ll|ng)|dbte|dc\-s|devi|dica|dmob|do(c|p)o|ds(12|\-d)|el(49|ai)|em(l2|ul)|er(ic|k0)|esl8|ez([4-7]0|os|wa|ze)|fetc|fly(\-|_)|g1 u|g560|gene|gf\-5|g\-mo|go(\.w|od)|gr(ad|un)|haie|hcit|hd\-(m|p|t)|hei\-|hi(pt|ta)|hp( i|ip)|hs\-c|ht(c(\-| |_|a|g|p|s|t)|tp)|hu(aw|tc)|i\-(20|go|ma)|i230|iac( |\-|\/)|ibro|idea|ig01|ikom|im1k|inno|ipaq|iris|ja(t|v)a|jbro|jemu|jigs|kddi|keji|kgt( |\/)|klon|kpt |kwc\-|kyo(c|k)|le(no|xi)|lg( g|\/(k|l|u)|50|54|\-[a-w])|libw|lynx|m1\-w|m3ga|m50\/|ma(te|ui|xo)|mc(01|21|ca)|m\-cr|me(rc|ri)|mi(o8|oa|ts)|mmef|mo(01|02|bi|de|do|t(\-| |o|v)|zz)|mt(50|p1|v )|mwbp|mywa|n10[0-2]|n20[2-3]|n30(0|2)|n50(0|2|5)|n7(0(0|1)|10)|ne((c|m)\-|on|tf|wf|wg|wt)|nok(6|i)|nzph|o2im|op(ti|wv)|oran|owg1|p800|pan(a|d|t)|pdxg|pg(13|\-([1-8]|c))|phil|pire|pl(ay|uc)|pn\-2|po(ck|rt|se)|prox|psio|pt\-g|qa\-a|qc(07|12|21|32|60|\-[2-7]|i\-)|qtek|r380|r600|raks|rim9|ro(ve|zo)|s55\/|sa(ge|ma|mm|ms|ny|va)|sc(01|h\-|oo|p\-)|sdk\/|se(c(\-|0|1)|47|mc|nd|ri)|sgh\-|shar|sie(\-|m)|sk\-0|sl(45|id)|sm(al|ar|b3|it|t5)|so(ft|ny)|sp(01|h\-|v\-|v )|sy(01|mb)|t2(18|50)|t6(00|10|18)|ta(gt|lk)|tcl\-|tdg\-|tel(i|m)|tim\-|t\-mo|to(pl|sh)|ts(70|m\-|m3|m5)|tx\-9|up(\.b|g1|si)|utst|v400|v750|veri|vi(rg|te)|vk(40|5[0-3]|\-v)|vm40|voda|vulc|vx(52|53|60|61|70|80|81|83|85|98)|w3c(\-| )|webc|whit|wi(g |nc|nw)|wmlb|wonu|x700|yas\-|your|zeto|zte\-/i.test(a.substr(0,4))) check = true;})(navigator.userAgent||navigator.vendor||window.opera);
      this.isPhone = check || window.innerWidth <= 768;
    },

    // 获取状态类型
    getStatusType(status) {
      const statusMap = {
        '待处理': 'warning',
        '待上号': 'warning',
        '排队中': 'warning',
        '已暂停': 'warning',
        '已完成': 'success',
        '已考试': 'success',
        '异常': 'danger',
        '失败': 'danger',
        '密码错误': 'danger',
        '已提取': 'primary',
        '已提交': 'primary',
        '进行中': 'primary',
        '上号中': 'primary',
        '考试中': 'primary',
        '队列中': 'primary',
        '待考试': 'primary',
        '正在考试': 'primary',
        '平时分': 'primary',
        '作业中': 'primary',
        '补刷中': 'info',
        '已退单': 'info'
      }
      return statusMap[status] || 'info'
    },

    // 获取处理状态类型
    getDockStatusType(status) {
      const statusMap = {
        '0': 'warning',
        '1': 'success',
        '2': 'danger',
        '3': 'info',
        '4': '',
        '99': ''
      }
      return statusMap[status] || ''
    },

    // 获取处理状态文本
    getDockStatusText(status) {
      const statusMap = {
        '0': '待处理',
        '1': '处理成功',
        '2': '处理失败',
        '3': '重复下单',
        '4': '已取消',
        '99': '自营订单'
      }
      return statusMap[status] || status
    },

    // 修改进度解析方法
    getProgressPercentage(process) {
      if (!process) return 0;
      // 移除百分号和所有空白字符
      const cleanValue = String(process).replace(/%|\s+/g, '');
      // 转换为数字
      const percentage = parseFloat(cleanValue);
      // 确保返回有效数字，如果无效则返回0
      return isNaN(percentage) ? 0 : Math.min(Math.max(percentage, 0), 100);
    },

    // 进度条格式化方法也需要修改
    format(percentage) {
      // 确保显示整数，且不会出现 NaN
      return Math.round(percentage || 0) + '%';
    },

    // 判断是否显示秒刷按钮
    canShowMsButton(info) {
      return info.cid == 355 || info.cid == 397 || info.cid == 353
    },

    // 处理选择变化
    handleSelectionChange(val) {
      this.sex = val.map(item => item.oid)
    },

    // 修改分页方法
    handleSizeChange(val) {
      this.cx.pagesize = val;
      this.get(1);
    },
    
    handleCurrentChange(val) {
      this.currentPage = val;
      this.get(val);
    },

    // 处理弹窗关闭
    handleClose(done) {
      this.ddinfo3.info = null
      done()
    },

    // 获取订单列表
    get(page) {
      this.loading = true
      this.$http.post("/apisub.php?act=orderlist", {
        cx: this.cx,
        page: page
      }).then(res => {
        if(res.data.code == 1) {
          this.row = {
            ...res.data,
            total: res.data.total
          }
          this.currentPage = page
        } else {
          this.$message.error(res.data.msg)
        }
      }).finally(() => {
        this.loading = false
      })
    },

    // 更新订单
    up(oid) {
      this.$message({
        message: '正在同步....',
        type: 'info'
      })

      this.$http.get("/apisub.php?act=uporder&oid=" + oid).then(res => {
        if(res.data.code == 1) {
          this.get(this.currentPage)
          this.$message.success(res.data.msg)
          
          // 更新详情数据
          if(this.ddinfo3.info && this.ddinfo3.info.oid == oid) {
            const updatedOrder = this.row.data.find(item => item.oid == oid)
            if(updatedOrder) {
              this.ddinfo3.info = updatedOrder
            }
          }
        } else {
          this.$message.error(res.data.msg)
        }
      }).finally(() => {
      })
    },

    // 补刷订单
    bs(oid) {
      this.$confirm('建议用于漏看或进度重置情况，是否补刷？', '提示', {
        confirmButtonText: '确定',
        cancelButtonText: '取消',
        type: 'warning'
      }).then(() => {
        this.dialogVisible=false;   
        this.$http.get("/apisub.php?act=bs&oid=" + oid).then(res => {
          if(res.data.code == 1) {
            this.get(this.currentPage)
            this.$message.success(res.data.msg)
          } else {
            this.$message.error(res.data.msg)
          }
        }).finally(() => {
        })
      })
    },

    // 取消订单
    quxiao(oid) {
      this.$confirm('取消订单后将无法退款，是否继续？', '提示', {
        confirmButtonText: '确定',
        cancelButtonText: '取消',
        type: 'warning'
      }).then(() => {
        this.dialogVisible=false;   
        this.$http.get("/apisub.php?act=qx_order&oid=" + oid).then(res => {
          if(res.data.code == 1) {
            this.get(this.currentPage)
            this.$message.success(res.data.msg)
            if(this.dialogVisible) {
              this.dialogVisible = false
            }
          } else {
            this.$message.error(res.data.msg)
          }
        }).finally(() => {
        })
      })
    },

    // 订单详情
    ddinfo(row) {
      this.ddinfo3.info = row
      this.dialogVisible = true
    },
    // 修改密码
    xgmm(oid) {
      this.$prompt('请输入新密码', '修改密码', {
        confirmButtonText: '确定',
        cancelButtonText: '取消',
        inputPattern: /.+/,
        inputErrorMessage: '密码不能为空'
      }).then(({ value }) => {
        this.loading = true
        this.$http.get("/apisub.php?act=xgmm&oid=" + oid, {
          params: { xgmm: value }
        }).then(res => {
          if(res.data.code == 1) {
            this.get(this.currentPage)
            this.$message.success(res.data.msg)
          } else {
            this.$message.error(res.data.msg)
          }
        }).finally(() => {
          this.loading = false
        })
      })
    },

    // 暂停任务
    zt(oid) {
      this.$confirm('确定要暂停该订单吗？暂停后需要手动补刷才能继续。', '提示', {
        confirmButtonText: '确定',
        cancelButtonText: '取消',
        type: 'warning'
      }).then(() => {
        this.loading = true
        this.$message({
          message: '正在暂停中....',
          type: 'info'
        })

        this.$http.get("/apisub.php?act=zt&oid=" + oid).then(res => {
          if(res.data.code == 1) {
            this.get(this.currentPage)
            this.$message.success(res.data.msg)
            
            // 更新详情数据
            if(this.ddinfo3.info && this.ddinfo3.info.oid == oid) {
              const updatedOrder = this.row.data.find(item => item.oid == oid)
              if(updatedOrder) {
                this.ddinfo3.info = updatedOrder
              }
            }
          } else {
            this.$message.error(res.data.msg)
          }
        }).finally(() => {
          this.loading = false
        })
      }).catch(() => {
        // 取消操作时不做任何处理
      })
    },

    // 批量操作相关方法
    selectAll() {
      this.$refs.table.toggleAllSelection()
    },

    pltb(sex) {
      if(!sex.length) {
        this.$message.warning('请先选择订单！')
        return
      }
      this.$confirm('确认批量同步选中的订单？', '提示', {
        confirmButtonText: '确认',
        cancelButtonText: '取消',
        type: 'warning'
      }).then(() => {
        this.loading = true
        this.$http.post("/apisub.php?act=pltb", { sex }).then(res => {
          if(res.data.code == 1) {
            this.$refs.table.clearSelection()
            this.get(this.currentPage)
            this.$message.success(res.data.msg)
          } else {
            this.$message.error(res.data.msg)
          }
        }).finally(() => {
          this.loading = false
        })
      })
    },

    plbs(sex) {
      if(!sex.length) {
        this.$message.warning('请先选择订单！')
        return
      }
      this.$confirm('确认批量不刷选中的订单', '提示', {
        confirmButtonText: '确认',
        cancelButtonText: '取消',
        type: 'warning'
      }).then(() => {
        this.loading = true
        this.$http.post("/apisub.php?act=plbs", { sex }).then(res => {
          if(res.data.code == 1) {
            this.$refs.table.clearSelection()
            this.get(this.currentPage)
            this.$message.success(res.data.msg)
          } else {
            this.$message.error(res.data.msg)
          }
        }).finally(() => {
          this.loading = false
        })
      })
    },

    // 管理员操作方法
    status_text(status) {
      if(!this.sex.length) {
        this.$message.warning('请先选择订单！')
        return
      }

      this.$confirm(`确定要将所选订单状态修改为 ${status} 吗？`, '提示', {
        confirmButtonText: '确定',
        cancelButtonText: '取消',
        type: 'warning'
      }).then(() => {
        this.loading = true
        this.$http.post("/apisub.php?act=status_order", {
          a: status,
          sex: this.sex,
          type: 1
        }).then(res => {
          if(res.data.code == 1) {
            this.$refs.table.clearSelection()
            this.get(this.currentPage)
            this.$message.success(res.data.msg)
          } else {
            this.$message.error(res.data.msg)
          }
        }).finally(() => {
          this.loading = false
        })
      })
    },

    dock(status) {
      if(!this.sex.length) {
        this.$message.warning('请先选择订单！')
        return
      }

      this.$confirm(`确定要将所选订单处理状态修改为 ${this.getDockStatusText(status)} 吗？`, '提示', {
        confirmButtonText: '确定',
        cancelButtonText: '取消',
        type: 'warning'
      }).then(() => {
        this.loading = true
        this.$http.post("/apisub.php?act=status_order", {
          a: status,
          sex: this.sex,
          type: 2
        }).then(res => {
          if(res.data.code == 1) {
            this.$refs.table.clearSelection()
            this.get(this.currentPage)
            this.$message.success(res.data.msg)
          } else {
            this.$message.error(res.data.msg)
          }
        }).finally(() => {
          this.loading = false
        })
      })
    },

    // 退款操作
    tk(sex) {
      if(!sex.length) {
        this.$message.warning('请先选择订单！')
        return
      }

      this.$confirm('确定要对所选订单进行退款操作吗？', '提示', {
        confirmButtonText: '确定',
        cancelButtonText: '取消',
        type: 'warning'
      }).then(() => {
        this.loading = true
        this.$http.post("/apisub.php?act=tk", { sex }).then(res => {
          if(res.data.code == 1) {
            this.$refs.table.clearSelection()
            this.get(this.currentPage)
            this.$message.success(res.data.msg)
          } else {
            this.$message.error(res.data.msg)
          }
        }).finally(() => {
          this.loading = false
        })
      })
    },

    // 删除操作
    sc(sex) {
      if(!sex.length) {
        this.$message.warning('请先选择订单！')
        return
      }

      this.$confirm('确定要删除所选订单吗？此操作不可恢复！', '警告', {
        confirmButtonText: '确定删除',
        cancelButtonText: '取消',
        type: 'error'
      }).then(() => {
        this.loading = true
        this.$http.post("/apisub.php?act=sc", { sex }).then(res => {
          if(res.data.code == 1) {
            this.$refs.table.clearSelection()
            this.get(this.currentPage)
            this.$message.success(res.data.msg)
          } else {
            this.$message.error(res.data.msg)
          }
        }).finally(() => {
          this.loading = false
        })
      })
    },

    // 添加重置搜索方法
    resetSearch() {
      this.cx = {
        cid: '',
        status_text: '',
        dock: '',
        pagesize: '10',
        oid: '',
        qq: '',
        kcname: '',
        uid: ''
      }
      this.get(1)
    },

    // 批量对接
    plduijie(sex) {
      if(!sex.length) {
        this.$message.warning('请先选择订单');
        return;
      }
      
      this.$confirm('确定要对接选中的订单吗?', '提示', {
        confirmButtonText: '确定',
        cancelButtonText: '取消',
        type: 'warning'
      }).then(() => {
        let promises = sex.map(oid => {
          return this.$http.get("/apisub.php?act=duijie&oid=" + oid);
        });
        
        Promise.all(promises).then(responses => {
          let success = 0;
          let fail = 0;
          let errors = [];
          
          responses.forEach((res, index) => {
            if(res.data.code == 1) {
              success++;
            } else {
              fail++;
              errors.push(`订单${sex[index]}: ${res.data.msg}`);
            }
          });
          
          let message = `成功对接${success}个订单`;
          if(fail > 0) {
            message += `，失败${fail}个\n${errors.join('\n')}`;
          }
          
          this.$message({
            type: success > 0 ? 'success' : 'error',
            message: message
          });
          
          // 刷新订单列表
          this.get(this.currentPage);
        });
      }).catch(() => {});
    },

    // 转秒操作
    ms(oid) {
      this.$confirm('确定要转秒选中的订单吗？', '提示', {
        confirmButtonText: '确定',
        cancelButtonText: '取消',
        type: 'warning'
      }).then(() => {
        this.loading = true
        this.$http.get("/apisub.php?act=ms_order&oid=" + oid).then(res => {
          if(res.data.code == 1) {
            this.get(this.currentPage)
            this.ddinfo3.info = res.data.data
            this.$message.success(res.data.msg)
          } else {
            this.$message.error(res.data.msg)
          }
        }).finally(() => {
          this.loading = false
        })
      }).catch(() => {
        // 取消操作时不做任何处理
      })
    },

    // 显示任务状态弹框
    showStatusDialog() {
      if(!this.sex.length) {
        this.$message.warning('请先选择订单！')
        return
      }
      this.statusDialogVisible = true
    },

    // 显示处理状态弹框
    showDockDialog() {
      if(!this.sex.length) {
        this.$message.warning('请先选择订单！')
        return
      }
      this.dockDialogVisible = true
    },

    // 处理任务状态选择
    handleStatusSelect(status) {
      this.statusDialogVisible = false
      this.status_text(status)
    },

    // 处理处理状态选择
    handleDockSelect(status) {
      this.dockDialogVisible = false
      this.dock(status)
    }
  },
  beforeDestroy() {
    window.removeEventListener('resize', this.checkDevice);
  }
})
</script>

<style>
/* 卡片内容样式 */
.box-card {
  margin-bottom: 20px;
}

.box-card .el-tabs__content {
  padding: 15px 0;
}

/* 搜索栏样式 */
.search-bar {
  background: #fff;
  padding: 15px 0;
}

/* 管理员操作区样式 */
.admin-actions {
  margin-bottom: 20px;
  padding: 10px 0;
}

.admin-actions .el-dropdown {
  width: 100%;
}

.admin-actions .el-button {
  width: 100%;
  display: flex;
  justify-content: space-between;
  align-items: center;
}


.action-row {
  display: flex;
  gap: 8px;
  align-items: center;
}

/* 移动端适配 */
@media screen and (max-width: 768px) {
  .table-header {
    flex-direction: column;
    align-items: flex-start;
    gap: 10px;
  }
  
  .table-actions {
    width: 100%;
  }
  
  .action-row {
    flex-wrap: wrap;
  }
  
  .el-button {
    margin: 4px !important;
  }
}

.amount {
  color: #F56C6C;
  font-weight: 500;
}

/* 调整表格操作列按钮样式 */
.el-table .el-button--mini {
  padding: 4px 8px;
  font-size: 12px;
}

.progress-cell {
  display: flex;
  flex-direction: column;
  gap: 5px;
}

.progress-text {
  font-size: 13px;
  color: #606266;
}

.el-progress--line {
  margin-bottom: 0;
}

/* 订单详情弹窗样式 */
.order-detail-dialog {
  border-radius: 8px;
}

.order-detail-dialog .el-dialog__body {
  padding: 20px;
  min-height: 200px;
}

.order-detail {
  padding: 0;
  min-height: 150px;
}

.detail-card {
  background: #fff;
  border-radius: 4px;
  margin-bottom: 15px;
  border: 1px solid #EBEEF5;
  min-height: 120px;
  transition: all 0.3s ease;
}

.detail-content {
  padding: 15px;
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.detail-item {
  display: flex;
  align-items: center;
  margin-bottom: 0;
}

.item-label {
  color: #909399;
  font-size: 13px;
  width: 60px;
  flex-shrink: 0;
}

.item-value {
  color: #303133;
  font-size: 13px;
  flex: 1;
}

.detail-actions {
  display: flex;
  gap: 8px;
  justify-content: center;
  margin-top: 15px;
  flex-wrap: wrap;
}

.detail-actions .el-button {
  margin: 0;
}

/* 移动端适配 */
@media screen and (max-width: 768px) {
  .order-detail-dialog {
    width: 90% !important;
    margin: 0 auto;
  }
  
  .order-detail-dialog .el-dialog__body {
    padding: 15px;
  }
  
  .detail-content {
    gap: 10px;
  }
}

/* 批量操作按钮组样式 */
.batch-actions {
  margin-bottom: 20px;
  padding: 10px 0;
}

.button-wrapper {
  display: flex;
  gap: 10px;
  flex-wrap: wrap;
}

.button-wrapper .el-button {
  padding: 7px 15px;
}

/* 移动端适配 */
@media screen and (max-width: 768px) {
  .button-wrapper {
    display: grid;
    grid-template-columns: repeat(3, 1fr); /* 改为3列 */
    gap: 6px;
    padding: 0 5px;
  }
  
  .button-wrapper .el-button {
    width: 100%;
    margin: 0;
    height: 32px;
    padding: 0 8px; /* 减小内边距 */
    font-size: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
  }

  /* 按钮图标和文字的间距 */
  .button-wrapper .el-button [class^="el-icon-"] {
    margin-right: 3px;
  }
}

/* 超小屏幕适配 (小于375px) */
@media screen and (max-width: 375px) {
  .button-wrapper {
    grid-template-columns: repeat(2, 1fr); /* 在超小屏幕上改回2列 */
  }
}

/* 管理员操作区样式 */
.admin-actions {
  margin-bottom: 20px;
  padding: 10px 0;
}

.admin-actions .el-dropdown {
  width: 100%;
}

.admin-actions .el-button {
  width: 100%;
  display: flex;
  justify-content: space-between;
  align-items: center;
}

/* 移动端适配 */
@media screen and (max-width: 768px) {
  .admin-actions .el-col {
    margin-bottom: 10px;
  }
  
  .admin-actions .el-col:last-child {
    margin-bottom: 0;
  }
}

.status-options {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  padding: 10px;
}

/* 弹框内按钮悬停效果 */
.status-options .el-button:hover {
  transform: translateY(-2px);
  transition: all 0.3s;
}

/* 移动端适配 */
@media screen and (max-width: 768px) {
  .status-options .el-button {
    width: 100% !important;
    margin: 5px 0 !important;
  }
}
</style>
<?php require_once('footer.php');?>