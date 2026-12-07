<?php
namespace App\Models;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
class User extends Authenticatable {
 use Notifiable;
 protected $fillable=['name','first_name','last_name','email','password','role','parent_agent_id','agent_level','must_change_password','is_active'];
 protected $hidden=['password','remember_token'];
 protected $casts=['password'=>'hashed','must_change_password'=>'boolean','is_active'=>'boolean'];
}
