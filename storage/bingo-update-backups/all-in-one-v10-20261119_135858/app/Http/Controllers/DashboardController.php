<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\WalletService;
use App\Services\BingoSettings;
class DashboardController {
    public function index(Request $request,WalletService $wallet,BingoSettings $settings) {
        $actor=$request->user();abort_unless(in_array($actor->role,['admin','agent'],true),403);
        $isAdmin=$actor->role==='admin';
        $network=[];
        if(!$isAdmin){
            $queue=[$actor->id];$seen=[$actor->id=>true];
            while($queue){
                $next=[];
                foreach(DB::table('users')->whereIn('parent_agent_id',$queue)->orderBy('agent_level')->get() as $user){
                    if(isset($seen[$user->id]))continue;
                    $seen[$user->id]=true;$network[]=$user;
                    if($user->role==='agent')$next[]=$user->id;
                }
                $queue=$next;
            }
        }
        $agentIds=$isAdmin?[]:array_values(array_map(fn($x)=>(int)$x->id,array_filter($network,fn($x)=>$x->role==='agent')));
        $playerIds=$isAdmin?[]:array_values(array_map(fn($x)=>(int)$x->id,array_filter($network,fn($x)=>$x->role==='player')));
        $users=$isAdmin?DB::table('users')->orderByDesc('id')->limit(80)->get():collect($network);
        $rates=$isAdmin?DB::table('commission_rates')->pluck('rate_bp','agent_id'):
            DB::table('commission_rates')->whereIn('agent_id',$agentIds)->pluck('rate_bp','agent_id');
        $commissions=$isAdmin?DB::table('agent_commissions')->orderByDesc('id')->limit(50)->get():
            DB::table('agent_commissions')->where('agent_id',$actor->id)->orderByDesc('id')->limit(50)->get();
        $cash=$isAdmin?DB::table('cash_requests as c')->join('users as u','u.id','=','c.user_id')->select('c.*','u.email','u.name')->orderByRaw("case when c.status='pending' then 0 else 1 end")->orderByDesc('c.id')->limit(100)->get():collect();
        $recentRounds=DB::table('bingo_rounds')->orderByDesc('id')->limit(15)->get();
        $audits=$isAdmin?DB::table('audit_events')->orderByDesc('id')->limit(30)->get():collect();
        $stats=[
            'players'=>$isAdmin?DB::table('users')->where('role','player')->count():count($playerIds),
            'agents'=>$isAdmin?DB::table('users')->where('role','agent')->count():count($agentIds),
            'rounds'=>DB::table('bingo_rounds')->where('state','settled')->count(),
            'cards'=>DB::table('bingo_cards')->count(),
            'pending'=>$isAdmin?DB::table('cash_requests')->where('status','pending')->count():0,
            'commission'=>$isAdmin?(int)DB::table('agent_commissions')->sum('amount_cents'):(int)DB::table('agent_commissions')->where('agent_id',$actor->id)->sum('amount_cents'),
        ];
        $ownWallet=$wallet->balance($actor->id);$settingValues=$settings->all();
        return view('dashboard',compact('actor','isAdmin','users','network','rates','commissions','cash','recentRounds','audits','stats','settingValues','ownWallet'));
    }
}
