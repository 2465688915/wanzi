<?php
include('../confing/common.php');
if($islogin!=1){exit("<script language='javascript'>window.location.href='login';</script>");}
if($userrow['money'] < 10) {
    exit('
    <div style="text-align: center; padding: 50px; font-size: 16px; color: #666;">
        账户余额需要大于10元才能访问商城！
    </div>
    ');
}
?>
<!DOCTYPE html>
<html lang="zh">
<head>
    <meta charset="utf-8">
    <!-- 添加初始样式,防止闪烁 -->
    <style>
        html {
            visibility: hidden;
            opacity: 0;
            transition: opacity 0.3s ease;
        }
        html.ready {
            visibility: visible;
            opacity: 1;
        }
        
        /* 添加全局loading样式 */
        .page-loading {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(255, 255, 255, 0.8);
            z-index: 9999;
            display: none;
        }
        .page-loading.active {
            display: flex;
            justify-content: center;
            align-items: center;
        }
    </style>
    
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" />
    <!-- 核心CSS -->
    <link rel="stylesheet" href="../shop/static/css/element.css">
    <!-- 核心JS -->
    <script src="../shop/static/js/vue.min.js"></script>
    <script src="../shop/static/js/vue-resource.min.js"></script>
    <script src="../shop/static/js/axios.min.js"></script>
    <script src="../shop/static/js/element.js"></script>
    <!-- 添加loading元素 -->
    <div class="page-loading">
        <div class="el-loading-spinner">
            <svg class="circular" viewBox="25 25 50 50">
                <circle class="path" cx="50" cy="50" r="20" fill="none"/>
            </svg>
            <p class="el-loading-text">加载中...</p>
        </div>
    </div>

    <!-- 在所有资源加载后显示页面 -->
    <script>
        window.addEventListener('load', function() {
            document.documentElement.classList.add('ready');
        });
        
        // 添加全局loading控制函数
        window.showLoading = function() {
            document.querySelector('.page-loading').classList.add('active');
        }
        window.hideLoading = function() {
            document.querySelector('.page-loading').classList.remove('active');
        }
        
        // 修改路由变化监听逻辑
        window.addEventListener('beforeunload', function(event) {
            // 检查是否是页面刷新
            if (event.currentTarget.performance.navigation.type !== 1) {
                showLoading();
            }
        });
    </script>

<style>


/* 调整选择器样式 */
.el-pagination .el-select .el-input {
    width: 110px;
}

/* 确保页码按钮显示正常 */
.el-pagination .el-pager li {
    min-width: 30px;
}

/* 其他公共样式 */
.el-main {
    background: #f0f2f5;
}

.box-card {
    margin-bottom: 20px;
}



.el-card__header {
    padding: 15px 20px;
    border-bottom: 1px solid #ebeef5;
    box-sizing: border-box;
}

.el-card__header .el-button {
    float: right;
    margin-top: -5px;
}

.el-table {
    margin-bottom: 20px;
}

.el-dialog__body {
    padding: 20px 20px 0;
}

.el-dialog__footer {
    padding: 10px 20px 20px;
}
/* 响应式样式 */
@media screen and (max-width: 768px) {
  /* 整体布局调整 */
  .el-main {
    padding: 0 !important;
  }
  

  /* 卡片样式调整 */
  .el-card__header {
    padding: 10px 15px;
  }
  
  .el-card__body {
    padding: 15px !important;
  }
  
  /* 表单样式调整 */
  .el-form-item__label {
    float: none !important;
    text-align: left !important;
    padding: 0 0 8px !important;
    line-height: 1.4 !important;
  }
  .el-form-item__content {
    margin-left: 0 !important;
  }
  /* 弹窗样式调整 */
  .el-dialog__body {
        padding: 15px 15px 0;
  }
  
  .el-form-item {
      margin-bottom: 15px;
  }
  
  .el-dialog__footer {
      padding: 10px 15px 15px;
  }
  
  .el-button {
      padding: 9px 15px;
  }
  
  .el-input__inner {
      height: 36px;
      line-height: 36px;
  }
    /* 表格样式调整 */
  .table-header {
    flex-direction: column;
    gap: 12px;
    align-items: flex-start;
  }
  .table-actions {
    flex-wrap: wrap;
    gap: 8px;
  }  
  .el-dialog {
    width: 90% !important;
    margin: 5vh auto !important;
  }
  
  .el-descriptions-item__label {
    width: 100px;
  }
  
  .el-descriptions-item__content .el-button {
    margin: 4px;
  }

  /* 按钮组样式调整 */
  .el-button-group {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    width: 100%;
  }

  .el-button-group .el-button {
    flex: 1;
    min-width: auto;
    margin: 0 !important;
  }

  /* 表头按钮调整 */
  .header-btns {
    float: none;
    width: 100%;
    margin-top: 10px;
    display: flex;
    justify-content: flex-start;
  }

  /* 操作列按钮调整 */
  .el-table .el-button-group {
    display: flex;
    flex-direction: row;
    flex-wrap: nowrap;
  }

  .el-table .el-button-group .el-button {
    padding: 5px 8px;
    font-size: 12px;
  }

  /* 搜索栏按钮调整 */
  .search-bar .el-form-item {
    margin-right: 0;
    margin-bottom: 10px;
    width: 100%;
  }

  .search-bar .el-select,
  .search-bar .el-input {
    width: 100%;
  }

  /* Message Box 样式调整 */
  .el-message-box {
    width: 90% !important;
    max-width: 420px;
    margin: 0 auto;
  }

  .el-message-box__header {
    padding: 15px;
  }

  .el-message-box__content {
    padding: 15px;
    font-size: 14px;
  }

  .el-message-box__btns {
    padding: 10px 15px 15px;
  }

  .el-message-box__btns button:nth-child(2) {
    margin-left: 8px;
  }

  /* Message Box 内的按钮样式 */
  .el-message-box__btns .el-button {
    min-width: 80px;
    padding: 8px 15px;
    font-size: 14px;
  }
}

/* 表格通用样式 */
.table-container {
    height: 600px; /* 固定容器高度 */
}

.el-table {
    height: auto !important; /* 修改这里，让表格高度自适应 */
}



/* 固定表头 */
.el-table__header-wrapper {
    position: sticky !important;
    top: 0;
    z-index: 2;
    background: #fff;
}

/* 表格行高度 */
.el-table__row {
    height: 45px; /* 统一行高 */
}

/* 表格内容对齐方式 */
.el-table .cell {
    line-height: 20px;
    padding: 8px 12px;
}

/* 美化滚动条 */
.el-table__body-wrapper::-webkit-scrollbar {
    width: 6px;
}

.el-table__body-wrapper::-webkit-scrollbar-thumb {
    background: #ddd;
    border-radius: 3px;
}

.el-table__body-wrapper::-webkit-scrollbar-track {
    background: #f5f5f5;
}

/* 响应式调整 */
@media screen and (max-width: 768px) {
    .table-container {
        height: calc(100vh - 200px); /* 移动端自适应高度 */
    }
    
    .el-table__row {
        height: 40px; /* 移动端稍微降低行高 */
    }
}
</style>
</head>
<?php
if($userrow['active']=="0"){
    alert('您的账号已被封禁！','login');
}
?>
<body>
