<?php
// 关闭错误显示，使用自定义错误处理
error_reporting(0);
ini_set('display_errors', 0);

// 检查是否已安装
if (file_exists(__DIR__ . '/install.lock')) {
    header('Location: /');
    exit;
}

$step = isset($_GET['step']) ? intval($_GET['step']) : 1;
$action = isset($_POST['action']) ? $_POST['action'] : '';
$error = '';

// 检查必要的扩展
$required_extensions = [
    'mysqli' => false,
    'redis' => false
];

foreach ($required_extensions as $ext => $value) {
    $required_extensions[$ext] = extension_loaded($ext);
}

// 检查是否所有必要扩展都已安装
$all_extensions_loaded = !in_array(false, $required_extensions);

if ($action == 'install') {
    if (!$all_extensions_loaded) {
        $error = '请先安装所有必要的扩展';
    } else {
        $host = isset($_POST['host']) ? $_POST['host'] : '';
        $port = isset($_POST['port']) ? intval($_POST['port']) : 3306;
        $user = isset($_POST['user']) ? $_POST['user'] : '';
        $pwd = isset($_POST['pwd']) ? $_POST['pwd'] : '';
        $dbname = isset($_POST['dbname']) ? $_POST['dbname'] : '';
        
        try {
            // 连接数据库
            $conn = @new mysqli($host, $user, $pwd);
            if ($conn && $conn->connect_error) {
                $error = '数据库连接失败，请检查配置是否正确';
            } else {
                // 创建数据库
                if (!$conn->query("CREATE DATABASE IF NOT EXISTS `$dbname` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci")) {
                    $error = '创建数据库失败，请检查用户权限';
                } else {
                    // 选择数据库
                    if (!$conn->select_db($dbname)) {
                        $error = '选择数据库失败';
                    } else {
                        // 更新配置文件
                        $config_file = file_get_contents(__DIR__ . '/confing/config.php');
                        $config_file = preg_replace("/\\\$host = '.*?'/", "\$host = '$host'", $config_file);
                        $config_file = preg_replace("/\\\$port = .*?;/", "\$port = $port;", $config_file);
                        $config_file = preg_replace("/\\\$user = '.*?'/", "\$user = '$user'", $config_file);
                        $config_file = preg_replace("/\\\$pwd = '.*?'/", "\$pwd = '$pwd'", $config_file);
                        $config_file = preg_replace("/\\\$dbname = '.*?'/", "\$dbname = '$dbname'", $config_file);
                        
                        if (file_put_contents(__DIR__ . '/confing/config.php', $config_file) === false) {
                            $error = '配置文件写入失败';
                        } else {
                            // 导入数据库
                            $sql_file = __DIR__ . '/数据库.sql';
                            if (!file_exists($sql_file)) {
                                $error = '数据库文件不存在';
                            } else {
                                $sql_content = file_get_contents($sql_file);
                                if ($sql_content === false) {
                                    $error = '读取数据库文件失败';
                                } else {
                                    // 执行SQL语句
                                    if (!$conn->multi_query($sql_content)) {
                                        $error = '导入数据库失败';
                                    } else {
                                        // 创建安装锁定文件
                                        if (file_put_contents(__DIR__ . '/install.lock', date('Y-m-d H:i:s')) === false) {
                                            $error = '创建安装锁定文件失败';
                                        } else {
                                            // 安装成功，关闭连接并跳转到完成页面
                                            if ($conn && is_object($conn)) {
                                                @$conn->close();
                                            }
                                            header('Location: ?step=3');
                                            exit;
                                        }
                                    }
                                }
                            }
                        }
                    }
                }
            }
            // 如果有错误，尝试关闭连接
            if ($conn && is_object($conn)) {
                @$conn->close();
            }
        } catch (Exception $e) {
            $error = '安装过程出现错误';
            // 如果发生异常，尝试关闭连接
            if (isset($conn) && is_object($conn)) {
                @$conn->close();
            }
        }
    }
}

if ($action == 'config') {
    // 直接进入下一步，不做任何写入操作
    header('Location: ?step=4');
    exit;
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>系统安装</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <!-- 引入Element UI样式 -->
    <link rel="stylesheet" href="/assets/element/element.css">
    <style>
        body {
            background-color: #f5f7fa;
            margin: 0;
            padding: 20px;
            min-height: 100vh;
        }
        .install-container {
            max-width: 800px;
            margin: 40px auto;
        }
        .el-card {
            margin-bottom: 20px;
        }
        .step-header {
            text-align: center;
            margin-bottom: 30px;
        }
        .form-footer {
            text-align: center;
            margin-top: 20px;
        }
        .status-item {
            margin: 10px 0;
        }
        .status-label {
            display: inline-block;
            width: 120px;
        }
        .step-container {
            padding: 20px 0 30px;
        }
        .success-icon {
            font-size: 80px;
            color: #67C23A;
            margin-bottom: 20px;
        }
        .success-title {
            font-size: 24px;
            color: #303133;
            margin-bottom: 10px;
        }
        .success-content {
            text-align: center;
            padding: 30px 0;
        }
        .success-info {
            color: #606266;
            margin-bottom: 20px;
            line-height: 1.8;
        }
        .success-links {
            margin-top: 30px;
        }
        .success-links .el-button {
            margin: 0 10px;
        }
    </style>
</head>
<body>
    <div id="app" class="install-container">
        <el-card>
            <div slot="header" class="step-header">
                <h2>系统安装向导</h2>
            </div>

            <div class="step-container">
                <el-steps :active="<?php echo $step; ?>" finish-status="success" align-center>
                    <el-step title="环境检测" description="检查系统环境"></el-step>
                    <el-step title="数据库配置" description="配置数据库连接"></el-step>
                    <el-step title="功能配置" description="配置系统功能"></el-step>
                    <el-step title="安装完成" description="系统安装成功"></el-step>
                </el-steps>
            </div>
            
            <?php if($error) { ?>
            <el-alert
                type="error"
                :closable="false"
                show-icon>
                <?php echo $error; ?>
            </el-alert>
            <?php } ?>

            <?php if($step == 1) { ?>
            <form action="?step=2" method="post">
                <h3>环境检测</h3>
                <el-card class="box-card" shadow="never">
                    <div class="status-item">
                        <span class="status-label">PHP版本：</span>
                        <el-tag size="medium" type="success"><?php echo PHP_VERSION; ?></el-tag>
                    </div>
                    <div class="status-item">
                        <span class="status-label">MySQL扩展：</span>
                        <?php if($required_extensions['mysqli']) { ?>
                            <el-tag size="medium" type="success">支持</el-tag>
                        <?php } else { ?>
                            <el-tag size="medium" type="danger">不支持</el-tag>
                        <?php } ?>
                    </div>
                    <div class="status-item">
                        <span class="status-label">Redis扩展：</span>
                        <?php if($required_extensions['redis']) { ?>
                            <el-tag size="medium" type="success">支持</el-tag>
                        <?php } else { ?>
                            <el-tag size="medium" type="danger">不支持</el-tag>
                        <?php } ?>
                    </div>
                </el-card>
                
                <?php if (!$all_extensions_loaded) { ?>
                <el-alert
                    title="提示"
                    type="warning"
                    description="请安装所有必要的PHP扩展后再继续安装"
                    show-icon>
                </el-alert>
                <?php } ?>

                <div class="form-footer">
                    <el-button type="primary" native-type="submit" :disabled="<?php echo !$all_extensions_loaded ? 'true' : 'false'; ?>">
                        下一步
                    </el-button>
                </div>
            </form>
            <?php } elseif($step == 2) { ?>
            <el-form :model="formData" ref="formData" label-width="100px" @submit.native.prevent="submitForm">
                <div style="margin-bottom: 20px;">
                    <el-alert
                        title="警告"
                        type="warning"
                        description="导入数据将会覆盖已有数据，请谨慎操作！"
                        show-icon
                        :closable="false">
                    </el-alert>
                </div>

                <el-form-item label="数据库地址">
                    <el-input v-model="formData.host" placeholder="请输入数据库地址"></el-input>
                </el-form-item>
                
                <el-form-item label="数据库端口">
                    <el-input v-model="formData.port" type="number" placeholder="请输入数据库端口"></el-input>
                </el-form-item>
                
                <el-form-item label="数据库用户">
                    <el-input v-model="formData.user" placeholder="请输入数据库用户名"></el-input>
                </el-form-item>
                
                <el-form-item label="数据库密码">
                    <el-input v-model="formData.pwd" type="password" placeholder="请输入数据库密码"></el-input>
                </el-form-item>
                
                <el-form-item label="数据库名">
                    <el-input v-model="formData.dbname" placeholder="请输入数据库名称"></el-input>
                </el-form-item>

                <div class="form-footer">
                    <el-button @click="goBack">上一步</el-button>
                    <el-button type="primary" @click="submitForm">开始安装</el-button>
                </div>
            </el-form>
            <?php } elseif($step == 3) { ?>
            <el-form :model="configData" ref="configForm" label-width="120px" @submit.native.prevent="submitConfig">
                <el-collapse v-model="activeNames">
                    <el-collapse-item title="伪静态配置" name="1">
                        <div style="padding: 10px;">
                            location / {
    try_files $uri $uri/ $uri.php$is_args$args;
}
                        </div>
                    </el-collapse-item>

                    <el-collapse-item title="进程配置" name="2">
                        <div style="padding: 10px;">
                            <div style="line-height: 1.8; color: #606266;">
                                <div style="margin-bottom: 10px;">安装进程守护管理器</div>
                                <div style="color: #909399; font-size: 13px; margin-bottom: 15px;">提交进程开1个，其它进程开3个</div>
                                提交订单：php <?php echo __DIR__; ?>/redis/redis_add.php<br>
                                同步订单：php <?php echo __DIR__; ?>/redis/redis_process.php<br>
                                批量同步：php <?php echo __DIR__; ?>/redis/pltb.php<br>
                                批量补刷：php <?php echo __DIR__; ?>/redis/plbs.php
                            </div>
                        </div>
                    </el-collapse-item>
                </el-collapse>

                <div class="form-footer" style="margin-top: 20px;">
                    <el-button @click="goBack">上一步</el-button>
                    <el-button type="primary" @click="submitConfig">下一步</el-button>
                </div>
            </el-form>
            <?php } elseif($step == 4) { ?>
            <div class="success-content">
                <i class="el-icon-success success-icon"></i>
                <div class="success-title">安装成功！</div>
                <div class="success-info">
                    系统已经成功安装完成，您可以开始使用了。<br>
                    默认账号：wanzi<br>
                    默认密码：wanzi<br><br>
                    为了系统安全，请注意：<br>
                    1. 请删除安装文件 (install.php)<br>
                    2. 请妥善保管数据库配置信息<br>
                    3. 请及时修改后台管理员密码
                </div>
                <div class="success-links">
                    <el-button type="primary" @click="goToIndex">进入首页</el-button>
                </div>
            </div>
            <?php } ?>
        </el-card>
    </div>

    <!-- 引入Vue和Element UI的JS -->
    <script src="/assets/element/vue.min.js"></script>
    <script src="/assets/element/element.js"></script>
    <script>
        new Vue({
            el: '#app',
            data: {
                formData: {
                    host: 'localhost',
                    port: '3306',
                    user: '',
                    pwd: '',
                    dbname: '',
                    action: 'install'
                },
                configData: {
                    action: 'config'
                },
                activeNames: []
            },
            methods: {
                submitForm() {
                    // 创建表单并提交
                    const form = document.createElement('form');
                    form.method = 'post';
                    form.action = '?step=2';
                    
                    // 添加所有表单字段
                    for (const key in this.formData) {
                        const input = document.createElement('input');
                        input.type = 'hidden';
                        input.name = key;
                        input.value = this.formData[key];
                        form.appendChild(input);
                    }
                    
                    // 添加到文档并提交
                    document.body.appendChild(form);
                    form.submit();
                },
                goBack() {
                    window.location.href = '?step=1';
                },
                goToIndex() {
                    window.location.href = '/';
                },
                goToAdmin() {
                    window.location.href = '/admin/';
                },
                submitConfig() {
                    const form = document.createElement('form');
                    form.method = 'post';
                    form.action = '?step=3';
                    
                    for (const key in this.configData) {
                        const input = document.createElement('input');
                        input.type = 'hidden';
                        input.name = key;
                        input.value = this.configData[key];
                        form.appendChild(input);
                    }
                    
                    document.body.appendChild(form);
                    form.submit();
                }
            }
        })
    </script>
</body>
</html> 