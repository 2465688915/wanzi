<?php
include('../confing/common.php');
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8"/>
    <link rel="icon" href="../favicon.ico" type="image/ico">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no"/>
    <title><?=$conf['sitename']?></title>
    <meta name="keywords" content="<?=$conf['keywords'];?>"/>
    <meta name="description" content="<?=$conf['description'];?>"/>
    <!-- 引入Element UI样式 -->
    <link rel="stylesheet" href="../assets/css/element.css">
    <script src="../assets/js/vue.min.js"></script>
    <script src="../assets/js/vue-resource.min.js"></script>
    <script src="../assets/js/axios.min.js"></script>
    <script src="../assets/js/element.js"></script>
    <style>
    :root {
        --primary-color: #409EFF;
        --bg-color: #f5f7fa;
        --card-shadow: 0 8px 24px rgba(0, 0, 0, 0.1);
    }

    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
        -webkit-tap-highlight-color: transparent;
    }

    html {
        touch-action: manipulation;
    }

    body {
        background: var(--bg-color);
        min-height: 100vh;
        display: flex;
        align-items: center;
        justify-content: center;
        position: relative;
        overflow: hidden;
    }
    body{
        background-image: url('http://api.mysqil.com/api.php');
        background-position: center center;
        background-attachment: fixed;
        background-size: cover;
        background-repeat: no-repeat;
        position: relative;
    }
    body::before {
        content: "";
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background-color: rgba(255, 255, 255, 0.85);
        z-index: -1;
    }

    /* 背景动画 */
    .bg-animation {
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: linear-gradient(45deg, rgba(64,158,255,0.1), rgba(64,158,255,0.05));
        z-index: -1;
    }

    /* 登录框容器 */
    .login-container {
        width: 100%;
        max-width: 420px;
        padding: 20px;
        margin: auto;
    }

    /* 登录卡片 */
    .login-card {
        background: white;
        border-radius: 16px;
        box-shadow: var(--card-shadow);
        padding: 40px;
        position: relative;
        overflow: hidden;
    }

    /* 标题样式 */
    .login-title {
        color: var(--primary-color);
        font-size: 24px;
        font-weight: 600;
        text-align: center;
        margin-bottom: 30px;
    }

    /* 表单样式 */
    .login-form {
        margin-top: 20px;
    }

    .form-item {
        margin-bottom: 20px;
    }

    /* 输入框样式 */
    .el-input__inner {
        height: 45px;
        border-radius: 8px;
        border: 1px solid #dcdfe6;
        transition: all 0.3s;
    }

    .el-input__inner:focus {
        border-color: var(--primary-color);
        box-shadow: 0 0 0 2px rgba(64,158,255,0.2);
    }

    /* 按钮样式 */
    .submit-btn {
        width: 100%;
        height: 45px;
        font-size: 16px;
        font-weight: 500;
        border-radius: 8px;
        margin-top: 10px;
        transition: all 0.3s;
    }

    .submit-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(64,158,255,0.3);
    }

    /* 底部链接 */
    .footer-links {
        margin-top: 20px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-size: 14px;
    }

    .footer-links a {
        color: var(--primary-color);
        text-decoration: none;
        transition: all 0.3s;
    }

    .footer-links a:hover {
        opacity: 0.8;
    }

    /* 复选框样式 */
    .el-checkbox {
        margin-bottom: 15px;
    }

    .el-checkbox__label {
        font-size: 14px;
    }



    /* 弹窗样式 */
    .el-dialog__wrapper {
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .el-dialog {
        margin: 0 auto !important;
        border-radius: 8px;
        overflow: hidden;
    }

    /* 移动端适配 */
    @media screen and (max-width: 768px) {
        .login-container {
            padding: 15px;
        }

        .login-card {
            padding: 25px 20px;
        }

        .login-title {
            font-size: 20px;
            margin-bottom: 25px;
        }

        .el-input__inner {
            height: 40px;
            font-size: 14px;
        }

        .submit-btn {
            height: 40px;
            font-size: 15px;
        }

        .el-checkbox {
            transform: scale(0.9);
            margin-left: -8px;
        }

        .footer-links {
            font-size: 13px;
        }

        /* 移动端弹窗 */
        .el-dialog {
            width: 90% !important;
            max-width: 420px !important;
        }

        .el-dialog__header {
            padding: 15px !important;
            background: #f5f7fa;
        }

        .el-dialog__body {
            padding: 15px !important;
            max-height: 60vh !important;
            overflow-y: auto !important;
        }

        .el-dialog__footer {
            padding: 10px 15px !important;
            background: #f5f7fa;
            border-top: 1px solid #e4e7ed;
        }

        /* 移动端消息提示 */
        .el-message {
            padding: 8px 12px !important;
        }

        .el-message p {
            font-size: 13px !important;
            line-height: 1.3 !important;
        }
    }

    /* Message Box 样式优化 */
    .el-message-box__wrapper {
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .el-message-box {
        margin: 0 auto !important;
        padding-bottom: 0;
        border-radius: 8px;
        overflow: hidden;
    }

    .el-message-box__header {
        padding: 15px 20px !important;
        background: #f5f7fa;
        margin: 0;
        border-bottom: 1px solid #e4e7ed;
    }

    .el-message-box__content {
        padding: 20px !important;
    }

    .el-message-box__btns {
        padding: 10px 20px !important;
        background: #f5f7fa;
        border-top: 1px solid #e4e7ed;
    }

    .el-message-box__btns button {
        padding: 8px 20px !important;
        min-width: 80px !important;
    }

    .el-message-box__btns button + button {
        margin-left: 10px !important;
    }

    /* 移动端 Message Box 样式 */
    @media screen and (max-width: 768px) {
        .el-message-box {
            width: 90% !important;
            max-width: 420px !important;
        }

        .el-message-box__header {
            padding: 15px !important;
            background: #f5f7fa;
            margin: 0;
            border-bottom: 1px solid #e4e7ed;
        }

        .el-message-box__title {
            font-size: 16px !important;
            line-height: 1.5 !important;
        }

        .el-message-box__content {
            padding: 15px !important;
            font-size: 14px !important;
        }

        .el-message-box__btns {
            padding: 10px 15px !important;
            background: #f5f7fa;
            border-top: 1px solid #e4e7ed;
        }

        .el-message-box__input {
            padding-top: 10px !important;
        }

        .el-message-box__input input.el-input__inner {
            height: 36px !important;
            line-height: 36px !important;
            font-size: 14px !important;
        }

        .el-message-box__btns button {
            padding: 8px 15px !important;
            font-size: 14px !important;
            min-width: 70px !important;
        }

        .el-message-box__btns button + button {
            margin-left: 8px !important;
        }
    }
    </style>
</head>
<body>
    <div class="bg-animation"></div>
    <div class="login-container">
        <div class="login-card" id="login1">
            <h1 class="login-title"><?=$conf['sitename']?><span id="dh"></span></h1>
            
            <!-- 登录表单 -->
            <el-form v-if="showLogin" ref="loginForm" :model="loginForm" :rules="loginRules" class="login-form">
                <el-form-item prop="user" class="form-item">
                    <el-input v-model="loginForm.user" prefix-icon="el-icon-user" placeholder="请输入账号"></el-input>
                </el-form-item>
                <el-form-item prop="pass" class="form-item">
                    <el-input v-model="loginForm.pass" prefix-icon="el-icon-lock" type="password" placeholder="请输入密码"></el-input>
                </el-form-item>
                <el-form-item>
                    <el-checkbox v-model="agreeTerms">我已阅读并同意<span style="color: var(--primary-color); cursor: pointer" @click="showDisclaimer">《免责说明使用条款》</span></el-checkbox>
                </el-form-item>
                <el-button type="primary" class="submit-btn" @click="handleLogin" :disabled="!agreeTerms">登 录</el-button>
            </el-form>

            <!-- 注册表单 -->
            <el-form v-else ref="registerForm" :model="registerForm" :rules="registerRules" class="login-form">
                <el-form-item prop="name" class="form-item">
                    <el-input v-model="registerForm.name" prefix-icon="el-icon-user" placeholder="昵称"></el-input>
                </el-form-item>
                <el-form-item prop="user" class="form-item">
                    <el-input v-model="registerForm.user" prefix-icon="el-icon-user" placeholder="账号（账号必须为QQ号）"></el-input>
                </el-form-item>
                <el-form-item prop="pass" class="form-item">
                    <el-input v-model="registerForm.pass" prefix-icon="el-icon-lock" type="password" placeholder="密码"></el-input>
                </el-form-item>
                <el-form-item prop="yqm" class="form-item">
                    <el-input v-model="registerForm.yqm" prefix-icon="el-icon-link" placeholder="邀请码"></el-input>
                </el-form-item>
                <el-form-item>
                    <el-checkbox v-model="agreeTerms">我已阅读并同意<span style="color: var(--primary-color); cursor: pointer" @click="showDisclaimer">《免责说明使用条款》</span></el-checkbox>
                </el-form-item>
                <el-button type="primary" class="submit-btn" @click="handleRegister" :disabled="!agreeTerms">立即注册</el-button>
            </el-form>

            <div class="footer-links">
                <span @click="toggleForm" style="cursor: pointer">{{showLogin ? '注册账号' : '返回登录'}}</span>
            </div>

            <!-- 免责说明对话框 -->
            <el-dialog
                title="免责说明使用条款"
                :visible.sync="disclaimerVisible"
                width="50%"
                :close-on-click-modal="false"
                :close-on-press-escape="false"
                :show-close="true"
                center>
                <div class="disclaimer-content">
                    <h3>使用条款</h3>
                    <p>使用条款适用于本网站。您使用本网站，即表示您同意本使用条款；如果您不同意，请勿使用本网站。在法律允许范围内，本网站保留自行决定任何时候变更本使用条款内容的权利。</p>

                    <h3>免责声明</h3>
                    <p>本网站完全出于个人兴趣爱好，结合互联网热心朋友分享。<span class="important">若有信息功能侵犯到您的权益，请及时联系我们，本网站将会积极配合删除。</span></p>

                    <h3>账户安全</h3>
                    <p>您需要对维护账户信息的保密性承担责任，包括您的密码，且对于因您未能保持信息安全和保密而在您账户下发生的任何及所有行为承担责任。</p>

                    <h3>隐私保护</h3>
                    <p>您与本网站之间的网络连接、数据传输并非完全安全或保密。您发送至本网站的信息、数据存在被他人拦截的可能性，本网站将在技术允许范围内尽最大努力保护您的隐私。</p>

                    <h3>服务变更</h3>
                    <p>本网站保留在任何时候不经通知而修改或中断服务的权利，对修改或中断服务所可能导致的任何结果不承担任何责任。</p>
                </div>
                <span slot="footer" class="dialog-footer">
                    <el-button @click="handleCloseDisclaimer">关闭</el-button>
                    <el-button type="primary" @click="acceptDisclaimer">同意并继续</el-button>
                </span>
            </el-dialog>
        </div>
    </div>

    <script>
    new Vue({
        el: '#login1',
        data() {
            return {
                showLogin: true,
                loginForm: {
                    user: '',
                    pass: ''
                },
                registerForm: {
                    name: '',
                    user: '',
                    pass: '',
                    yqm: ''
                },
                loginRules: {
                    user: [{ required: true, message: '请输入账号', trigger: 'blur' }],
                    pass: [{ required: true, message: '请输入密码', trigger: 'blur' }]
                },
                registerRules: {
                    name: [{ required: true, message: '请输入昵称', trigger: 'blur' }],
                    user: [{ required: true, message: '请输入账号', trigger: 'blur' }],
                    pass: [{ required: true, message: '请输入密码', trigger: 'blur' }],
                    yqm: [{ required: true, message: '请输入邀请码', trigger: 'blur' }]
                },
                disclaimerVisible: false,
                agreeTerms: false,
                scrollPosition: 0
            }
        },
        methods: {
            toggleForm() {
                this.showLogin = !this.showLogin;
                document.querySelector('#dh').innerHTML = this.showLogin ? '登录' : '注册';
            },
            showDisclaimer() {
                this.scrollPosition = window.pageYOffset || document.documentElement.scrollTop;
                this.disclaimerVisible = true;
            },
            handleCloseDisclaimer() {
                this.disclaimerVisible = false;
            },
            handleDialogClosed() {
                document.body.classList.remove('el-popup-parent--hidden');
                window.scrollTo(0, this.scrollPosition);
            },
            acceptDisclaimer() {
                this.agreeTerms = true;
                this.disclaimerVisible = false;
                this.$message({
                    message: '感谢您同意使用条款！',
                    type: 'success',
                    duration: 2000
                });
            },
            handleLogin() {
                if (!this.agreeTerms) {
                    this.$message.warning('请先阅读并同意免责说明使用条款');
                    return;
                }
                this.$refs.loginForm.validate(valid => {
                    if(valid) {
                        axios.post("/apisub.php?act=login", {
                            user: this.loginForm.user,
                            pass: this.loginForm.pass
                        }).then(({data}) => {
                            if(data.code == 1) {
                                this.$message.success(data.msg);
                                setTimeout(() => {
                                    window.location.href = "index.php";
                                }, 1000);
                            } else if(data.code == 5) {
                                this.handleSecondAuth();
                            } else {
                                this.$message.error(data.msg);
                            }
                        });
                    }
                });
            },
            handleRegister() {
                if (!this.agreeTerms) {
                    this.$message.warning('请先阅读并同意免责说明使用条款');
                    return;
                }
                this.$refs.registerForm.validate(valid => {
                    if(valid) {
                        axios.post("/apisub.php?act=register", {
                            name: this.registerForm.name,
                            user: this.registerForm.user,
                            pass: this.registerForm.pass,
                            yqm: this.registerForm.yqm
                        }).then(({data}) => {
                            if(data.code == 1) {
                                this.$message.success(data.msg);
                                this.showLogin = true;
                                this.loginForm.user = this.registerForm.user;
                                this.loginForm.pass = this.registerForm.pass;
                            } else {
                                this.$message.error(data.msg);
                            }
                        });
                    }
                });
            },
            handleSecondAuth() {
                this.$prompt('管理二次验证', '提示', {
                    confirmButtonText: '确定',
                    cancelButtonText: '取消',
                    inputType: 'password',
                    beforeClose: (action, instance, done) => {
                        if (action === 'confirm') {
                            instance.confirmButtonLoading = true;
                            axios.post("/apisub.php?act=login", {
                                user: this.loginForm.user,
                                pass: this.loginForm.pass,
                                pass2: instance.inputValue
                            }).then(({data}) => {
                                instance.confirmButtonLoading = false;
                                if(data.code == 1) {
                                    this.$message.success(data.msg);
                                    window.location.href = "index.php";
                                    done();
                                } else {
                                    this.$message.error(data.msg);
                                }
                            }).catch(() => {
                                instance.confirmButtonLoading = false;
                            });
                        } else {
                            done();
                        }
                    }
                }).catch(() => {});
            }
        }
    });
    </script>
</body>
</html>