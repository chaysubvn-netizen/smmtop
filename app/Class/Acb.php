<?php

namespace App\Class;

class ACB
{
    public $clientId = 'iuSuHYVufIUuNIREV0FB9EoLn9kHsDbm';
    private $apiKey = 'CQk6S5usauGmMgMYLGqCuDtgtqIM8FI1';
    private $deviceId = '641354E4-A1C6-4495-8BE8-1E22488953AA';
    private $appVersion = '3.52.0';
    private $URL = array(
        "LOGIN" => "https://apiapp.acb.com.vn/mb/v2/auth/tokens",
        "getBalance" => "https://apiapp.acb.com.vn/mb/legacy/ss/cs/bankservice/transfers/list/account-payment",
        "INFO" => "https://mobile.mbbank.com.vn/retail_lite/loan/getUserInfo", 
        "GET_TOKEN" => "https://mobile.mbbank.com.vn/retail_lite/loyal/getToken",
        "GET_NOTI" => "https://mobile.mbbank.com.vn/retail_lite/notification/getNotificationDataList",
        "GET_TRANS" => "https://apiapp.acb.com.vn/mb/legacy/ss/cs/bankservice/v2/notifications",
        "GET_PERSON_TRANS" => "https://apiapp.acb.com.vn/mb/legacy/ss/cs/person/transaction-history/list",
    );
    public function login_acb($username, $password)
    {
        $header = array(
            'Content-Type: application/json; charset=utf-8',
            'Host: apiapp.acb.com.vn',
            'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/85.0.4183.26 Safari/537.36 Edg/85.0.564.13',
        );
        $data = '{
            "clientId" : "'.$this->clientId.'",
            "username" : "'.$username.'",
            "password" : "'.$password.'"
        }';
        return $this->CURL("LOGIN", $header, $data);
    }
     public function getBankName($tranferTo, $bankCode,$stk,$token)
    {

       $header = array (
            'Content-Type: application/json; charset=utf-8',
            'Host: apiapp.acb.com.vn',
            "Authorization: bearer $token"
        );
        $result = $this->CURL2("https://apiapp.acb.com.vn/mb/legacy/ss/cs/bankservice/transfers/accounts/".$tranferTo."?bankCode=".$bankCode."&accountNumber=".$stk."", $header,$data = null);
        return json_encode($result);
    }
    public function get_balance($token) {
        $header = array (
            'Content-Type: application/json; charset=utf-8',
            'Host: apiapp.acb.com.vn',
            "Authorization: bearer $token",
        );
        $result = $this->CURL("getBalance", $header,$data = null);
        return json_encode($result);
    }
    public function LSGD($accountNo,$rows,$token) {
        $rows = max(1, min(100, (int)$rows));
        $header = array('Content-Type: application/json; charset=utf-8', 'Authorization: bearer ' . $token);
        $url = $this->URL['GET_TRANS'] . '?page=0&size=' . $rows . '&language=en';
        $result = $this->CURL2($url, $header, null);
        if ($this->requestSucceeded($result)) $result = $this->normalizeTransactions($result, $accountNo);
        return json_encode($result, JSON_UNESCAPED_UNICODE);
    }

    private function requestSucceeded($result) {
        if (!is_array($result)) return false;
        $status = isset($result['codeStatus']) ? (int)$result['codeStatus'] : 0;
        $message = isset($result['message']) ? (string)$result['message'] : '';
        return $status >= 200 && $status < 300 && empty($result['errorCode']) && stripos($message, 'cannot consume') === false;
    }

    private function normalizeTransactions($result, $accountNo) {
        $items = array();
        if (isset($result['responseData']) && is_array($result['responseData'])) {
            $responseData = $result['responseData'];
            if ($this->isList($responseData)) $items = $responseData;
            else foreach (array('notifications', 'data', 'items', 'content') as $key) {
                if (isset($responseData[$key]) && is_array($responseData[$key])) { $items = $responseData[$key]; break; }
            }
        } elseif (isset($result['data']) && is_array($result['data'])) $items = $result['data'];
        $transactions = array();
        foreach ($items as $item) {
            if (!is_array($item)) continue;
            $itemAccount = $this->firstValue($item, array('accountNumber', 'accountNo', 'account'));
            if ($itemAccount !== null && $accountNo !== '' && (string)$itemAccount !== (string)$accountNo) continue;
            $amount = (float)$this->firstValue($item, array('amount', 'totalAmount', 'creditAmount', 'debitAmount'), 0);
            $type = strtoupper((string)$this->firstValue($item, array('type', 'transactionType'), ''));
            $rawDescription = (string)$this->firstValue($item, array('description','message','title','content'), '');
            if (preg_match('/\\)\\s*[-]\\s*[0-9,]+/u', $rawDescription)) $type = 'OUT';
            elseif (preg_match('/\\)\\s*[+]\\s*[0-9,]+/u', $rawDescription)) $type = 'IN';
            $timestamp = $this->toMilliseconds($this->firstValue($item, array('activeDatetime', 'postingDate', 'createdAt', 'createdDate', 'notificationDate')));
            $transactions[] = array(
                'activeDatetime' => $timestamp, 'postingDate' => $timestamp,
                'transactionNumber' => (string)$this->firstValue($item, array('transactionNumber', 'transactionRef', 'refNo', 'id'), ''),
                'amount' => abs($amount),
                'description' => $this->transactionDescription($item),
                'type' => $type
            );
        }
        $result['codeStatus'] = '200';
        $result['data'] = $transactions;
        return $result;
    }

    private function transactionDescription($item) {
        $value = $this->firstValue($item, array('content','transactionContent','remark','remarks','narrative','memo','message','description','transactionDescription'), '');
        if (is_array($value)) $value = $this->firstValue($value, array('vi','en','text','value'), '');
        if ($value === '' && isset($item['transaction']) && is_array($item['transaction'])) $value = $this->firstValue($item['transaction'], array('description','content','remark','message'), '');
        if (preg_match('/Transaction:\\s*(.*)$/isu', $value, $m)) $value = trim($m[1]);
        return trim((string)$value);
    }

    private function firstValue($data, $keys, $default = null) {
        foreach ($keys as $key) if (array_key_exists($key, $data) && $data[$key] !== null && $data[$key] !== '') return $data[$key];
        return $default;
    }
    private function toMilliseconds($value) {
        if (is_numeric($value)) { $number = (int)$value; return $number < 100000000000 ? $number * 1000 : $number; }
        $timestamp = $value ? strtotime((string)$value) : false;
        return ($timestamp ?: time()) * 1000;
    }
    private function isList($value) { return empty($value) || array_keys($value) === range(0, count($value) - 1); }
    private function uuid() {
        $data = random_bytes(16);
        $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
        $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }
    public function CURL2($Action, $header, $data)
    {
        $Data = is_array($data) ? json_encode($data) : $data;
        $curl = curl_init();
        $opt = array(
            CURLOPT_URL => $Action,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => empty($data) ? false : true,
            CURLOPT_POSTFIELDS => $Data,
            CURLOPT_CUSTOMREQUEST => empty($data) ? 'GET' : 'POST',
            CURLOPT_HTTPHEADER => $header,
            CURLOPT_ENCODING => "",
            CURLOPT_HEADER => false,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_2,
            CURLOPT_TIMEOUT => 20,
        );
        curl_setopt_array($curl, $opt);
        $body = curl_exec($curl);
        $error = curl_error($curl);
        $httpCode = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE);
        if ($body === false) return array('codeStatus' => (string)$httpCode, 'message' => $error ?: 'ACB request failed');
        $decoded = json_decode($body, true);
        if (!is_array($decoded)) return array('codeStatus' => (string)$httpCode, 'message' => $body);
        if (!isset($decoded['codeStatus'])) $decoded['codeStatus'] = (string)$httpCode;
        return $decoded;
    }

    private function CURL($Action, $header, $data)
    {
        $Data = is_array($data) ? json_encode($data) : $data;
        $curl = curl_init();
        $header[] = 'Content-Type: application/json; charset=utf-8';
        $header[] = 'accept: application/json';
        $header[] = 'Content-Length: ' . strlen($Data);
        $opt = array(
            CURLOPT_URL => $this->URL[$Action],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => empty($data) ? false : true,
            CURLOPT_POSTFIELDS => $Data,
            CURLOPT_CUSTOMREQUEST => empty($data) ? 'GET' : 'POST',
            CURLOPT_HTTPHEADER => $header,
            CURLOPT_ENCODING => "",
            CURLOPT_HEADER => false,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_TIMEOUT => 20,
        );
        curl_setopt_array($curl, $opt);
        $body = curl_exec($curl);
        if (is_object(json_decode($body))) {
            return json_decode($body, true);
        }
        return json_decode($body, true);
    }

    public function getHistory($bankModel, $rows = 20)
    {
        $accessToken = $bankModel->token; // Mượn cột token để lưu accessToken tạm

        $history = $this->LSGD($bankModel->account_number, $rows, $accessToken);
        $historyData = json_decode($history, true);

        // Nếu token hết hạn hoạc chưa có
        if (!isset($historyData['codeStatus']) || $historyData['codeStatus'] != "200") {
            $res = $this->login_acb($bankModel->bank_account, $bankModel->bank_password);

            if (isset($res["errorCode"])) {
                return ['status' => 'error', 'msg' => 'Thông tin đăng nhập không chính xác'];
            } else {
                if (isset($res['accessToken'])) {
                    // Update lại trong DB
                    $bankModel->token = $res['accessToken'];
                    $bankModel->save();

                    // Gọi lại
                    $history = $this->LSGD($bankModel->account_number, $rows, $res['accessToken']);
                    $historyData = json_decode($history, true);
                } else {
                    return ['status' => 'error', 'msg' => 'Không lấy được accessToken', 'data' => $res];
                }
            }
        }

        $tranList = array();
        if (isset($historyData['data']) && is_array($historyData['data'])) {
            foreach ($historyData['data'] as $transaction) {
                // $posting_date = date('d/m/Y', $transaction['postingDate'] / 1000);
                $tranList[] = array(
                    "transactionID" => $transaction['transactionNumber'],
                    "amount" => $transaction['amount'],
                    "description" => $transaction['description'],
                    "transactionDate" => $transaction['postingDate'],
                    "type" => $transaction['type']
                );
            }
        }

        return [
            "status" => "success",
            "message" => "Thành công",
            "transactions" => $tranList,
        ];
    }
}
