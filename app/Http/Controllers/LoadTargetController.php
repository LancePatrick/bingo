<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class LoadTargetController {
    public function index(Request $request) {
        $actor=$request->user();
        abort_unless(in_array($actor->role,['admin','agent'],true),403);
        $validated=$request->validate([
            'role'=>['required','in:agent,player'],
            'q'=>['nullable','string','max:80'],
        ]);
        $role=$validated['role'];
        if($actor->role==='agent' && $role==='agent')abort_if((int)$actor->agent_level>=3,403);
        $q=trim((string)($validated['q']??''));
        $query=DB::table('users')->where('role',$role)->where('is_active',true);
        if($actor->role==='admin'){
            $query->whereNull('parent_agent_id');
            if($role==='agent') $query->where('agent_level',1);
        } else {
            $query->where('parent_agent_id',$actor->id);
            if($role==='agent')$query->where('agent_level',(int)$actor->agent_level+1);
        }
        if($q!=='')$query->where(function($sub)use($q) {
            $escaped=str_replace(['\\','%','_'],['\\\\','\%','\_'],$q);
            $sub->where('name','like','%'.$escaped.'%')->orWhere('email','like','%'.$escaped.'%');
        });
        $results=$query->orderBy('name')->limit(15)->get(['id','name','email','role','agent_level']);
        return response()->json(['results'=>$results])->header('Cache-Control','no-store, private');
    }
}
