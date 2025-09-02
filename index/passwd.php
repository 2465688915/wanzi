<?php
$mod='blank';
$title='修改密码';
require_once('head.php');
?> 

<div class="app-content-body" id="app">
    <el-container>
        <el-main>
            <el-row>
                <el-col :span="24">
                    <el-card class="box-card main-card" shadow="never">
                        <div slot="header" class="clearfix">
                            <span>修改密码</span>
                        </div>
                        <div class="panel-body">
                            <el-form :model="form" :rules="rules" ref="form" label-width="80px">
                                <el-form-item label="旧密码" prop="oldpass">
                                    <el-input v-model="form.oldpass" type="password" placeholder="请输入旧密码">
                                        <template slot="prepend">
                                            <i class="el-icon-lock"></i>
                                        </template>
                                    </el-input>
                                </el-form-item>
                                <el-form-item label="新密码" prop="newpass">
                                    <el-input v-model="form.newpass" type="password" placeholder="请输入新密码">
                                        <template slot="prepend">
                                            <i class="el-icon-lock"></i>
                                        </template>
                                    </el-input>
                                </el-form-item>
                                <el-form-item>
                                    <el-button type="primary" @click="submitForm" :loading="loading" class="w-100">
                                        修改密码
                                    </el-button>
                                </el-form-item>
                            </el-form>
                        </div>
                    </el-card>
                </el-col>
            </el-row>
        </el-main>
    </el-container>
</div>



<script>
new Vue({
    el: '#app',
    data() {
        return {
            form: {
                oldpass: '',
                newpass: ''
            },
            rules: {
                oldpass: [
                    { required: true, message: '请输入旧密码', trigger: 'blur' },
                    { min: 6, max: 20, message: '密码长度在 6 到 20 个字符', trigger: 'blur' }
                ],
                newpass: [
                    { required: true, message: '请输入新密码', trigger: 'blur' },
                    { min: 6, max: 20, message: '密码长度在 6 到 20 个字符', trigger: 'blur' }
                ]
            },
            loading: false
        }
    },
    methods: {
        submitForm() {
            this.$refs.form.validate((valid) => {
                if (valid) {
                    this.loading = true;
                    axios.post("/apisub.php?act=passwd", {
                        oldpass: this.form.oldpass,
                        newpass: this.form.newpass
                    })
                    .then(response => {
                        const data = response.data;
                        if (data.code == 1) {
                            this.$message.success(data.msg);
                            this.$refs.form.resetFields();
                        } else {
                            this.$message.error(data.msg);
                        }
                    })
                    .catch(error => {
                        this.$message.error('网络请求失败，请稍后重试');
                    })
                    .finally(() => {
                        this.loading = false;
                    });
                }
            });
        }
    }
});
</script>

<style>
.w-100 {
    width: 100%;
}
.el-form {
    max-width: 500px;
    margin: 0 auto;
    padding: 20px;
}
</style>