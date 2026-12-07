<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

final class BingoChatController {
    public function index(Request $request) {
        abort_unless(in_array($request->user()->role, ['player','admin'], true), 403);
        $enabled=(bool)(DB::table('bingo_chat_controls')->where('id',1)->value('enabled')??true);
        $lastId = max(0, (int)$request->query('after', 0));
        $query = DB::table('bingo_chat_messages as m')
            ->join('users as u', 'u.id', '=', 'm.user_id')
            ->where('u.role', 'player')->where('m.removed', false)
            ->select('m.id','m.body','m.created_at','u.name as player_name');
        $messages = $lastId > 0
            ? $query->where('m.id', '>', $lastId)->orderBy('m.id')->limit(40)->get()
            : $query->orderByDesc('m.id')->limit(35)->get()->reverse()->values();
        $onlineCount = DB::table('bingo_online_players as p')->join('users as u', 'u.id','=','p.user_id')
            ->where('u.role','player')->where('u.is_active',true)
            ->where('p.last_seen_at','>=',now()->subSeconds(70))->count();
        $round = DB::table('bingo_rounds')->orderByDesc('id')->first(['id', 'created_at']);
        $virtual = $round ? app(\App\Services\BingoVirtualParticipants::class)->summary($round) : ['count' => 0, 'names' => []];
        $virtualCount = $virtual['count'];
        return response()->json(['messages'=>$messages,'online_players'=>$onlineCount,
            'virtual_participants'=>$virtualCount,'virtual_names'=>$virtual['names'],
            'total_participants'=>$onlineCount+$virtualCount,
            'chat_enabled'=>$enabled])
            ->header('Cache-Control', 'no-store, private');
    }

    public function store(Request $request) {
        abort_unless($request->user()->role==='player',403);
        abort_unless((bool)(DB::table('bingo_chat_controls')->where('id',1)->value('enabled')??true),403,'Chat is currently paused by moderation');
        $validated=$request->validate(['message'=>['required','string','min:1','max:240']]);
        $body=trim(preg_replace('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/u', '', $validated['message']));
        if(mb_strlen($body)<1) return response()->json(['message'=>'Please type a message.'],422);
        $id=DB::table('bingo_chat_messages')->insertGetId(['user_id'=>$request->user()->id,
            'body'=>$body, 'removed'=>false, 'created_at'=>now(), 'updated_at'=>now()]);
        return response()->json(['id'=>$id,'status'=>'posted'],201)->header('Cache-Control','no-store, private');
    }

    public function settings(Request $request) {
        abort_unless($request->user()->role==='admin',403);
        $data=$request->validate(['enabled'=>['required','boolean'],'virtual_max'=>['nullable','integer','between:0,5']]);
        DB::transaction(function()use($request,$data){
            DB::table('bingo_chat_controls')->where('id',1)->update(['enabled'=>(bool)$data['enabled'],'virtual_max'=>(int)($data['virtual_max']??0),'updated_at'=>now()]);
            DB::table('audit_events')->insert(['actor_id'=>$request->user()->id,
                'action'=>'chat_moderation_mode_changed','details'=>json_encode(['enabled'=>(bool)$data['enabled'],'virtual_max'=>(int)($data['virtual_max']??0)]),
                'created_at'=>now(),'updated_at'=>now()]);
        });
        return back()->with('success','Player chat controls updated.');
    }

    public function remove(Request $request, int $id) {
        abort_unless($request->user()->role==='admin',403);
        DB::transaction(function() use($request,$id) {
            $changed=DB::table('bingo_chat_messages')->where('id',$id)->where('removed',false)
                ->update(['removed'=>true,'updated_at'=>now()]);
            if($changed)DB::table('audit_events')->insert(['actor_id'=>$request->user()->id,
                'action'=>'chat_message_removed','details'=>json_encode(['message_id'=>$id]),
                'created_at'=>now(),'updated_at'=>now()]);
        });
        if ($request->expectsJson()) return response()->json(['ok'=>true]);
        return back()->with('success','Chat message removed.');
    }
}
