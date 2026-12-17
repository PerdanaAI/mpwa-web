<?php
/*
Copyright © Magd Almuntaser, OneXGen Technology. All rights reserved.
Project: MPWA Whatsapp Gateway | Multi Device
Licensed under the CC BY-NC-ND 4.0 License.
For details, visit https://creativecommons.org/licenses/by-nc-nd/4.0/.
*/

namespace App\Http\Controllers\User;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Cache;
use App\Http\Controllers\Controller;
use App\Services\Impl\WhatsappServiceImpl;
use App\Utils\CacheKey;

class DevicesController extends Controller
{
    

    public function index(Request $request)
	{

        $numbers = $request->user()->devices()->latest()->paginate(10);

        return view('theme::devices', compact('numbers'));
    }

    public function store(Request $request){
      
       $validate =  validator($request->all(),[
            'sender' => ['required', 'regex:/^\d{8,15}$/', 'unique:devices,body'],
            'urlwebhook' => ['nullable', 'url', 'max:2048'],
        ]);

        if($request->user()->isExpiredSubscription){
			if($request->user()->level != 'admin'){
				return back()->with('alert',['type' => 'danger','msg' => __('Your subscription has expired, please renew your subscription.')]);
			}
        }
        if($validate->fails()){
            return back()->with('alert',['type' => 'danger','msg' => $validate->errors()->first()]);
        }

       if($request->user()->limit_device <= $request->user()->devices()->count() ){
		   if($request->user()->level != 'admin'){
            return back()->with('alert',['type' => 'danger','msg' => __('You have reached the limit of devices!')]);
		   }
        }
        $device = $request->user()->devices()->create(['body' => $request->sender,'webhook' => $request->urlwebhook]);
		File::deleteDirectory(base_path('credentials/'.$device->body));
        return back()->with('alert',['type' => 'success','msg' => __('Devices Added!')]);
    }


    public function destroy(Request $request){
        try {
            $device = $request->user()->devices()->find($request->deviceId);
            if (!$device) {
                return back()->with('alert',['type' => 'danger','msg' => __('Device not found!')]);
            }
			$whatsappService = new WhatsappServiceImpl();
			try {
				Session::forget('selectedDevice');
				$whatsappService->logoutDevice($device->body);
				File::deleteDirectory(base_path('credentials/'.$device->body));
			} catch (\Throwable $th) {
				return back()->with('alert',['type' => 'danger','msg' => __('Failed to check number!,check your connection!')]);
			}

			Cache::forget(CacheKey::DEVICE_BY_BODY . $device->body);
			$device->delete();
            return back()->with('alert',['type' => 'success','msg' => __('Devices Deleted!')]);
        } catch (\Throwable $th) {
            report($th);
            return back()->with('alert',['type' => 'danger','msg' => __('Something went wrong!')]);
        }
    }


    public function setHook(Request $request){
		if ($request->user()->level != 'admin' && env("ENABLE_INDEX") == 'yes' && empty($request->user()->plan_data['webhook'])) {
			return response()->json(['error' => true, 'msg' => __('You do not have permission to use this feature, Please purchase/upgrade your plan')], 400);
		}
        $request->validate(['webhook' => ['nullable', 'url', 'max:2048']]);
        $updated = $request->user()->devices()->whereBody($request->number)->update(['webhook' => $request->webhook]);
        clearCacheNode();
        return $updated;
    }
	
	public function setDelay(Request $request){
        $request->validate(['delay' => ['nullable', 'integer', 'min:0', 'max:3600']]);
        $updated = $request->user()->devices()->whereBody($request->number)->update(['delay' => (int) $request->delay]);
        clearCacheNode();
        return $updated;
    }
	
	public function setHookRead(Request $request){
        $request->user()->devices()->whereBody($request->id)->update(['webhook_read' => $request->webhook_read]);
        clearCacheNode();
	    return response()->json(['error' => false, 'msg' => __('Webhook read has been updated')]);
    }
	
	public function setHookFull(Request $request){
        $request->user()->devices()->whereBody($request->id)->update(['webhook_full' => $request->webhook_full]);
        clearCacheNode();
	    return response()->json(['error' => false, 'msg' => __('Webhook read has been updated')]);
    }
	
	public function setHookReject(Request $request){
        $request->user()->devices()->whereBody($request->id)->update(['webhook_reject_call' => $request->webhook_reject_call]);
        clearCacheNode();
	    return response()->json(['error' => false, 'msg' => __('Webhook reject call has been updated')]);
    }
	
	public function setHookTyping(Request $request){
        $request->user()->devices()->whereBody($request->id)->update(['webhook_typing' => $request->webhook_typing]);
        clearCacheNode();
	    return response()->json(['error' => false, 'msg' => __('Webhook typing has been updated')]);
    }
	
	public function setAvailable(Request $request){
        $request->user()->devices()->whereBody($request->id)->update(['set_available' => $request->set_available]);
        clearCacheNode($request->id);
	    return response()->json(['error' => false, 'msg' => __('Available has been updated')]);
    }

    public function setSelectedDeviceSession(Request $request){
        $device = $request->user()->devices()->whereId($request->device)->first();
        if(!$device){
            return response()->json(['error' => true, 'msg' => __('Device not found!')]);
            Session::forget('selectedDevice');
            
        }
        session()->put('selectedDevice', [
            'device_id' => $device->id,
            'device_body' => $device->body,
        ]);
        return response()->json(['error' => false, 'msg' => __('Device selected!')]);
    }


    


    

}
?>