<?php

namespace App\Http\Controllers\user;

use App\Http\Controllers\Controller;
use App\Models\Job;
use App\Models\JobSubmit;
use App\Models\Notice;
use App\Models\Payment;
use App\Models\DoniaPaySetting;
use App\Models\User;
use App\Models\Withdraw;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class dashController extends Controller
{
    

public function PremiumBuy(Request $request){
    if(auth()->user()->user_active == '0'){
        return redirect()->back()->with(['error' => 'Active your account first.']);
    }

    $setting = DoniaPaySetting::first();

    $api_key = $setting->app_key;
    $api_url = "https://api.doniapay.com/v2/order/synchronize/prepare";

    $raw_data = [
        "dn_su"  => route('package_payment_status', $request->task),
        "dn_cu"  => route('account_payment_status', '0'),
        "dn_wu"  => route('package_payment_status', $request->task),
        "dn_am"  => (string)$request->amount,
        "dn_cn"  => auth()->user()->fname . " " . auth()->user()->lname,
        "dn_ce"  => auth()->user()->email,
        "dn_mt"  => json_encode(["phone" => auth()->user()->phone ?? '01600000000']),
        "dn_rt"  => "GET"
    ];

    $payload   = base64_encode(json_encode($raw_data));
    $signature = hash_hmac('sha256', $payload, $api_key);

    $ch = curl_init($api_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(['dp_payload' => $payload]));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "X-Signature-Key: $api_key",
        "donia-signature: $signature",
        "Content-Type: application/json"
    ]);

    $response = curl_exec($ch);
    curl_close($ch);

    $data = json_decode($response, true);

    if (isset($data['payment_url'])) {
        return redirect()->away($data['payment_url']);
    } elseif (isset($data['redirect_url'])) {
        return redirect()->away($data['redirect_url']);
    } elseif (isset($data['url'])) {
        return redirect()->away($data['url']);
    }

    return redirect()->back()->with('error', 'Payment initialization failed.');
}

public function package_payment_status(Request $request)
{
    $payment_status = auth()->user()->id;
    $task = $request->task;

    if ($payment_status) {
        
        $setting = DoniaPaySetting::first();

        $api_key = $setting->app_key;
        $api_url = "https://api.doniapay.com/v2/order/synchronize/confirm";

        $trx_id = $request->transaction_id ?? $request->transactionId;

        $ch = curl_init($api_url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(["transaction_id" => $trx_id]));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            "X-Signature-Key: $api_key",
            "Content-Type: application/json"
        ]);

        $response = json_decode(curl_exec($ch));
        curl_close($ch);

        $status = false;
        if(isset($response->status) && ($response->status == 'COMPLETED' || $response->status == 'success' || $response->status == true)){
            $status = true;
        }

        if($status){
            $transaction_id = $response->transactionId ?? $trx_id;
            $amount = $response->amount ?? $request->amount;
            $user_id = $payment_status;
            $p_type = $request->p_type ?? 'DoniaPay';
            
            $today = date("Y-m-d");
            $futureDate = date("Y-m-d", strtotime($today . " +30 days"));
            
            $active_user = User::where('id', $user_id)->update(['job_limit' => $task, 'running_pack' => $amount, 'pack_expire' => $futureDate]);
            $payment_add = Payment::create([
                'user_id' => $user_id,
                'method' => $p_type,
                'number' => $transaction_id,
                'trxid' => $transaction_id,
                'amount' => $amount,
                'status' => 'Success',
            ]);

            if($active_user AND $payment_add){
                return redirect()->route('dashboard')->with(['success' => 'Package actived']);
            }else{
                return redirect()->route('dashboard')->with(['error' => 'Payment failed']);
            }
        }else{
            return redirect()->route('dashboard')->with(['error' => 'Payment failed']);
        }
    }else{
        return redirect()->route('dashboard')->with(['error' => 'Payment canceled']);
    }
}

    
    
public function account_payment()
{
    $setting = DoniaPaySetting::first();

    $api_key = $setting->app_key;
    $api_url = "https://api.doniapay.com/v2/order/synchronize/prepare";

    $raw_data = [
        "dn_su"  => route('account_payment_status', auth()->user()->id),
        "dn_cu"  => route('account_payment_status', '0'),
        "dn_wu"  => route('account_payment_status', auth()->user()->id),
        "dn_am"  => (string)app('account_price'),
        "dn_cn"  => auth()->user()->fname . " " . auth()->user()->lname,
        "dn_ce"  => auth()->user()->email,
        "dn_mt"  => json_encode(["phone" => auth()->user()->phone ?? '01600000000']),
        "dn_rt"  => "GET"
    ];

    $payload   = base64_encode(json_encode($raw_data));
    $signature = hash_hmac('sha256', $payload, $api_key);

    $ch = curl_init($api_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(['dp_payload' => $payload]));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "X-Signature-Key: $api_key",
        "donia-signature: $signature",
        "Content-Type: application/json"
    ]);

    $response = curl_exec($ch);
    curl_close($ch);

    $data = json_decode($response, true);

    if (isset($data['payment_url'])) {
        return redirect()->away($data['payment_url']);
    } elseif (isset($data['redirect_url'])) {
        return redirect()->away($data['redirect_url']);
    } elseif (isset($data['url'])) {
        return redirect()->away($data['url']);
    }

    return redirect()->back()->with('error', 'Payment initialization failed.');
}

public function account_payment_status(Request $request)
{
    $payment_status = $request->status;

    if ($payment_status) {

        $setting = DoniaPaySetting::first();

        $api_key = $setting->app_key;
        $api_url = "https://api.doniapay.com/v2/order/synchronize/confirm";

        $trx_id = request('transactionId') ?? request('transactionId');

        $ch = curl_init($api_url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(["transaction_id" => $trx_id]));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            "X-Signature-Key: $api_key",
            "Content-Type: application/json"
        ]);

        $response = json_decode(curl_exec($ch));
        curl_close($ch);

        $status = false;
        if(isset($response->status) && ($response->status == 'COMPLETED' || $response->status == 'success' || $response->status == true)){
            $status = true;
        }

        if($status){
            $transaction_id = $response->transaction_id ?? $trx_id;
            $amount = $response->amount ?? app('account_price');
            $user_id = $payment_status;
            $p_type = $request->p_type ?? 'DoniaPay';

            $active_user = User::where('id', $user_id)->update(['user_active' => '1', 'job_limit' => '1']);
            $payment_add = Payment::create([
                'user_id' => $user_id,
                'method' => $p_type,
                'number' => $transaction_id,
                'trxid' => $transaction_id,
                'amount' => $amount,
                'status' => 'Success',
            ]);

            if($active_user AND $payment_add){
                $userId = $user_id;

                $user = User::find($userId);

                $user->balance = auth()->user()->balance;
                $user->save();

                $this->handleReferralCommissions($user, $amount, 1);
                
                return redirect()->route('dashboard')->with(['success' => 'Your account is active now']);
            }else{
                return redirect()->route('dashboard')->with(['error' => 'Payment failed']);
            }
        }else{
            return redirect()->route('dashboard')->with(['error' => 'Payment failed']);
        }
    }else{
        return redirect()->route('dashboard')->with(['error' => 'Payment canceled']);
    }
}