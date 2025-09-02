<?php
require_once('shopHead.php');
?>

<div class="app-content-body" id="app">
    <el-card class="box-card">
        <div slot="header" class="clearfix">
            <span>商城配置</span>
        </div>
        
        <el-form ref="configForm" :model="config" label-width="120px" size="small" v-loading="loading">
            <!-- 基础配置 -->
            <el-divider content-position="left">基础配置</el-divider>
            
            <el-form-item label="商城状态">
                <el-switch
                    v-model="config.shop_status"
                    :active-value="1"
                    :inactive-value="0"
                    active-text="开启"
                    inactive-text="关闭">
                </el-switch>
            </el-form-item>
            
            <el-form-item label="商城名称" prop="shop_name" 
                :rules="[{required: true, message: '请输入商城名称', trigger: 'blur'}]">
                <el-input v-model="config.shop_name" placeholder="请输入商城名称"></el-input>
            </el-form-item>
            
            <el-form-item label="商城公告">
                <el-input type="textarea" v-model="config.shop_notice" 
                    :rows="3" placeholder="请输入商城公告"></el-input>
            </el-form-item>
            
            <el-form-item label="商城链接">
                <el-input v-model="shopUrl" readonly>
                    <el-button slot="append" @click="copyShopUrl">复制</el-button>
                </el-input>
            </el-form-item>
            
            <!-- 支付配置 -->
            <el-divider content-position="left">支付配置</el-divider>
            
            <el-form-item label="码支付PID" prop="pay_pid"
                :rules="[{required: true, message: '请输入码支付PID', trigger: 'blur'}]">
                <el-input v-model="config.pay_pid" placeholder="请输入码支付PID"></el-input>
            </el-form-item>
            
            <el-form-item label="码支付密钥" prop="pay_key"
                :rules="[{required: true, message: '请输入码支付密钥', trigger: 'blur'}]">
                <el-input v-model="config.pay_key" placeholder="请输入码支付密钥" ></el-input>
            </el-form-item>
            
            <el-form-item label="码支付地址" prop="pay_url"
                :rules="[{required: true, message: '请输入码支付地址', trigger: 'blur'}]">
                <el-input v-model="config.pay_url" placeholder="请输入码支付地址"></el-input>
            </el-form-item>
            
            <el-form-item>
                <el-button type="primary" @click="saveConfig" :loading="loading">保存配置</el-button>
            </el-form-item>
        </el-form>
    </el-card>
</div>

<?php require_once('shopFooter.php');?>

<script>
new Vue({
    el: '#app',
    data() {
        return {
            loading: false,
            config: {
                shop_status: 1,
                shop_name: '',
                shop_notice: '',
                pay_pid: '',
                pay_key: '',
                pay_url: ''
            },
            shopUrl: ''
        }
    },
    mounted() {
        this.getConfig()
        // 获取当前用户ID并设置商城链接
        this.shopUrl = window.location.origin + '/shop/?uid=<?php echo $userrow['uid']; ?>'
    },
    methods: {
        getConfig() {
            this.loading = true
            axios.get('/shopapi.php?act=getShopConfig').then(res => {
                if(res.data.code === 1) {
                    // 确保 shop_status 是数字类型
                    this.config = {
                        ...res.data.data,
                        shop_status: Number(res.data.data.shop_status)
                    }
                } else {
                    this.$message.error(res.data.msg)
                }
            }).finally(() => {
                this.loading = false
            })
        },
        saveConfig() {
            this.$refs.configForm.validate(valid => {
                if(valid) {
                    this.loading = true
                    axios.post('/shopapi.php?act=saveShopConfig', this.config).then(res => {
                        if(res.data.code === 1) {
                            this.$message.success(res.data.msg)
                            this.getConfig()
                        } else {
                            this.$message.error(res.data.msg)
                        }
                    }).finally(() => {
                        this.loading = false
                    })
                }
            })
        },
        copyShopUrl() {
            navigator.clipboard.writeText(this.shopUrl).then(() => {
                this.$message.success('链接已复制到剪贴板')
            }).catch(() => {
                this.$message.error('复制失败，请手动复制')
            })
        }
    }
})
</script>

<style>
.box-card {
    margin: 20px;
}
.el-divider {
    margin: 24px 0;
}
.el-form {
    max-width: 800px;
    margin: 0 auto;
}
</style>