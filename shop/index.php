<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <!-- 引入样式文件 -->
    <link rel="stylesheet" href="https://fastly.jsdelivr.net/npm/vant@2.12/lib/index.css"/>
    <style>
        /* 底部固定按钮样式 */
        .bottom-button {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            padding: 12px 16px;
            background: #fff;
            box-shadow: 0 -2px 8px rgba(0,0,0,0.06);
            display: flex;
            gap: 12px;
        }
        .bottom-button .van-button {
            flex: 1;
            margin: 0;
        }
        .steps-wrap {
            padding: 16px;
            background: #ffffff;
        }

        .steps-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: relative;
        }

        .step-item {
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            position: relative;
        }

        .step-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #ddd;
            margin-bottom: 8px;
        }

        .step-label {
            font-size: 12px;
            color: #999;
            white-space: nowrap;
        }

        /* 激活状态 */
        .step-item.active .step-dot {
            background: #1989fa;
        }

        .step-item.active .step-label {
            color: #1989fa;
        }

        /* 完成状态 */
        .step-item.completed .step-dot {
            background: #1989fa;
        }

        .step-item.completed .step-label {
            color: #1989fa;
        }

        .main-content {
            padding: 16px;
            margin-top: 0;
        }

        .course-list {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 12px;
            padding: 4px;
            margin: 0 -4px;
        }

        .course-card {
            background: #ffffff;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
            transition: transform 0.3s ease;
        }

        .course-card:hover {
            transform: translateY(-2px);
        }

        .course-item {
            padding: 16px;
        }

        .course-name {
            font-size: 16px;
            font-weight: bold;
            color: #323233;
            margin-bottom: 8px;
            line-height: 1.4;
        }

        .course-desc {
            font-size: 14px;
            color: #969799;
            margin-bottom: 12px;
            line-height: 1.5;
            display: -webkit-box;
            -webkit-box-orient: vertical;
            -webkit-line-clamp: 2;
            overflow: hidden;
        }

        .course-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .course-price {
            font-size: 18px;
            color: #ee0a24;
            font-weight: bold;
        }

        .course-price::before {
            content: '¥';
            font-size: 14px;
        }

        .view-more {
            text-align: center;
            padding: 20px 0;
        }

        .step-content {
            background: #ffffff;
            border-radius: 8px;
            padding: 16px;
            margin-bottom: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
        }

        .selected-product {
            padding: 12px 0;
        }

        .product-name {
            font-size: 16px;
            font-weight: bold;
            margin-bottom: 8px;
        }

        .product-desc {
            font-size: 14px;
            color: #969799;
            margin-bottom: 8px;
        }

        .product-price {
            color: #ee0a24;
            font-size: 16px;
            font-weight: bold;
        }

        .payment-qr-container {
            padding: 24px;
            text-align: center;
        }

        .payment-header {
            margin-bottom: 20px;
        }

        .payment-amount {
            font-size: 24px;
            font-weight: bold;
            color: #323233;
            margin-bottom: 8px;
        }

        .payment-type {
            font-size: 14px;
            color: #969799;
        }

        .payment-qr {
            width: 200px;
            height: 200px;
            margin: 0 auto 20px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .payment-qr img {
            max-width: 100%;
            height: auto;
        }

        .payment-tips {
            color: #323233;
            font-size: 14px;
        }

        .sub-tip {
            color: #969799;
            font-size: 12px;
            margin-top: 4px;
        }

        .success-page {
            padding: 40px 16px;
        }

        .success-content {
            text-align: center;
        }

        .success-info {
            margin: 16px 0;
        }

        .success-title {
            font-size: 18px;
            font-weight: bold;
            color: #323233;
            margin-bottom: 8px;
        }

        .success-desc {
            font-size: 14px;
            color: #969799;
        }

        .back-home {
            margin-top: 24px;
        }

        
    </style>
</head>
<body>
    <div id="app" v-cloak>
        <title>{{shopInfo.msg.shopname}}</title>
        <!-- 公告栏 -->
        <van-notice-bar
            left-icon="volume-o"
            :scrollable="true"
            :text="shopInfo.msg.shopmsg"
            style="border-radius: 0; margin: 8px 16px; box-shadow: 0 2px 8px rgba(0,0,0,0.05);"
        >
            <template #left-icon>
                <van-icon 
                    name="volume-o" 
                    style="margin-right: 8px; color: #1989fa;"
                />
            </template>
        </van-notice-bar>
        <!-- 步骤-->
        <div class="steps-wrap">
            <div class="steps-container">
                <div class="step-item" 
                    v-for="(step, index) in steps" 
                    :key="index"
                    :class="{
                        'active': currentStep === index,
                        'completed': currentStep > index
                    }"
                >
                    <div class="step-dot"></div>
                    <div class="step-label">{{step}}</div>
                </div>
            </div>
        </div>

        <!-- 调整主内容区域的margin-top -->
        <div class="main-content">
            <!-- 第一步：商品列表 -->
            <div v-show="currentStep === 0">
                <div class="search-box">
                    <van-search
                        v-model="searchKey"
                        placeholder="请输入关键词，默认展示10个，搜索可以搜更多"
                        shape="round"
                        background="#ffffff"
                    ></van-search>
                </div>

                <div v-if="loading" style="text-align: center; padding: 20px;">
                    <van-loading type="spinner"></van-loading>
                </div>
                
                <div v-else-if="!shopInfo.class || shopInfo.class.length === 0" style="text-align: center; padding: 50px 0;">
                    <van-empty description="暂无课程"></van-empty>
                </div>
                
                <div v-else class="course-list">
                    <div v-for="item in filteredShopList" :key="item.cid" class="course-card">
                        <div class="course-item">
                            <div class="course-name">{{item.name || '未命名课程'}}</div>
                            <div class="course-desc">{{item.content || '暂无描述'}}</div>
                            <div class="course-footer">
                                <div class="course-price">{{(item.price || 0).toFixed(2)}}</div>
                                <van-button 
                                    round 
                                    type="danger" 
                                    size="small"
                                    @click="selectCourse(item)"
                                >
                                    开始学习
                                </van-button>
                            </div>
                        </div>
                    </div>
                    
                    <!-- 添加查看更多按钮 -->
                    <div v-if="!searchKey && !showAll && shopInfo.class.length > pageSize" 
                         class="view-more">
                        <van-button 
                            plain 
                            type="primary" 
                            size="small" 
                            @click="showAll = true"
                        >
                            查看更多
                        </van-button>
                    </div>
                </div>
            </div>

            <!-- 第二步：账号信息 -->
            <div v-show="currentStep === 1" class="step-content">
                <!-- 添加课程信息展示 -->
                <van-cell-group title="课程信息">
                    <van-cell>
                        <template #title>
                            <div class="selected-product">
                                <div class="product-name">{{selectedCourse.name}}</div>
                                <div class="product-desc">{{selectedCourse.content}}</div>
                                <div class="product-price">¥{{Number(selectedCourse.price).toFixed(2)}}</div>
                            </div>
                        </template>
                    </van-cell>
                </van-cell-group>

                <van-form @submit="onSubmitAccount">
                    <van-field
                        v-model="orderForm.school"
                        label="学校"
                        placeholder="请填写学校名称"
                        :rules="[{ required: true }]"
                    ></van-field>
                    <van-field
                        v-model="orderForm.username"
                        label="账号"
                        placeholder="请填写账号"
                        :rules="[{ required: true }]"
                    ></van-field>
                    <van-field
                        v-model="orderForm.password"
                        label="密码"
                        placeholder="请填写密码"
                        :rules="[{ required: true}]"
                    ></van-field>
                    <div style="margin: 16px; display: flex; gap: 12px;">
                        <van-button round block plain type="default" @click="prevStep">
                            返回上一步
                        </van-button>
                        <van-button round block type="primary" native-type="submit" :loading="querying" :disabled="querying">
                            {{ querying ? '查询中...' : '查询课程' }}
                        </van-button>
                    </div>
                </van-form>
            </div>

            <!-- 第三步：课程选择 -->
            <div v-show="currentStep === 2" class="step-content">
                <div class="course-selection">
                    <!-- 添加标题和搜索框 -->
                    <div class="course-header">
                        <div class="search-box">
                            <van-search
                                v-model="searchKey"
                                placeholder="请输入课程名称"
                                shape="round"
                                background="#ffffff"
                            ></van-search>
                        </div>
                    </div>

                    <!-- 课程列表 -->
                    <div class="course-list-container">
                        <van-checkbox-group v-model="selectedCourseIds">
                            <van-cell-group>
                                <van-cell
                                    v-for="course in filteredCourses"
                                    :key="course.id"
                                    :title="course.name"
                                    clickable
                                    @click="toggleSelection(course.name)"
                                >
                                    <template #right-icon>
                                        <van-checkbox :name="course.name" ref="checkboxes" />
                                    </template>
                                </van-cell>
                            </van-cell-group>
                        </van-checkbox-group>

                        <!-- 空状态 -->
                        <van-empty 
                            v-if="!querying && filteredCourses.length === 0" 
                            description="暂无匹配课程"
                        />
                    </div>

                    <!-- 底部按钮 -->
                    <div class="bottom-button">
                        <van-button round block plain type="default" @click="prevStep">
                            返回上一步
                        </van-button>
                        <van-button 
                            round 
                            block 
                            type="primary" 
                            :disabled="selectedCourseIds.length === 0"
                            @click="confirmCourseSelection"
                        >
                            确认选择 (已选{{selectedCourseIds.length}}门)
                        </van-button>
                    </div>
                </div>
            </div>

            <!-- 第四步：支付确认 -->
            <div v-show="currentStep === 3" class="step-content">
                <!-- 选中的课程列表 -->
                <van-cell-group title="已选课程">
                    <van-cell 
                        v-for="course in selectedCourseInfo" 
                        :key="course.id"
                        :title="course.name"
                    />
                </van-cell-group>
                
                <!-- 订单信息 -->
                <van-cell-group title="学习信息">
                    <van-cell title="学校" :value="orderForm.school"></van-cell>
                    <van-cell title="账号" :value="orderForm.username"></van-cell>
                    <van-cell title="总价" :value="`¥${selectedCourse.price}`"></van-cell>
                </van-cell-group>

                <!-- 支付按钮 -->
                <div style="margin: 16px; display: flex; gap: 12px;">
                    <van-button round block plain type="default" @click="prevStep">
                        上一步
                    </van-button>
                    <van-button round block type="primary" @click="startWithAlipay" :loading="submitting">
                        支付宝
                    </van-button>
                    <van-button round block type="info" @click="startWithWechat" :loading="submitting">
                        微信
                    </van-button>
                </div>

                <!-- 支付二维码弹层 -->
                <van-popup v-model="showPayQR" closeable round>
                    <div class="payment-qr-container">
                        <div class="payment-header">
                            <div class="payment-amount">
                                ¥{{selectedCourse.price}}
                            </div>
                            <div class="payment-type">
                                {{paymentMethod === 'alipay' ? '支付宝支付' : '微信支付'}}
                            </div>
                        </div>
                        <div class="payment-qr">
                            <img v-if="qrCodeUrl" :src="`/qrcode.php?text=${encodeURIComponent(qrCodeUrl)}`" alt="支付二维码">
                            <van-loading v-else type="spinner" size="24px" />
                        </div>
                        <div class="payment-tips">
                            <p>请使用{{paymentMethod === 'alipay' ? '支付宝' : '微信'}}扫码支付</p>
                            <p class="sub-tip">支付完成后将自动处理</p>
                        </div>
                    </div>
                </van-popup>
            </div>

            <!-- 第五步：支付成功 -->
            <div v-show="currentStep === 4" class="step-content success-page">
                <div class="success-content">
                    <van-empty>
                        <template #image>
                            <van-icon name="checked" color="#07c160" size="48" />
                        </template>
                        <template #description>
                            <div class="success-info">
                                <p class="success-title">支付成功</p>
                                <p class="success-desc">已安排执行任务，请耐心等待</p>
                            </div>
                        </template>
                        <van-button 
                            round 
                            type="primary" 
                            class="back-home" 
                            @click="backToHome">
                            返回首页
                        </van-button>
                    </van-empty>
                </div>
            </div>
        </div>
    </div>

    <!-- 引入 Vue 和 Vant 的 JS 文件 -->
    <script src="https://fastly.jsdelivr.net/npm/vue@2.6/dist/vue.min.js"></script>
    <script src="https://fastly.jsdelivr.net/npm/vant@2.12/lib/vant.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>
    <script>
        new Vue({
            el: '#app',
            data: {
                currentStep: 0,
                searchKey: '',
                loading: false,
                submitting: false,
                shopInfo: {
                    msg: {
                        shopmsg: '',
                        shopname: '',
                        shopregister: '0'
                    },
                    class: []  // 初始化为空数组
                },
                selectedCourse: {  // 初始化为空对象，包含所需属性
                    name: '',
                    price: 0,
                    content: ''
                },
                orderForm: {
                    school: '',
                    username: '',
                    password: ''
                },
                courseList: [], // 存储查询到的课程列表
                selectedCourseInfo: null, // 存储选中的具体课程信息
                querying: false, // 查询课程时的loading状态
                selectedCourseIds: [], // 改为存储课程名称而不是ID
                showPayQR: false,
                paymentMethod: '',
                qrCodeUrl: '',
                paymentPollingInterval: null,
                pageSize: 10,  // 每页显示数量
                showAll: false, // 是否显示全部
                steps: ['选择类别', '账号信息', '选择课程', '确认学习', '开始学习']
            },
            computed: {
                filteredShopList() {
                    let result = this.shopInfo.class;
                    
                    // 如果有搜索关键词，从所有课程中搜索
                    if (this.searchKey) {
                        const key = this.searchKey.toLowerCase();
                        return result.filter(item => 
                            item.name.toLowerCase().includes(key) || 
                            (item.content && item.content.toLowerCase().includes(key))
                        );
                    }
                    
                    // 如果没有搜索，且不是显示全部，则只显示前10个
                    if (!this.showAll) {
                        result = result.slice(0, this.pageSize);
                    }
                    
                    return result;
                },
                filteredCourses() {
                    if (!this.searchKey) return this.courseList;
                    const key = this.searchKey.toLowerCase();
                    return this.courseList.filter(course => 
                        course.name.toLowerCase().includes(key)
                    );
                }
            },
            created() {
                this.loadShopInfo();
            },
            methods: {
                loadShopInfo() {
                    const urlParams = new URLSearchParams(window.location.search);
                    const yqm = urlParams.get('yqm');
                    const uid = urlParams.get('uid');
                    
                    this.loading = true;
                    
                    axios.post(`../shopapi.php?act=getShopInfo`,{
                        yqm: yqm,
                        uid: uid
                    })
                        .then(res => {
                            if (res.data.code === 1) {
                                this.shopInfo = {
                                    msg: {
                                        shopmsg: res.data.msg.shopmsg,
                                        shopregister: res.data.msg.shopregister,
                                        shopname: res.data.msg.shopname
                                    },
                                    class: res.data.class
                                };
                            } else {
                                this.$toast.fail(res.data.msg || '获取学习中心信息失败');
                            }
                        })
                        .catch(err => {
                            this.$toast.fail('网络错误');
                            console.error('API错误：', err);
                        })
                        .finally(() => {
                            this.loading = false;
                        });
                },
                selectCourse(course) {
                    if (course) {
                        this.selectedCourse = { 
                            ...course,
                            originalPrice: Number(course.price), // 保存原始单价
                            price: Number(course.price) * (this.selectedCourseIds?.length || 1) // 计算总价
                        };
                        this.currentStep = 1;
                    }
                },
                onSubmitAccount() {
                    const urlParams = new URLSearchParams(window.location.search);
                    const yqm = urlParams.get('yqm');
                    const uid = urlParams.get('uid');
                    
                    this.querying = true;
                    this.$toast.loading({
                        message: '查询中...',
                        forbidClick: true,
                        duration: 0
                    });
                    
                    axios.post("../shopapi.php?act=queryCourse", {
                        yqm: yqm,
                        uid: uid,
                        cid: this.selectedCourse.cid,
                        school: this.orderForm.school,
                        user: this.orderForm.username,
                        pass: this.orderForm.password
                    })
                    .then(res => {
                        if (res.data.code === 200) {
                            if (res.data.data !== null && res.data.data !== undefined) {
                                this.courseList = (res.data.data || []).map(course => ({
                                    id: course.id,
                                    name: course.name
                                }));
                                if (this.courseList.length > 0) {
                                    this.currentStep = 2;
                                    this.selectedCourseIds = [];
                                    this.$toast.success('查询成功');
                                } else {
                                    this.$toast('未找到可选课程');
                                }
                            } else {
                                this.$toast.fail(res.data.msg || '查询课程失败');
                            }
                        } else {
                            this.$toast.fail(res.data.msg || '查询失败');
                        }
                    })
                    .catch(err => {
                        console.error('查询课程错误：', err);
                        this.$toast.fail('网络错误，请重试');
                    })
                    .finally(() => {
                        this.querying = false;
                        this.$toast.clear();
                    });
                },
                submitOrder() {
                    // 这里添加提交课程的逻辑，需要包含所有选中的课程
                    const orderData = {
                        courses: this.selectedCourseInfo,
                        school: this.orderForm.school,
                        username: this.orderForm.username,
                        password: this.orderForm.password,
                        totalPrice: this.selectedCourse.price
                    };
                    console.log('提交课程数据：', orderData);
                    // ... 提交课程的代码
                },
                prevStep() {
                    if (this.currentStep === 2) {
                        this.currentStep = 1;
                        // 返回时更新价格
                        this.selectedCourse = {
                            ...this.selectedCourse,
                            price: (this.selectedCourse.originalPrice * this.selectedCourseIds.length).toFixed(2)
                        };
                    } else if (this.currentStep === 1) {
                        this.currentStep = 0;
                        this.orderForm = {
                            school: '',
                            username: '',
                            password: ''
                        };
                    } else if (this.currentStep === 3) {
                        this.currentStep = 2;
                    }
                },
                nextStep() {
                    if (this.currentStep < 4) {
                        this.currentStep++;
                    }
                },
                // 切换选择状态
                toggleSelection(courseName) {
                    const index = this.selectedCourseIds.indexOf(courseName);
                    if (index === -1) {
                        this.selectedCourseIds.push(courseName);
                    } else {
                        this.selectedCourseIds.splice(index, 1);
                    }
                },
                // 确认课程选择
                confirmCourseSelection() {
                    if (this.selectedCourseIds.length === 0) {
                        this.$toast('请至少选择一个课程');
                        return;
                    }
                    
                    const selectedCourses = this.courseList.filter(course => 
                        this.selectedCourseIds.includes(course.name)
                    );
                    
                    this.selectedCourseInfo = selectedCourses;
                    // 更新总价为：原始单价 × 选中的课程数量
                    this.selectedCourse = {
                        ...this.selectedCourse,
                        price: (this.selectedCourse.originalPrice * this.selectedCourseIds.length).toFixed(2)
                    };
                    this.nextStep();
                },
                startWithAlipay() {
                    this.paymentMethod = 'alipay';
                    this.processPayment();
                },
                startWithWechat() {
                    this.paymentMethod = 'wxpay';
                    this.processPayment();
                },
                processPayment() {
                    const urlParams = new URLSearchParams(window.location.search);
                    const yqm = urlParams.get('yqm');
                    const uid = urlParams.get('uid');
                    
                    // 构造课程信息数组
                    const kcname = this.selectedCourseInfo.map(course => ({
                        id: course.id,
                        name: course.name
                    }));
                    
                    const payData = {
                        yqm: yqm,
                        uid: uid,
                        cid: this.selectedCourse.cid,
                        school: this.orderForm.school,
                        user: this.orderForm.username,
                        pass: this.orderForm.password,
                        kcname: kcname,
                        money: this.selectedCourse.price,
                        payment_method: this.paymentMethod
                    };

                    this.submitting = true;
                    this.$toast.loading({
                        message: '正在生成支付二维码...',
                        forbidClick: true,
                        duration: 0
                    });

                    axios.post("../shopapi.php?act=pay", payData)
                        .then(res => {
                            if (res.data.code === 200 && res.data.qr_code) {
                                this.qrCodeUrl = res.data.qr_code;
                                this.showPayQR = true;
                                this.startPaymentPolling(payData);
                            } else {
                                this.$toast.fail(res.data.msg || '获取支付二维码失败');
                            }
                        })
                        .catch(err => {
                            console.error('支付请求错误：', err);
                            this.$toast.fail('支付请求失败，请重试');
                        })
                        .finally(() => {
                            this.submitting = false;
                            this.$toast.clear();
                        });
                },
                startPaymentPolling(payData) {
                    if (this.paymentPollingInterval) {
                        clearInterval(this.paymentPollingInterval);
                    }

                    this.paymentPollingInterval = setInterval(() => {
                        axios.post("../shopapi.php?act=serve", payData)
                            .then(res => {
                                if (res.data.code === 200) {
                                    clearInterval(this.paymentPollingInterval);
                                    this.showPayQR = false;
                                    this.$toast.success('支付成功');
                                    
                                    // 保存用户名用于查询
                                    this.username = payData.user;
                                    // 进入学习成功页面
                                    this.currentStep = 4;
                                }
                            })
                            .catch(err => {
                                console.error('查询支付状态错误：', err);
                            });
                    }, 3000);
                },
                resetForm() {
                    this.selectedCourse = {
                        name: '',
                        price: 0,
                        content: ''
                    };
                    this.orderForm = {
                        school: '',
                        username: '',
                        password: ''
                    };
                    this.selectedCourseIds = [];
                    this.selectedCourseInfo = null;
                    this.qrCodeUrl = '';
                },
                backToHome() {
                    // 重置所有数据
                    this.resetForm();
                    this.currentStep = 0;
                    this.showAll = false;
                    this.searchKey = '';
                },
            },
            beforeDestroy() {
                if (this.paymentPollingInterval) {
                    clearInterval(this.paymentPollingInterval);
                }
            }
        });
    </script>
</body>
</html>