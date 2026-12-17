<?php
/*
Copyright © Magd Almuntaser, OneXGen Technology. All rights reserved.
Project: MPWA Whatsapp Gateway | Multi Device
Licensed under the CC BY-NC-ND 4.0 License.
For details, visit https://creativecommons.org/licenses/by-nc-nd/4.0/.
*/

namespace App\Http\Controllers\User;


use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Models\Tag;
use App\Services\WhatsappService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class TagController extends Controller
{

    protected $wa;
    public function __construct(WhatsappService $whatsappService )
    {
        
        $this->wa = $whatsappService; 
    }
  
    public function index(){
        return view('theme::pages.phonebook.index');
    }

    public function getPhonebook(Request $request){
        if($request->ajax()){
            $phonebooks = $request->user()->phonebooks()->withCount('contacts')->when($request->search, function($query) use ($request){
                $query->where('name','like','%'.$request->search.'%');
            })->latest()->paginate(15);

            $html = view('theme::pages.phonebook.dataphonebook',compact('phonebooks'))->render();
            $last_page = $phonebooks->lastPage();
            $current_page = $phonebooks->currentPage();

            return response()->json([ 'html' => $html,'last_page' => $last_page,'current_page' => $current_page]);
            
        }
    }

    public function store(Request $request){
        $request->validate([
            'name' => ['required','min:3','max:191','unique:tags']
        ]);

        Tag::create([
            'user_id' => Auth::user()->id,
            'name' => $request->name
        ]);

        return back()->with('alert',[
            'type' => 'success',
            'msg' => __('Success add tag!')
        ]);
    }


    public function destroy(Request $request){
        try {
            //code...
            $t = $request->user()->phonebooks()->findOrFail($request->id);
            $t->delete();
            return back()->with('alert',[
                'type' => 'success',
                'msg' => __('Success delete tag!')
            ]);
        } catch (\Throwable $th) {
          return back()->with('alert',['type' => 'danger','msg' => __('Something went wrong! (dt)')]);
        }
    }

    public function fetchGroups(Request $request){
       try {
        if(!$request->device){
            return back()->with('alert',[ 'type' => 'danger','msg' => __('Please select device first!')]);
        }
        $device = $request->user()->devices()->find($request->device);
        if(!$device){
            return back()->with('alert', ['type' => 'danger', 'msg' => __('Device not found!')]);
        }
        if($device->status != 'Connected'){
                return back()->with('alert', ['type' => 'danger', 'msg' => __('Your sender is not connected!') ]);
        }
        // add cache for 60 minutes
        $respon = Cache::remember('groups'.$device->body, 60, function () use ($device) {
           return $this->wa->fetchGroups($device);
        });
		if (!$respon) {
			return back()->with('alert', ['type' => 'danger', 'msg' => __('Something went wrong! (fg)')]);
		}

       if($respon->status === false){
        return back()->with('alert',['type' => 'danger','msg' => $respon->message ]);
       }

       if (count($respon->data) < 1) {
            Cache::forget('groups'.$device->body);
            return back()->with('alert',['type' => 'danger','msg' => __('No groups found!,try in a few minutes')]);
         }
                
                $user = $request->user();
                $imported = 0;
                foreach ($respon->data as $group) {
                    if (!empty($group->isCommunity) || !empty($group->isCommunityAnnounce)) continue;

                    $tag = $user->phonebooks()->firstOrCreate([
                        'name' => mb_substr(($group->subject ?? 'Group') . ' ( ID : ' . $group->id . ' )', 0, 191),
                    ]);

                    $numbers = [];
                    foreach (($group->participants ?? []) as $member) {
                        $jid = $member->phoneNumber ?? (str_ends_with($member->id ?? '', '@s.whatsapp.net') ? $member->id : null);
                        $number = $jid ? preg_replace('/\D/', '', explode('@', explode(':', $jid)[0])[0]) : '';
                        if ($number !== '' && strlen($number) >= 7 && strlen($number) <= 15) $numbers[$number] = true;
                    }
                    if (!$numbers) continue;

                    $existing = $user->contacts()->where('tag_id', $tag->id)->whereIn('number', array_keys($numbers))->pluck('number')->flip();
                    $rows = [];
                    $now = now();
                    foreach (array_keys($numbers) as $number) {
                        if (isset($existing[$number])) continue;
                        $rows[] = ['user_id' => $user->id, 'tag_id' => $tag->id, 'name' => $number, 'number' => $number, 'created_at' => $now, 'updated_at' => $now];
                    }
                    foreach (array_chunk($rows, 500) as $chunk) {
                        \App\Models\Contact::insert($chunk);
                    }
                    $imported += count($rows);
                }
                return back()->with('alert',[
                    'type' => 'success',
                    'msg' => __('Generate success') . ' (' . $imported . ')'
                ]);
         
       } catch (\Throwable $th) {
             \Log::warning('fetchGroups failed: ' . $th->getMessage());
             Cache::forget('groups' . ($device->body ?? ''));
             return back()->with('alert',['type' => 'danger','msg' => __('Something went wrong! (fg)')]);
       }
    }

    public function clearPhonebook(Request $request){
        try {
            $request->user()->phonebooks()->delete();
            return response()->json(['error' => false,'msg' => __('Success clear phonebook!')]);
        } catch (\Throwable $th) {
            return response()->json(['error' => true,'msg' => __('Something went wrong! (cp)')]);
        }
    }

}
