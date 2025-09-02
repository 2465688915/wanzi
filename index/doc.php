<?php
require_once('shopHead.php');
?>

<div class="app-content-body" id="app">
    <el-card class="box-card">
        <div slot="header" class="clearfix">
            <span>接口文档</span>
        </div>
        
        <!-- 导航菜单 -->
        <el-menu :default-active="activeIndex" mode="horizontal" @select="handleSelect">
            <el-menu-item index="1">获取商城信息</el-menu-item>
            <el-menu-item index="2">查询课程信息</el-menu-item>
            <el-menu-item index="3">创建支付订单</el-menu-item>
            <el-menu-item index="4">查询支付状态</el-menu-item>
        </el-menu>

        <!-- 获取商城信息 -->
        <div class="doc-content" v-show="activeIndex === '1'">
            <h4>1. 获取商城信息</h4>
            
            <h5>基本信息</h5>
            <el-card class="info-card" shadow="hover">
                <el-descriptions :column="1" border>
                    <el-descriptions-item label="接口路径">/shopapi.php?act=getShopInfo</el-descriptions-item>
                    <el-descriptions-item label="请求方式">POST</el-descriptions-item>
                    <el-descriptions-item label="Content-Type">application/json</el-descriptions-item>
                </el-descriptions>
            </el-card>

            <h5>请求参数</h5>
            <el-collapse accordion>
                <el-collapse-item v-for="(item, index) in getShopInfoParams" :key="index" :name="index">
                    <template slot="title">
                        <span class="param-title">{{item.param}}</span>
                    </template>
                    <el-descriptions :column="1" border>
                        <el-descriptions-item label="类型">{{item.type}}</el-descriptions-item>
                        <el-descriptions-item label="必填">{{item.required}}</el-descriptions-item>
                        <el-descriptions-item label="说明">{{item.desc}}</el-descriptions-item>
                    </el-descriptions>
                </el-collapse-item>
            </el-collapse>

            <h5>响应示例</h5>
            <el-card class="code-card" shadow="hover">
                <pre><code class="language-json">{{getShopInfoResponse}}</code></pre>
            </el-card>

            <h5>状态码说明</h5>
            <el-card class="status-card" shadow="hover">
                <el-descriptions :column="1" border>
                    <el-descriptions-item v-for="(item, index) in getShopInfoStatusCodes" 
                        :key="index" 
                        :label="'状态码：' + item.code">
                        {{item.desc}}
                    </el-descriptions-item>
                </el-descriptions>
            </el-card>
        </div>

        <!-- 查询课程信息 -->
        <div class="doc-content" v-show="activeIndex === '2'">
            <h4>2. 查询课程信息</h4>
            
            <h5>基本信息</h5>
            <el-card class="info-card" shadow="hover">
                <el-descriptions :column="1" border>
                    <el-descriptions-item label="接口路径">/shopapi.php?act=queryCourse</el-descriptions-item>
                    <el-descriptions-item label="请求方式">POST</el-descriptions-item>
                    <el-descriptions-item label="Content-Type">application/json</el-descriptions-item>
                </el-descriptions>
            </el-card>

            <h5>请求参数</h5>
            <el-collapse accordion>
                <el-collapse-item v-for="(item, index) in queryCourseParams" :key="index" :name="index">
                    <template slot="title">
                        <span class="param-title">{{item.param}}</span>
                    </template>
                    <el-descriptions :column="1" border>
                        <el-descriptions-item label="类型">{{item.type}}</el-descriptions-item>
                        <el-descriptions-item label="必填">{{item.required}}</el-descriptions-item>
                        <el-descriptions-item label="说明">{{item.desc}}</el-descriptions-item>
                    </el-descriptions>
                </el-collapse-item>
            </el-collapse>

            <h5>响应示例</h5>
            <el-card class="code-card" shadow="hover">
                <pre><code class="language-json">{{queryCourseResponse}}</code></pre>
            </el-card>

            <h5>状态码说明</h5>
            <el-card class="status-card" shadow="hover">
                <el-descriptions :column="1" border>
                    <el-descriptions-item v-for="(item, index) in queryCourseStatusCodes" 
                        :key="index" 
                        :label="'状态码：' + item.code">
                        {{item.desc}}
                    </el-descriptions-item>
                </el-descriptions>
            </el-card>
        </div>

        <!-- 创建支付订单 -->
        <div class="doc-content" v-show="activeIndex === '3'">
            <h4>3. 创建支付订单</h4>
            
            <h5>基本信息</h5>
            <el-card class="info-card" shadow="hover">
                <el-descriptions :column="1" border>
                    <el-descriptions-item label="接口路径">/shopapi.php?act=pay</el-descriptions-item>
                    <el-descriptions-item label="请求方式">POST</el-descriptions-item>
                    <el-descriptions-item label="Content-Type">application/json</el-descriptions-item>
                </el-descriptions>
            </el-card>

            <h5>请求参数</h5>
            <el-collapse accordion>
                <el-collapse-item v-for="(item, index) in payParams" :key="index" :name="index">
                    <template slot="title">
                        <span class="param-title">{{item.param}}</span>
                    </template>
                    <el-descriptions :column="1" border>
                        <el-descriptions-item label="类型">{{item.type}}</el-descriptions-item>
                        <el-descriptions-item label="必填">{{item.required}}</el-descriptions-item>
                        <el-descriptions-item label="说明">{{item.desc}}</el-descriptions-item>
                    </el-descriptions>
                </el-collapse-item>
            </el-collapse>

            <h5>响应示例</h5>
            <el-card class="code-card" shadow="hover">
                <pre><code class="language-json">{{payResponse}}</code></pre>
            </el-card>
        </div>

        <!-- 查询支付状态 -->
        <div class="doc-content" v-show="activeIndex === '4'">
            <h4>4. 查询支付状态</h4>
            
            <h5>基本信息</h5>
            <el-card class="info-card" shadow="hover">
                <el-descriptions :column="1" border>
                    <el-descriptions-item label="接口路径">/shopapi.php?act=serve</el-descriptions-item>
                    <el-descriptions-item label="请求方式">POST</el-descriptions-item>
                    <el-descriptions-item label="Content-Type">application/json</el-descriptions-item>
                </el-descriptions>
            </el-card>

            <h5>响应示例</h5>
            <el-card class="code-card" shadow="hover">
                <pre><code class="language-json">{{serveResponse}}</code></pre>
            </el-card>

            <h5>状态码说明</h5>
            <el-card class="status-card" shadow="hover">
                <el-descriptions :column="1" border>
                    <el-descriptions-item v-for="(item, index) in serveStatusCodes" 
                        :key="index" 
                        :label="'状态码：' + item.code">
                        {{item.desc}}
                    </el-descriptions-item>
                </el-descriptions>
            </el-card>
        </div>
    </el-card>
</div>

<script>
new Vue({
    el: '#app',
    data() {
        return {
            activeIndex: '1',
            getShopInfoParams: [{
                param: 'uid',
                type: 'string',
                required: '是',
                desc: '商家用户ID'
            }],
            getShopInfoResponse: JSON.stringify({
                code: 1,
                msg: {
                    shopmsg: "商城公告信息",
                    shopregister: "0"
                },
                class: [{
                    cid: "1",
                    name: "商品名称",
                    price: 10.00,
                    content: "商品描述"
                }]
            }, null, 4),
            getShopInfoStatusCodes: [{
                code: '1',
                desc: '获取成功'
            }, {
                code: '-1',
                desc: '参数错误/余额不足/密钥未开通/支付配置未生效'
            }],
            queryCourseParams: [{
                param: 'uid',
                type: 'string',
                required: '是',
                desc: '用户ID'
            }, {
                param: 'ptid',
                type: 'string',
                required: '是',
                desc: '平台ID'
            }, {
                param: 'user',
                type: 'string',
                required: '是',
                desc: '账号'
            }, {
                param: 'pass',
                type: 'string',
                required: '是',
                desc: '密码'
            }, {
                param: 'school',
                type: 'string',
                required: '否',
                desc: '学校名称'
            }],
            queryCourseResponse: JSON.stringify({
                code: 200,
                userinfo: "账号 密码",
                info: "丸子丸子丸子丸子",
                data: "课程信息"
            }, null, 4),
            queryCourseStatusCodes: [{
                code: '200',
                desc: '查询成功'
            }, {
                code: '-1',
                desc: '用户不存在/账号被封禁/接口未开通'
            }, {
                code: '-2',
                desc: '平台项目不存在'
            }, {
                code: '0',
                desc: 'uid、平台ID、账号和密码不能为空'
            }],
            payParams: [{
                param: 'uid/yqm',
                type: 'string',
                required: '是',
                desc: '用户ID或邀请码(二选一)'
            }, {
                param: 'ptid',
                type: 'string',
                required: '是',
                desc: '课程ID'
            }, {
                param: 'money',
                type: 'number',
                required: '是',
                desc: '支付金额'
            }, {
                param: 'payment_method',
                type: 'string',
                required: '是',
                desc: '支付方式(wxpay/alipay)'
            }, {
                param: 'user',
                type: 'string',
                required: '是',
                desc: '账号'
            }, {
                param: 'pass',
                type: 'string',
                required: '是',
                desc: '密码'
            }, {
                param: 'school',
                type: 'string',
                required: '否',
                desc: '学校名称'
            }, {
                param: 'kcnames',
                type: 'array',
                required: '是',
                desc: '课程名称列表'
            }],
            payResponse: JSON.stringify({
                code: 200,
                msg: "success",
                qr_code: "支付二维码链接"
            }, null, 4),
            serveResponse: JSON.stringify({
                code: 200,
                msg: "订单已处理完成"
            }, null, 4),
            serveStatusCodes: [{
                code: '200',
                desc: '订单已处理完成'
            }, {
                code: '201',
                desc: '订单正在处理中'
            }, {
                code: '202',
                desc: '支付未完成'
            }, {
                code: '-1',
                desc: '订单不存在/状态异常'
            }]
        }
    },
    methods: {
        handleSelect(key) {
            this.activeIndex = key;
        }
    }
})
</script>

<style>
.doc-content {
    margin-top: 20px;
    padding: 15px;
}

/* 导航菜单样式 */
.el-menu--horizontal {
    border: none !important;
    background: transparent;
    margin-bottom: 20px;
    border-bottom: 2px solid #f0f2f5 !important;
}

.el-menu--horizontal>.el-menu-item {
    height: 40px;
    line-height: 40px;
    font-size: 14px;
    padding: 0 20px;
    margin: 0;
    border-bottom: 2px solid transparent;
}

.el-menu--horizontal>.el-menu-item.is-active {
    border-bottom: 2px solid #409eff !important;
    color: #409eff !important;
    background: transparent !important;
}

.el-menu--horizontal>.el-menu-item:hover {
    background: transparent;
    color: #409eff;
}

/* 卡片样式 */
.info-card, .code-card, .status-card {
    margin-bottom: 15px;
}

.code-card {
    background: #f8f9fa;
}

/* 参数标题样式 */
.param-title {
    font-weight: 500;
    color: #303133;
}

/* 代码块样式 */
pre {
    margin: 0;
    padding: 15px;
    border-radius: 4px;
    overflow-x: auto;
}

code {
    font-family: 'Fira Code', Monaco, Consolas, monospace;
    font-size: 13px;
}

/* 标题样式 */
h4 {
    font-size: 18px;
    font-weight: 500;
    color: #303133;
    margin: 25px 0 15px;
}

h5 {
    font-size: 15px;
    font-weight: 500;
    color: #606266;
    margin: 20px 0 12px;
}

/* 移动端适配 */
@media screen and (max-width: 768px) {
    .doc-content {
        padding: 10px 5px;
    }
    
    .el-menu--horizontal {
        display: flex;
        padding: 0;
        border-bottom: none !important;
    }
    
    .el-menu--horizontal>.el-menu-item {
        flex: 1;
        padding: 0;
        font-size: 13px;
        text-align: center;
        border-bottom: 2px solid transparent;
    }
    
    .el-menu--horizontal>.el-menu-item.is-active {
        border-bottom: 2px solid #409eff !important;
    }
    
    pre {
        font-size: 12px;
        padding: 10px;
    }
    
    .el-descriptions-item__label {
        width: 100px;
    }
}
</style> 