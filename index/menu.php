<?php
$mod='blank';
$title='菜单管理';
require_once('head.php');
?>

<div id="app">
  <el-container>
    <el-main>
      <el-card class="box-card">
        <div slot="header" class="clearfix">
          <span>菜单列表</span>
          <el-button type="success" size="small" @click="handleAdd">添加菜单</el-button>
        </div>

        <el-table
          :data="tableData"
          row-key="id"
          border
          stripe
          v-loading="loading"
          :default-expand-all="false"
          :tree-props="{children: 'children'}"
          style="width: 100%"
          class="menu-table">
          <el-table-column prop="name" label="菜单名称" min-width="120">
            <template slot-scope="scope">
              <i :class="scope.row.icon"></i>
              <span style="margin-left: 10px">{{ scope.row.name }}</span>
            </template>
          </el-table-column>
          <el-table-column prop="path" label="路径" min-width="120"></el-table-column>
          <el-table-column prop="sort" label="排序" width="80"></el-table-column>
          <el-table-column prop="permission" label="权限标识" width="120">
            <template slot-scope="scope">
              <el-tag :type="scope.row.permission === 'admin' ? 'warning' : 'success'">
                {{scope.row.permission === 'admin' ? '管理员' : '所有人'}}
              </el-tag>
            </template>
          </el-table-column>
          <el-table-column label="状态" width="80">
            <template slot-scope="scope">
              <el-switch
                v-model="scope.row.status"
                :active-value="1"
                :inactive-value="0"
                @change="handleStatusChange(scope.row)"
                :loading="scope.row.statusLoading">
              </el-switch>
            </template>
          </el-table-column>
          <el-table-column label="操作" width="200" fixed="right">
            <template slot-scope="scope">
              <el-button-group>
                <el-button type="primary" size="mini" @click="handleEdit(scope.row)">编辑</el-button>
                <el-button type="success" size="mini" @click="handleAdd(scope.row)">添加</el-button>
                <el-button type="danger" size="mini" @click="handleDelete(scope.row)">删除</el-button>
              </el-button-group>
            </template>
          </el-table-column>
        </el-table>

        <!-- 添加/编辑菜单弹窗 -->
        <el-dialog 
          :title="dialogTitle" 
          :visible.sync="dialogVisible" 
          width="500px" 
          :close-on-click-modal="false"
          @close="resetForm">
          <el-form :model="form" :rules="rules" ref="form" label-width="100px" size="small">
            <el-form-item label="上级菜单">
              <el-cascader
                v-model="form.parent_id"
                :options="menuOptions"
                :props="{ 
                  checkStrictly: true,
                  value: 'id',
                  label: 'name',
                  emitPath: false
                }"
                clearable
                placeholder="顶级菜单">
              </el-cascader>
            </el-form-item>
            <el-form-item label="菜单名称" prop="name">
              <el-input v-model="form.name"></el-input>
            </el-form-item>
            <el-form-item label="图标" prop="icon">
              <el-input v-model="form.icon">
                <el-button slot="append" icon="el-icon-view" @click="showIconSelect">
                  选择图标
                </el-button>
              </el-input>
            </el-form-item>
            <el-form-item label="路径" prop="path">
              <el-input v-model="form.path" placeholder="例如：menu.php"></el-input>
            </el-form-item>
            <el-form-item label="排序" prop="sort">
              <el-input-number v-model="form.sort" :min="0" :max="999"></el-input-number>
            </el-form-item>
            <el-form-item label="权限标识">
              <el-select v-model="form.permission" placeholder="请选择权限">
                <el-option label="所有人" value=""></el-option>
                <el-option label="管理员" value="admin"></el-option>
              </el-select>
            </el-form-item>
            <el-form-item label="状态">
              <el-switch v-model="form.status" :active-value="1" :inactive-value="0">
              </el-switch>
            </el-form-item>
          </el-form>
          <div slot="footer">
            <el-button @click="dialogVisible = false">取 消</el-button>
            <el-button type="primary" @click="submitForm" :loading="submitLoading">确 定</el-button>
          </div>
        </el-dialog>

        <!-- 图标选择器弹窗 -->
        <el-dialog 
          title="选择图标" 
          :visible.sync="iconDialogVisible" 
          width="500px"
          :close-on-click-modal="false">
          <div class="icon-list">
            <div v-for="icon in iconList" :key="icon" class="icon-item" @click="selectIcon(icon)">
              <i :class="icon"></i>
              <span>{{icon}}</span>
            </div>
          </div>
        </el-dialog>
      </el-card>
    </el-main>
  </el-container>
</div>

<script>
new Vue({
  el: '#app',
  data() {
    return {
      loading: false,
      submitLoading: false,
      tableData: [],
      menuOptions: [],
      dialogVisible: false,
      iconDialogVisible: false,
      dialogTitle: '添加菜单',
      form: this.initFormData(),
      rules: {
        name: [
          { required: true, message: '请输入菜单名称', trigger: 'blur' },
          { min: 2, max: 20, message: '长度在 2 到 20 个字符', trigger: 'blur' }
        ],
        sort: [
          { required: true, message: '请输入排序号', trigger: 'blur' }
        ]
      },
      iconList: [
        'el-icon-s-home', 'el-icon-s-tools', 'el-icon-plus', 'el-icon-user',
        'el-icon-money', 'el-icon-s-custom', 'el-icon-connection', 'el-icon-s-platform',
        'el-icon-goods', 'el-icon-menu', 'el-icon-setting', 'el-icon-document',
        'el-icon-tickets', 'el-icon-mobile', 'el-icon-video-camera', 'el-icon-camera',
        'el-icon-monitor', 'el-icon-search', 'el-icon-share', 'el-icon-location',
        'el-icon-message', 'el-icon-bell', 'el-icon-chat-line-round', 'el-icon-time'
      ],
      tableMaxHeight: 500
    }
  },
  methods: {
    // 初始化表单数据
    initFormData() {
      return {
        id: null,
        parent_id: null,
        name: '',
        icon: '',
        path: '',
        sort: 0,
        permission: '',
        status: 1
      }
    },

    // 获取菜单列表
    getMenuList() {
        this.loading = true;
        this.$http.post('../apisub.php?act=menu_table_list').then(res => {
            if(res.data.code === 1) {
                this.tableData = res.data.data;
            } else {
                this.$message.error(res.data.msg || '获取数据失败');
            }
        }).catch(() => {
            this.$message.error('网络请求失败');
        }).finally(() => {
            this.loading = false;
        });
    },

    // 构建菜单选项
    buildMenuOptions() {
      const buildOptions = (menus) => {
        return menus.map(item => {
          const option = {
            id: item.id,
            name: item.name
          };
          if (item.children) {
            option.children = buildOptions(item.children);
          }
          return option;
        });
      };
      
      // 过滤掉当前编辑的菜单及其子菜单
      const filterMenus = (menus) => {
        return menus.filter(item => {
          if (this.form.id && item.id === this.form.id) {
            return false;
          }
          if (item.children) {
            item.children = filterMenus(item.children);
          }
          return true;
        });
      };

      // 深拷贝菜单数据，避免影响原数据
      const menuData = JSON.parse(JSON.stringify(this.tableData));
      // 当编辑时，需要过滤掉当前菜单及其子菜单，避免循环引用
      const filteredMenus = this.form.id ? filterMenus(menuData) : menuData;
      this.menuOptions = buildOptions(filteredMenus);
    },

    // 添加菜单
    handleAdd(row) {
      this.dialogTitle = '添加菜单';
      this.form = this.initFormData();
      if(row) {
        this.form.parent_id = row.id;
      }
      // 构建菜单选项
      this.buildMenuOptions();
      this.dialogVisible = true;
    },

    // 编辑菜单
    handleEdit(row) {
      this.dialogTitle = '编辑菜单';
      this.form = {...row};
      // 构建菜单选项
      this.buildMenuOptions();
      this.dialogVisible = true;
    },

    // 删除菜单
    handleDelete(row) {
      this.$confirm('确认删除该菜单吗?', '提示', {
        type: 'warning'
      }).then(() => {
        this.$http.post('../apisub.php?act=menu_del', {
          id: row.id
        }).then(res => {
          if(res.data.code === 1) {
            this.$message.success(res.data.msg);
            this.getMenuList();
          } else {
            this.$message.error(res.data.msg);
          }
        });
      }).catch(() => {});
    },

    // 修改状态
    handleStatusChange(row) {
      // 添加局部loading
      this.$set(row, 'statusLoading', true);
      
      this.$http.post('../apisub.php?act=menu_status', {
        id: row.id,
        status: row.status
      }).then(res => {
        if(res.data.code === 1) {
          this.$message.success(res.data.msg);
        } else {
          // 如果失败，回滚状态
          row.status = row.status === 1 ? 0 : 1;
          this.$message.error(res.data.msg);
        }
      }).catch(() => {
        // 发生错误时也回滚状态
        row.status = row.status === 1 ? 0 : 1;
        this.$message.error('操作失败');
      }).finally(() => {
        // 移除loading状态
        this.$set(row, 'statusLoading', false);
      });
    },

    // 显示图标选择器
    showIconSelect() {
      this.iconDialogVisible = true;
    },

    // 选择图标
    selectIcon(icon) {
      this.form.icon = icon;
      this.iconDialogVisible = false;
    },

    // 重置表单
    resetForm() {
      this.$refs.form && this.$refs.form.resetFields();
      this.form = this.initFormData();
    },

    // 提交表单
    submitForm() {
      this.$refs.form.validate(valid => {
        if(valid) {
          this.submitLoading = true;
          this.$http.post('../apisub.php?act=menu_save', this.form).then(res => {
            if(res.data.code === 1) {
              this.$message.success(res.data.msg);
              this.dialogVisible = false;
              this.getMenuList();
            } else {
              this.$message.error(res.data.msg);
            }
          }).finally(() => {
            this.submitLoading = false;
          });
        }
      });
    },

    // 调整表格高度
    handleResize() {
      this.tableMaxHeight = window.innerHeight - 280;
    },
  },
  mounted() {
    this.getMenuList();
    this.handleResize();
    window.addEventListener('resize', this.handleResize);
  },
  beforeDestroy() {
    window.removeEventListener('resize', this.handleResize);
  }
});
</script>
<?php
require_once('foot.php');
?>
<style>
/* 移动端适配 */
@media screen and (max-width: 768px) {
  /* 表格容器允许横向滚动 */
  .menu-table {
    width: 100%;
    overflow-x: auto;
  }
  
  /* 确保表格内容不会被压缩 */
  .menu-table .el-table__body {
    min-width: 800px; /* 设置最小宽度确保内容完整显示 */
  }

  /* 固定操作列样式优化 */
  .menu-table .el-table__fixed-right {
    height: 100% !important;
    background: #fff;
  }

  /* 操作按钮组样式 */
  .menu-table .el-button-group {
    display: flex;
    gap: 4px;
  }

  .menu-table .el-button-group .el-button {
    margin: 0 !important;
    padding: 4px 8px;
    font-size: 12px;
  }

  /* 优化固定列的阴影效果 */
  .menu-table .el-table__fixed-right::before {
    content: '';
    position: absolute;
    left: -10px;
    top: 0;
    bottom: 0;
    width: 10px;
    background: linear-gradient(to right, rgba(255,255,255,0), rgba(255,255,255,1));
  }
}
</style> 