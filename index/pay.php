<?php
include('head.php');
$uid = $userrow['uid'];
?>

<div class="app-content-body" id="charge">
    <el-container>
        <el-main>
            <el-card class="box-card" shadow="hover">
                <div slot="header" class="clearfix">
                    <span>账户中心</span>
                </div>
                <!-- 个人信息小块 -->
                <div class="user-info-mini">
                    <img :src="'http://q2.qlogo.cn/headimg_dl?dst_uin=' + (superior ? superior.user : '10000') + '&spec=100'" class="user-avatar-mini">
                    <div class="user-info-text">
                        <div>余额：<span class="money">￥<?=$userrow['money']?></span></div>
                        <div v-if="superior">上级：{{superior.user}} <span class="yqm">邀请码: {{superior.yqm}}</span></div>
                    </div>
                </div>

                <!-- 充值操作区域 -->
                <div class="recharge-section">
                    <div class="section-title">
                        <i class="el-icon-money"></i>
                        充值方式
                    </div>
                    <div class="recharge-form">
                        <el-input v-model="km" placeholder="请输入充值卡密">
                            <template slot="prepend">卡密充值</template>
                        </el-input>
                        <el-button type="primary" @click="paycard">立即充值</el-button>
                    </div>
                    <div class="online-recharge-form">
                        <div class="recharge-inputs">
                            <el-input v-model="onlineAmount" placeholder="请输入充值金额">
                                <template slot="prepend">在线充值</template>
                            </el-input>
                            <el-select v-model="payType" placeholder="请选择支付方式" style="margin: 0 10px;">
                                <el-option v-if="payMethods.includes('alipay')" label="支付宝" value="alipay"></el-option>
                                <el-option v-if="payMethods.includes('wxpay')" label="微信支付" value="wxpay"></el-option>
                                <el-option v-if="payMethods.includes('qqpay')" label="QQ钱包" value="qqpay"></el-option>
                            </el-select>
                            <el-button type="primary" @click="onlinePay">在线充值</el-button>
                        </div>
                    </div>
                </div>

                <!-- 充值赠送规则 -->
                <div class="recharge-rules" v-if="rechargeRules && rechargeRules.length > 0">
                    <div class="rules-title">充值赠送规则：</div>
                    <div class="rule-item" v-for="(rule, index) in rechargeRules" :key="index">
                        <el-tag size="small" type="success">
                            充值满 {{ rule.amount }}元，赠送比例 {{ rule.rate }}
                        </el-tag>
                    </div>
                </div>
                <el-empty v-else description="暂无充值赠送规则"></el-empty>

                <!-- 支付记录 -->
                <div class="payment-history">
                    <div class="section-title">
                        <i class="el-icon-document"></i>
                        支付记录(最新10条)
                    </div>
                    <el-table 
                        :data="paymentRecords" 
                        style="width: 100%"
                        :stripe="true"
                        border>
                        <el-table-column prop="out_trade_no" label="订单号" min-width="180"></el-table-column>
                        <el-table-column prop="money" label="支付金额" width="120">
                            <template slot-scope="scope">
                                <span class="amount-text">￥{{ scope.row.money }}</span>
                            </template>
                        </el-table-column>
                        <el-table-column prop="type" label="支付方式" width="120">
                            <template slot-scope="scope">
                                <el-tag size="small" :type="getPayTypeTag(scope.row.type)">
                                    {{ getPayTypeName(scope.row.type) }}
                                </el-tag>
                            </template>
                        </el-table-column>
                        <el-table-column prop="status" label="支付状态" width="100">
                            <template slot-scope="scope">
                                <el-tag size="small" :type="scope.row.status == 1 ? 'success' : 'warning'">
                                    {{ scope.row.status == 1 ? '支付成功' : '未支付' }}
                                </el-tag>
                            </template>
                        </el-table-column>
                        <el-table-column prop="addtime" label="创建时间" width="160"></el-table-column>
                        <el-table-column prop="endtime" label="支付时间" width="160">
                            <template slot-scope="scope">
                                {{ scope.row.endtime || '-' }}
                            </template>
                        </el-table-column>
                    </el-table>
                    <el-empty v-if="paymentRecords.length === 0" description="暂无支付记录"></el-empty>
                </div>
            </el-card>
        </el-main>
    </el-container>

    <!-- 支付弹窗 -->
    <el-dialog
        title="扫码支付"
        :visible.sync="payDialogVisible"
        width="350px"
        :close-on-click-modal="false"
        :show-close="false"
        center>
        <div class="pay-dialog-content" v-loading="qrcodeLoading">
            <div class="qrcode-wrapper" v-if="qrcodeUrl">
                <img :src="qrcodeUrl" alt="支付二维码" class="qrcode-img">
                <div class="amount-info">
                    支付金额：<span class="amount">￥{{onlineAmount}}</span>
                </div>
            </div>
            <div class="pay-status" v-if="payStatus === 1">
                <i class="el-icon-success success-icon"></i>
                <span>支付成功</span>
            </div>
        </div>
        <div slot="footer" class="dialog-footer">
            <el-button @click="cancelPay">取消支付</el-button>
            <el-button type="primary" @click="paySuccess">已完成支付</el-button>
        </div>
    </el-dialog>
</div>
<?php include('footer.php'); ?>
<style>
/* 基础样式重置 */
.el-card {
    border-radius: 12px;
    margin-bottom: 24px;
    box-shadow: 0 2px 12px 0 rgba(0,0,0,0.07) !important;
    border: none;
}

.user-info-mini {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 18px;
    background: #f7fafd;
    border-radius: 8px;
    padding: 10px 16px;
}

.user-avatar-mini {
    width: 38px;
    height: 38px;
    border-radius: 50%;
    background: #fff;
    border: 1px solid #e4e7ed;
}

.user-info-text {
    font-size: 14px;
    color: #303133;
}

.user-info-text .money {
    color: #409EFF;
    font-weight: bold;
    margin-left: 2px;
}

.user-info-text .yqm {
    color: #909399;
    margin-left: 8px;
    font-size: 12px;
}

.section-title {
    font-size: 16px;
    color: #303133;
    margin: 18px 0 12px 0;
    font-weight: 500;
    display: flex;
    align-items: center;
    gap: 8px;
}

.recharge-section {
    margin-bottom: 10px;
}

.recharge-form, .online-recharge-form .recharge-inputs {
    display: flex;
    gap: 10px;
    align-items: center;
    margin-bottom: 10px;
}

.recharge-form .el-input,
.recharge-inputs .el-input {
    flex: 1;
}

.recharge-form .el-button,
.recharge-inputs .el-button {
    min-width: 100px;
}

@media (max-width: 768px) {
    .user-info-mini {
        flex-direction: column;
        align-items: flex-start;
        gap: 6px;
        padding: 10px 8px;
    }
    .recharge-form, .recharge-inputs {
        flex-direction: column;
        gap: 10px;
    }
    .recharge-form .el-button,
    .recharge-inputs .el-button {
        width: 100%;
        min-width: unset;
    }
}

.recharge-rules {
    margin-top: 10px;
    padding: 10px 16px;
    background: #f5f7fa;
    border-radius: 6px;
}

.rules-title {
    font-size: 14px;
    color: #606266;
    margin-bottom: 8px;
    font-weight: 500;
}

.rule-item {
    display: inline-block;
    margin-right: 10px;
    margin-bottom: 5px;
}

.payment-history {
    margin-top: 18px;
}

.amount-text {
    color: #F56C6C;
    font-weight: 500;
}

.el-empty {
    margin: 24px 0;
}

.pay-dialog-content {
    text-align: center;
    padding: 20px 0;
    min-height: 300px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
}

.qrcode-wrapper {
    display: flex;
    flex-direction: column;
    align-items: center;
}

.qrcode-img {
    width: 200px;
    height: 200px;
    margin-bottom: 15px;
    border-radius: 8px;
    border: 1px solid #e4e7ed;
}

.amount-info {
    font-size: 16px;
    color: #606266;
    margin-top: 10px;
}

.amount {
    color: #F56C6C;
    font-weight: bold;
    font-size: 18px;
}

.pay-status {
    text-align: center;
    margin-top: 20px;
}

.success-icon {
    font-size: 50px;
    color: #67C23A;
    margin-bottom: 10px;
    display: block;
}

.dialog-footer {
    text-align: center;
}

@media (max-width: 768px) {
    .el-card {
        margin-bottom: 16px;
    }
    .payment-history {
        padding: 10px 0 0 0;
    }
    .el-table {
        font-size: 13px;
    }
}
</style>

<script>
new Vue({
    el: '#charge',
    data() {
        return {
            km: '',
            onlineAmount: '',
            payType: '',
            payMethods: [],
            superior: null,
            loading: false,
            payDialogVisible: false,
            qrcodeLoading: false,
            qrcodeUrl: '',
            payStatus: 0,
            checkOrderTimer: null,
            currentOrderNo: '',
            minRecharge: 0,
            isPaymentEnabled: 1,
            paymentRecords: [], // 支付记录
            rechargeRules: [], // 充值规则
        }
    },
    methods: {
        paycard() {
            if (!this.km) {
                this.$message.warning('请输入充值卡密');
                return;
            }

            // 添加确认弹窗
            this.$confirm('确认使用该卡密进行充值吗？', '充值确认', {
                confirmButtonText: '确定',
                cancelButtonText: '取消',
                type: 'warning'
            }).then(() => {
                const loading = this.$loading({
                    lock: true,
                    text: '充值中...',
                    spinner: 'el-icon-loading'
                });

                this.$http.post('/apisub.php?act=paykm', { content: this.km })
                    .then(response => {
                        const data = response.data;
                        if (data.code === -1) {
                            this.$message.error(data.msg);
                        } else {
                            this.$message.success(data.msg);
                            setTimeout(() => {
                                location.reload();
                            }, 1000);
                        }
                    })
                    .finally(() => {
                        loading.close();
                    });
            }).catch(() => {
            });
        },

        getUpInfo() {
            this.loading = true;
            this.$http.post("/apisub.php?act=upinfo")
                .then(res => {
                    if(res.data.code == 1) {
                        this.superior = res.data.data;
                    }
                })
                .finally(() => {
                    this.loading = false;
                });
        },

        async onlinePay() {
            if (!this.onlineAmount) {
                this.$message.warning('请输入充值金额');
                return;
            }
            if (!this.payType) {
                this.$message.warning('请选择支付方式');
                return;
            }
            // 检查最低充值金额
            if (this.onlineAmount < this.minRecharge) {
                this.$message.warning(`最低充值金额为￥${this.minRecharge}`);
                return;
            }
            // 检查支付是否开启
            if (this.isPaymentEnabled == 0) {
                this.$message.warning('支付功能已关闭，请联系管理员');
                return;
            }

            // 生成订单号
            this.currentOrderNo = 'PAY' + new Date().getTime() + Math.random().toString().slice(-6);

            // 创建一个临时表单进行提交
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = '/pay/epayapi.php';  // 修改为以根目录开始的绝对路径
            // 构造支付请求参数
            const formData = {
                WIDout_trade_no: this.currentOrderNo,
                type: this.payType,
                WIDsubject: '充值',
                WIDtotal_fee: this.onlineAmount
            };

            // 添加表单字段
            for (const key in formData) {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = key;
                input.value = formData[key];
                form.appendChild(input);
            }

            // 添加表单到页面并提交
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        },

        // 开始轮询订单状态
        startCheckOrder() {
            this.checkOrderTimer = setInterval(async () => {
                try {
                    const response = await this.$http.post('/apisub.php?act=checkPayStatus', {
                        out_trade_no: this.currentOrderNo
                    });
                    
                    if (response.data.code === 1) {
                        const orderData = response.data.data;
                        if (orderData.status === '1') { // 支付成功
                            this.payStatus = 1;
                            this.stopCheckOrder();
                            this.$message.success('支付成功');
                            setTimeout(() => {
                                window.location.reload();
                            }, 1500);
                        }
                    }
                } catch (error) {
                    console.error('检查订单状态失败:', error);
                }
            }, 3000); // 每3秒检查一次
        },

        // 停止轮询
        stopCheckOrder() {
            if (this.checkOrderTimer) {
                clearInterval(this.checkOrderTimer);
                this.checkOrderTimer = null;
            }
        },

        // 取消支付
        cancelPay() {
            this.stopCheckOrder();
            this.payDialogVisible = false;
            this.qrcodeUrl = '';
            this.payStatus = 0;
            this.currentOrderNo = '';
        },

        // 已完成支付
        async paySuccess() {
            if (this.currentOrderNo) {
                const response = await this.$http.post('/apisub.php?act=checkPayStatus', {
                    out_trade_no: this.currentOrderNo
                });
                
                if (response.data.code === 1) {
                    const orderData = response.data.data;
                    if (orderData.status === '1') {
                        this.$message.success('支付成功');
                        window.location.reload();
                    } else {
                        this.$message.warning('未检测到支付完成，请稍后再试');
                    }
                }
            }
        },

        // 获取支付配置
        getPayConfig() {
            this.$http.post("/apisub.php?act=getPayConfig")
                .then(res => {
                    if(res.data.code == 1) {
                        this.payMethods = res.data.data.payment_methods.split(',');
                        if(this.payMethods.length > 0) {
                            this.payType = this.payMethods[0];
                        }
                        // 添加最低充值金额和支付状态
                        this.minRecharge = res.data.data.min_recharge;
                        this.isPaymentEnabled = res.data.data.is_payment_enabled;
                        // 确保 rechargeRules 是数组
                        try {
                            this.rechargeRules = typeof res.data.data.recharge_rules === 'string' 
                                ? JSON.parse(res.data.data.recharge_rules) 
                                : res.data.data.recharge_rules || [];
                        } catch (e) {
                            console.error('解析充值规则失败:', e);
                            this.rechargeRules = [];
                        }
                    }
                });
        },

        // 获取支付记录
        getPaymentRecords() {
            this.loading = true;
            this.$http.post("/apisub.php?act=getPaymentRecords")
                .then(res => {
                    if (res.data.code === 1) {
                        this.paymentRecords = res.data.data;
                    } else {
                        this.$message.error(res.data.msg);
                    }
                })
                .finally(() => {
                    this.loading = false;
                });
        },

        // 获取支付方式标签类型
        getPayTypeTag(type) {
            const types = {
                'alipay': '',
                'wxpay': 'success',
                'qqpay': 'info'
            };
            return types[type] || '';
        },

        // 获取支付方式名称
        getPayTypeName(type) {
            const names = {
                'alipay': '支付宝',
                'wxpay': '微信支付',
                'qqpay': 'QQ钱包'
            };
            return names[type] || type;
        },
    },
    mounted() {
        this.getUpInfo();
        this.getPayConfig();
        this.getPaymentRecords(); // 获取支付记录
    },
    beforeDestroy() {
        this.stopCheckOrder();
    }
});
</script>

