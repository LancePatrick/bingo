<?php
namespace App\Http\Controllers;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
class AuthController {
 public function form(){return view('auth');}
 public function login(Request $r){$data=$r->validate(['email'=>'required|email','password'=>'required|string']);$key='login:'.sha1(strtolower($data['email']).'|'.$r->ip());if(RateLimiter::tooManyAttempts($key,5))throw ValidationException::withMessages(['email'=>'Too many attempts. Try again later.']);if(!Auth::attempt($data)) {RateLimiter::hit($key,60);throw ValidationException::withMessages(['email'=>'Invalid login details']);}RateLimiter::clear($key);$r->session()->regenerate();return redirect()->route('home');}
 public function register(Request $r){$data=$r->validate(['name'=>'required|string|max:100','email'=>'required|email|max:255|unique:users,email','password'=>'required|string|min:12|confirmed','invite'=>'nullable|string']);$role='player';$parent=null;$level=null;
  $user=DB::transaction(function()use($data,&$role,&$parent,&$level){if(!empty($data['invite'])){$invite=DB::table('agent_invites')->where('token_hash',hash('sha256',$data['invite']))->lockForUpdate()->first();if(!$invite||now()->greaterThan($invite->expires_at)||$invite->uses>=$invite->max_uses)throw ValidationException::withMessages(['invite'=>'Invalid or expired invitation']);$role=$invite->role;$level=$invite->agent_level;$creator=User::findOrFail($invite->creator_id);if($creator->role!=='admin'&&$creator->role!=='agent')throw ValidationException::withMessages(['invite'=>'Invalid referral owner']);$parent=$creator->role==='agent'?$creator->id:null;if($role==='agent'&&($level<1||$level>3||($creator->role==='agent'&&$level!==$creator->agent_level+1)||($creator->role==='admin'&&$level!==1)))throw ValidationException::withMessages(['invite'=>'Invalid agent hierarchy']);DB::table('agent_invites')->where('id',$invite->id)->increment('uses');}
   $user=User::create(['name'=>$data['name'],'email'=>$data['email'],'password'=>$data['password'],'role'=>$role,'parent_agent_id'=>$parent,'agent_level'=>$role==='agent'?$level:null]);DB::table('wallets')->insert(['user_id'=>$user->id,'balance_cents'=>0,'created_at'=>now(),'updated_at'=>now()]);return $user;},3);
  Auth::login($user);$r->session()->regenerate();return redirect()->route('home');}
 public function logout(Request $r){Auth::logout();$r->session()->invalidate();$r->session()->regenerateToken();return redirect('/login');}
 public function changePassword(Request $r){$data=$r->validate(['password'=>'required|string|min:12|confirmed']);$u=$r->user();$u->password=$data['password'];$u->must_change_password=false;$u->save();return redirect('/');}
}
