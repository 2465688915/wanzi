<?php
$title='系统设置';
require_once('head.php');

if($userrow['uid']!=1){
	alert("你来错地方了","index.php");
}
?>

<div class="app-content-body" id="add">
    <el-container>
        <el-main>
            <el-card class="box-card">
                <div slot="header" class="clearfix">
                    <span>系统设置</span>
                </div>
                
                <el-form :model="formData" ref="form" label-width="120px" class="form-horizontal" id="form-web">
                    <el-tabs v-model="activeTab">
                        <el-tab-pane label="网站配置" name="wzpz">
                            <el-form-item label="站点名字">
                                <el-input v-model="formData.sitename" placeholder="请输入站点名字"></el-input>
                            </el-form-item>
                            <el-form-item label="SEO关键词">
                                <el-input v-model="formData.keywords" placeholder="请输入站点名字"></el-input>
                            </el-form-item>
                            <el-form-item label="SEO介绍">
                                <el-input v-model="formData.description" placeholder="请输入站点名字"></el-input>
                            </el-form-item>
                            <el-form-item label="公告">
                                <el-input type="textarea" v-model="formData.notice" rows="3"></el-input>
                            </el-form-item>
                        </el-tab-pane>
                        <el-tab-pane label="代理配置" name="dlpz">
                            <el-form-item label="是否允许邀请码注册">
                                <el-select v-model="formData.user_yqzc" placeholder="请选择">
                                    <el-option value="1" label="1_允许"></el-option>
                                    <el-option value="0" label="0_拒绝"></el-option>
                                </el-select>
                            </el-form-item>	
                            <el-form-item label="是否允许后台开户">
                                <el-select v-model="formData.user_htkh" placeholder="请选择">
                                    <el-option value="1" label="1_允许"></el-option>
                                    <el-option value="0" label="0_拒绝"></el-option>
                                </el-select>
                            </el-form-item>
                            <el-form-item label="代理开通价格">
                                <el-input v-model="formData.user_ktmoney" placeholder=""></el-input>
                            </el-form-item>
                        </el-tab-pane>
                        <el-tab-pane label="API配置" name="ckpz">
                            <el-form-item label="是否开启API调用功能">
                                <el-select v-model="formData.settings" placeholder="请选择">
                                    <el-option value="1" label="开启API调用"></el-option>
                                    <el-option value="0" label="关闭API调用"></el-option>
                                </el-select>
                            </el-form-item>
                            <el-form-item label="API调用扣费限制(单位:%)">
                                <el-input v-model="formData.api_proportion" placeholder="请输入API调用比例扣费限制比例（单位：%）"></el-input>
                            </el-form-item>
                            <el-form-item label="API查课余额限制(单位:元)">
                                <el-input v-model="formData.api_ck" placeholder="请输入API查课余额限制金额"></el-input>
                            </el-form-item>
                            <el-form-item label="API下单余额限制(单位:元)">
                                <el-input v-model="formData.api_xd" placeholder="请输入API下单余额限制金额"></el-input>
                            </el-form-item>
                            <el-form-item label="API同步随机时间限制(单位:分钟)">
                                <el-input v-model="formData.api_tongb" placeholder="限制的最小值建议1：限制同步频率最短60秒一次"></el-input>
                            </el-form-item>
                            <el-form-item label="API同步随机时间限制(单位:分钟)">
                                <el-input v-model="formData.api_tongbc" placeholder="限制的最大值建议3：限制同步频率最高180秒一次"></el-input>
                            </el-form-item>
                        </el-tab-pane>
                        <el-tab-pane label="功能设置" name="khcz">
                            <el-form-item label="是否开启跨户充值功能">
                                <el-select v-model="formData.khkg" placeholder="请选择">
                                    <el-option value="1" label="开启跨户充值"></el-option>
                                    <el-option value="0" label="关闭跨户充值"></el-option>
                                </el-select>
                            </el-form-item>
                            <el-form-item label="余额大于等于多少开启跨户">
                                <el-input v-model="formData.khyue" placeholder="跨户充值余额限制"></el-input>
                            </el-form-item>
                            <el-form-item label="是否开启签到功能">
                                <el-select v-model="formData.sign_in_switch" placeholder="请选择">
                                    <el-option value="1" label="开启签到"></el-option>
                                    <el-option value="0" label="关闭签到"></el-option>
                                </el-select>
                            </el-form-item>
                            <el-form-item label="签到最低余额限制">
                                <el-input v-model="formData.sign_in_limit" placeholder="签到最低余额限制"></el-input>
                            </el-form-item>
                            <el-form-item label="签到最小获得金额">
                                <el-input v-model="formData.sign_in_min" placeholder="签到最小获得金额"></el-input>
                            </el-form-item>
                            <el-form-item label="签到最大获得金额">
                                <el-input v-model="formData.sign_in_max" placeholder="签到最大获得金额"></el-input>
                            </el-form-item>
                        </el-tab-pane>
                        <el-tab-pane label="充值赠送规则" name="czzsr">
                            <el-form-item label="充值赠送规则">
                                <div class="rules-tip" style="color: #f56c6c; margin-bottom: 10px;">
                                    提示：请确保充值金额从小到大排列
                                </div>
                                <div v-for="(rule, index) in formData.recharge_rules" :key="index" class="recharge-rule-item">
                                    <el-input v-model="rule.amount" placeholder="充值金额" class="rule-input">
                                        <template slot="prepend">充值满</template>
                                        <template slot="append">元</template>
                                    </el-input>
                                    <el-input v-model="rule.rate" placeholder="到账倍数" class="rule-input">
                                        <template slot="prepend">到账</template>
                                        <template slot="append">倍数</template>
                                    </el-input>
                                    <el-button type="danger" icon="el-icon-delete" class="delete-button" @click="removeRule(index)">删除</el-button>
                                </div>
                                <div class="add-rule">
                                    <el-button type="primary" icon="el-icon-plus" @click="addRule">添加规则</el-button>
                                </div>
                            </el-form-item>
                        </el-tab-pane>
                        <el-tab-pane label="支付配置" name="zfpz">
                            <el-form-item label="支付商户ID">
                                <el-input v-model="formData.epay_pid" placeholder="请输入码支付商户ID"></el-input>
                            </el-form-item>
                            <el-form-item label="支付密钥">
                                <el-input v-model="formData.epay_key" placeholder="请输入码支付密钥"></el-input>
                            </el-form-item>
                            <el-form-item label="支付接口地址">
                                <el-input v-model="formData.epay_api" placeholder="请输入码支付接口地址，以http或https开头"></el-input>
                            </el-form-item>
                            <el-form-item label="支付方式">
                                <el-checkbox-group v-model="formData.payment_methods">
                                    <div class="payment-methods-group">
                                        <el-checkbox label="alipay">支付宝</el-checkbox>
                                        <el-checkbox label="wxpay">微信支付</el-checkbox>
                                        <el-checkbox label="qqpay">QQ钱包</el-checkbox>
                                    </div>
                                </el-checkbox-group>
                            </el-form-item>
                            <el-form-item label="最低充值金额">
                                <el-input v-model="formData.min_recharge" placeholder="请输入最低充值金额"></el-input>
                            </el-form-item>
                            <el-form-item label="是否开启支付">
                                <el-select v-model="formData.is_payment_enabled" placeholder="请选择">
                                    <el-option value="1" label="开启"></el-option>
                                    <el-option value="0" label="关闭"></el-option>
                                </el-select>
                            </el-form-item>
                        </el-tab-pane>
                    </el-tabs>

                    <div class="form-footer">
                        <el-button type="primary" @click="submitForm" :loading="loading">保存设置</el-button>
                    </div>
                </el-form>
            </el-card>
        </el-main>
    </el-container>
</div>

<?php require_once("footer.php");?>

<script>
new Vue({
	el:"#add",
	data() {
		return {
			activeTab: 'wzpz',
			formData: {
				sitename: '<?=$conf['sitename']?>',
				keywords: '<?=$conf['keywords']?>',
				description: '<?=$conf['description']?>',
				logo: '<?=$conf['logo']?>',
				notice: `<?=$conf['notice']?>`,
				sjqykg: '<?=$conf['sjqykg']?>',
				user_yqzc: '<?=$conf['user_yqzc']?>',
				user_htkh: '<?=$conf['user_htkh']?>',
				user_ktmoney: '<?=$conf['user_ktmoney']?>',
				zdpay: '<?=$conf['zdpay']?>',
				is_qqpay: '<?=$conf['is_qqpay']?>',
				is_wxpay: '<?=$conf['is_wxpay']?>',
				is_alipay: '<?=$conf['is_alipay']?>',
				epay_pid: '<?=$conf['epay_pid']?>',
				epay_key: '<?=$conf['epay_key']?>',
				epay_api: '<?=$conf['epay_api']?>',
				settings: '<?=$conf['settings']?>',
				api_proportion: '<?=$conf['api_proportion']?>',
				api_ck: '<?=$conf['api_ck']?>',
				api_xd: '<?=$conf['api_xd']?>',
				api_tongb: '<?=$conf['api_tongb']?>',
				api_tongbc: '<?=$conf['api_tongbc']?>',
				khkg: '<?=$conf['khkg']?>',
				khyue: '<?=$conf['khyue']?>',
				sign_in_switch: '<?=$conf['sign_in_switch']?>',
				sign_in_limit: '<?=$conf['sign_in_limit']?>',
				sign_in_min: '<?=$conf['sign_in_min']?>',
				sign_in_max: '<?=$conf['sign_in_max']?>',
				payment_methods: JSON.parse('<?=json_encode(explode(",", $conf["payment_methods"]))?>'),
				min_recharge: '<?=$conf['min_recharge']?>',
				is_payment_enabled: '<?=$conf['is_payment_enabled']?>',
				recharge_rules: JSON.parse('<?=isset($conf["recharge_rules"]) ? $conf["recharge_rules"] : "[]"?>'),
				version: '<?=$conf['version']?>',
			},
			loading: false,
			versionInfo: {
				hasUpdate: false,
				latestVersion: '' // 初始化为空
			}
		}
	},
	mounted() {
	},
	methods:{
		submitForm() {
			this.loading = true;
			const formData = {
				...this.formData,
				payment_methods: this.formData.payment_methods.join(','),
				recharge_rules: JSON.stringify(this.formData.recharge_rules)
			};
			
			this.$refs.form.validate((valid) => {
				if (valid) {
					this.$http.post("/apisub.php?act=webset", formData).then(response => {
						this.loading = false;
						if(response.data.code == 1) {
							this.$message({
								type: 'success',
								message: response.data.msg
							});
							setTimeout(() => {
								window.location.reload();
							}, 1500);
						} else {
							this.$message.error(response.data.msg);
						}
					}).catch(error => {
						this.loading = false;
						this.$message.error('提交失败,请重试');
					});
				}
			});
		},
		addRule() {
			this.formData.recharge_rules.push({
				amount: '',
				multiplier: ''
			});
		},
		removeRule(index) {
			this.formData.recharge_rules.splice(index, 1);
		},

	}
});
</script>
<style>
.el-select {
    width: 100%;
}
.el-card {
    box-shadow: 0 2px 12px 0 rgba(0,0,0,.1);
    border-radius: 4px;
    border: none;
    margin-bottom: 20px;
}
.el-card__header {
    padding: 15px 20px;
    border-bottom: 1px solid #EBEEF5;
    box-sizing: border-box;
}
.clearfix span {
    font-size: 16px;
    font-weight: 500;
    color: #303133;
}
.el-form {
    padding: 20px;
}
.el-form-item {
    margin-bottom: 22px;
}
.form-footer {
    margin-top: 20px;
    text-align: center;
}
.el-button--primary {
    padding: 10px 24px;
}
.el-tabs__nav-wrap::after {
    height: 1px;
}
.el-input__inner, .el-textarea__inner {
    border-radius: 4px;
}
.recharge-rule-item {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 20px;
}
.rule-input {
    flex: 1;
}
.rule-input .el-input-group__prepend,
.rule-input .el-input-group__append {
    padding: 0 10px;
}
.delete-button {
    margin-left: 10px;
}
.add-rule {
    margin-top: 10px;
}
.version-info {
    display: flex;
    align-items: center;
}
.payment-methods-group {
    display: flex;
    flex-wrap: wrap;
    gap: 20px;
}

.payment-methods-group .el-checkbox {
    margin-right: 0;
}

@media screen and (max-width: 768px) {
    .recharge-rule-item {
        flex-direction: column;
        align-items: flex-start;
    }
    
    .rule-input {
        width: 100%;
    }

    .delete-button {
        margin-left: 0;
        margin-top: 10px;
    }

    .payment-methods-group {
        flex-direction: column;
        gap: 15px;
    }
}
</style>