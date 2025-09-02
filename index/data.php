<?php
include('head.php');
if ($userrow['uid'] != 1) {
	exit("<script language='javascript'>window.location.href='login.php';</script>");
}
?>

<div class="app-content-body">
	<div class="wrapper-md" id="dataStats">
		<!-- 数据统计卡片行 -->
		<el-row :gutter="20">
			<el-col :xs="12" :sm="12" :md="6" :lg="6" :xl="6">
				<el-card shadow="hover" class="data-card">
					<div class="data-content">
						<div class="data-label">总用户数</div>
						<div class="data-value">
							<?php
							$totalUsers = $DB->count("select count(*) from qingka_wangke_user ");
							echo $totalUsers;
							?> <span>人</span>
						</div>
					</div>
				</el-card>
			</el-col>
			<el-col :xs="12" :sm="12" :md="6" :lg="6" :xl="6">
				<el-card shadow="hover" class="data-card">
					<div class="data-content">
						<div class="data-label">今日新增用户</div>
						<div class="data-value">
							<?php
							$newUsers = $DB->count("select count(*) from qingka_wangke_user where addtime>'$jtdate'");
							echo $newUsers;
							?> <span>人</span>
						</div>
					</div>
				</el-card>
			</el-col>
			<el-col :xs="12" :sm="12" :md="6" :lg="6" :xl="6">
				<el-card shadow="hover" class="data-card">
					<div class="data-content">
						<div class="data-label">今日订单</div>
						<div class="data-value">
							<?php
							$todayOrders = $DB->count("select count(*) from qingka_wangke_order where addtime>'$jtdate'");
							echo $todayOrders;
							?> <span>条</span>
						</div>
					</div>
				</el-card>
			</el-col>
			<el-col :xs="12" :sm="12" :md="6" :lg="6" :xl="6">
				<el-card shadow="hover" class="data-card">
					<div class="data-content">
						<div class="data-label">今日销售额</div>
						<div class="data-value">
							<?php
							$todaySales = 0;
							$salesQuery = $DB->query("select * from qingka_wangke_order where addtime>'$jtdate'");
							while ($sale = $DB->fetch($salesQuery)) {
								$todaySales += $sale['fees'];
							}
							echo $todaySales;
							?> <span>元</span>
						</div>
					</div>
				</el-card>
			</el-col>
		</el-row>

		<!-- 平台统计表格 -->
		<el-card class="box-card mt-20">
			<div slot="header" class="clearfix">
				<span class="card-title">平台数据统计（TOP 10）</span>
			</div>
			<el-table 
				:data="platformData" 
				stripe 
				style="width: 100%"
				:size="isMobile ? 'mini' : 'medium'"
			>
				<el-table-column prop="id" label="ID" width="80"></el-table-column>
				<el-table-column prop="name" label="平台名称" min-width="120"></el-table-column>
				<el-table-column prop="todayOrders" label="今日单量" min-width="90"></el-table-column>
				<el-table-column prop="totalOrders" label="总单量" min-width="90"></el-table-column>
			</el-table>
			<?php
			$platformQuery = $DB->query("select cid,name from qingka_wangke_class where status!=0 order by cid limit 10");
			echo "<script>const platformData = [";
			while ($platform = $DB->fetch($platformQuery)) {
				$todayCount = $DB->count("select count(*) from qingka_wangke_order where cid='{$platform['cid']}' and addtime>'$jtdate'");
				$totalCount = $DB->count("select count(*) from qingka_wangke_order where cid='{$platform['cid']}'");
				echo "{
					id: '{$platform['cid']}',
					name: '{$platform['name']}',
					todayOrders: {$todayCount},
					totalOrders: {$totalCount}
				},";
			}
			echo "];</script>";
			?>
		</el-card>
	</div>
</div>
<?php require_once("footer.php");?>
<style>
.wrapper-md {
	padding: 15px;
}
.data-card {
	margin-bottom: 15px;
	height: 90px;
	transition: all 0.3s;
	border: none;
}
.data-card:hover {
	transform: translateY(-2px);
}
.data-content {
	height: 100%;
	display: flex;
	flex-direction: column;
	justify-content: center;
	padding: 0 15px;
}
.data-label {
	font-size: 14px;
	color: #909399;
	margin-bottom: 8px;
}
.data-value {
	font-size: 20px;
	font-weight: 600;
	color: #303133;
}
.data-value span {
	font-size: 12px;
	font-weight: normal;
	margin-left: 4px;
	color: #909399;
}
.mt-20 {
	margin-top: 15px;
}
.card-title {
	font-size: 15px;
	font-weight: 500;
	color: #303133;
}
.el-card {
	border: none;
	border-radius: 4px;
	box-shadow: 0 2px 8px rgba(0,0,0,.05);
}

@media screen and (max-width: 768px) {
	.wrapper-md {
		padding: 10px;
	}
	.data-card {
		height: 80px;
	}
	.data-content {
		padding: 0 10px;
	}
	.data-label {
		font-size: 12px;
		margin-bottom: 5px;
	}
	.data-value {
		font-size: 16px;
	}
	.data-value span {
		font-size: 10px;
	}
	.card-title {
		font-size: 14px;
	}
	.mt-20 {
		margin-top: 10px;
	}
}
</style>

<script>
new Vue({
	el: '#dataStats',
	data() {
		return {
			platformData: platformData,
			isMobile: window.innerWidth <= 768
		}
	},
	mounted() {
		window.addEventListener('resize', this.checkDevice);
	},
	beforeDestroy() {
		window.removeEventListener('resize', this.checkDevice);
	},
	methods: {
		checkDevice() {
			this.isMobile = window.innerWidth <= 768;
		}
	}
});
</script>

<?php require_once("footer.php"); ?>

</html>