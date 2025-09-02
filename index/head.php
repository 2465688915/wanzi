<?php
include('../confing/common.php');
if($islogin!=1){exit("<script language='javascript'>window.location.href='login';</script>");}
$sj=$DB->get_row("select uid,user,yqm,money,notice from qingka_wangke_user WHERE uid='{$userrow['uuid']}'");
$spsm=$DB->get_row("select content from qingka_wangke_class where cid='$cid'");

$dd=$DB->count("select count(oid) from qingka_wangke_order WHERE uid='{$userrow['uid']}' ");
$ck=$DB->count("SELECT count(id) FROM `qingka_wangke_log` WHERE type='API查课' AND uid='{$userrow['uid']}' ");
$xd=$DB->count("SELECT count(id) FROM `qingka_wangke_log` WHERE type='API添加任务' AND uid='{$userrow['uid']}' ");
if($ck==0 || $xd==0){
    $xdb=100;
}else{
    $xdb=round($xd/$ck,4)*100;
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
    </style>
    
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" />
    <title><?=$conf['sitename']?></title>
    <meta name="keywords" content="<?=$conf['keywords'];?>" />
    <meta name="description" content="<?=$conf['description'];?>" />
    <link rel="icon" href="../favicon.ico" type="image/ico">
    <meta name="author" content="qingka">

    <!-- 核心CSS -->
    <link rel="stylesheet" href="../assets/css/element.css">

    <!-- 核心JS -->
    <script src="../assets/js/vue.min.js"></script>
    <script src="../assets/js/vue-resource.min.js"></script>
    <script src="../assets/js/axios.min.js"></script>
    <script src="../assets/js/element.js"></script>
    
    <!-- 加密相关 -->
    <script src="../assets/js/aes.js"></script>

    <!-- 在所有资源加载后显示页面 -->
    <script>
        window.addEventListener('load', function() {
            document.documentElement.classList.add('ready');
        });
    </script>
    <!--<script disable-devtool-auto src='https://cdn.jsdelivr.net/npm/disable-devtool'></script>-->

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
    padding: 0px;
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
/* 移动端样式优化 */
@media screen and (max-width: 768px) {
  .el-select-dropdown__item {
    padding: 0 15px !important;  // 增加内边距
    font-size: 14px !important;  // 增大字体
    height: 40px !important;     // 增加高度
    line-height: 40px !important;
  }
  
  /* 移除省略号处理,允许文本自然换行 */
  .el-select-dropdown__item span {
    white-space: normal;
    word-break: break-all;
    line-height: 1.3;
    padding: 8px 0;
  }
  
  /* 优化下拉框宽度 */
  .el-select-dropdown {
    width: 90% !important;
    margin: 0 auto !important;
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

  
}
</style>
</head>
<?php
if($userrow['active']=="0"){
    alert('您的账号已被封禁！','login');
}
?>
<body>
