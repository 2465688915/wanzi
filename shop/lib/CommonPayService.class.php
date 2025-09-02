<?php
class CommonPayService {
    protected $pid;
    protected $key;
    protected $notifyUrl;
    protected $returnUrl;
    protected $apiUrl;
    protected $outTradeNo;
    protected $totalFee;
    protected $orderName;
    protected $signType;

    public function __construct()
    {
        $this->signType = 'MD5';
    }

    public function setPid($pid)
    {
        $this->pid = $pid;
    }

    public function setKey($key)
    {
        $this->key = $key;
    }

    public function setNotifyUrl($notifyUrl)
    {
        $this->notifyUrl = $notifyUrl;
    }

    public function setReturnUrl($returnUrl)
    {
        $this->returnUrl = $returnUrl;
    }

    public function setApiUrl($apiUrl)
    {
        $this->apiUrl = $apiUrl;
    }

    public function setTotalFee($totalFee)
    {
        $this->totalFee = number_format($totalFee, 2, '.', '');
    }

    public function setOutTradeNo($outTradeNo)
    {
        $this->outTradeNo = $outTradeNo;
    }

    public function setOrderName($orderName)
    {
        $this->orderName = $orderName;
    }

    /**
     * 发起支付
     * @param string $type 支付类型
     * @return array
     */
    public function doPay($type = 'wxpay')
    {
        //请求参数
        $requestConfigs = array(
            'pid' => $this->pid,
            'type' => $type,  // 动态设置支付类型
            'out_trade_no' => $this->outTradeNo,
            'notify_url' => $this->notifyUrl,
            'return_url' => $this->returnUrl,
            'name' => $this->orderName,
            'money' => $this->totalFee,
            'sign_type' => $this->signType,
            'clientip' => "127.0.0.1"
        );

        $requestConfigs['sign'] = $this->generateSign($requestConfigs);
        $result = $this->curlPost($this->apiUrl . 'mapi.php', $requestConfigs);
        return json_decode($result, true);
    }

    /**
     * 查询订单
     * @return array
     */
    public function queryOrder()
    {
        $requestConfigs = array(
            'type'=>2,
            'order_no' => $this->outTradeNo
        );

        $result = $this->curlPost($this->apiUrl . 'pay/chaorder', $requestConfigs);
        return json_decode($result, true);
    }

    /**
     * 生成签名
     */
    protected function generateSign($params)
    {
        ksort($params);
        $stringToBeSigned = '';
        foreach ($params as $k => $v) {
            if ($k != 'sign' && $k != 'sign_type' && $v !== '') {
                $stringToBeSigned .= $k . '=' . $v . '&';
            }
        }
        $stringToBeSigned = rtrim($stringToBeSigned, '&');
        $stringToBeSigned .= $this->key;
        return md5($stringToBeSigned);
    }

    /**
     * 验证签名
     */
    public function verifySign($params)
    {
        $sign = $params['sign'];
        unset($params['sign']);
        unset($params['sign_type']);
        
        return $sign === $this->generateSign($params);
    }

    /**
     * 异步回调验证
     * @return bool
     */
	// 异步回调验证
	public function verifyNotify(){
		if(empty($_GET)) return false;

		$sign = $this->getSign($_GET);

		if($sign === $_GET['sign']){
			$signResult = true;
		}else{
			$signResult = false;
		}

		return $signResult;
	}

    private function getSign($param) {
        ksort($param);
        reset($param);
        $signstr = '';
    
        foreach($param as $k => $v) {
            if($k != "sign" && $k != "sign_type" && $v!='') {
                $signstr .= $k.'='.$v.'&';
            }
        }
        $signstr = substr($signstr, 0, -1);
        $signstr .= $this->key;
        return md5($signstr);
    }

    /**
     * 同步回调验证
     * @return bool
     */
    public function verifyReturn()
    {
        if(empty($_GET)) return false;
        return $this->verifySign($_GET);
    }

    /**
     * 获取回调数据
     * @param string $type 回调类型：notify 或 return
     * @return array
     */
    public function getCallbackData($type = 'notify')
    {
        return $type === 'notify' ? $_POST : $_GET;
    }

    /**
     * CURL POST请求
     */
    protected function curlPost($url = '', $postData = '', $options = array())
    {
        if (is_array($postData)) {
            $postData = http_build_query($postData);
        }
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        if (!empty($options)) {
            curl_setopt_array($ch, $options);
        }
        $data = curl_exec($ch);
        curl_close($ch);
        return $data;
    }
} 