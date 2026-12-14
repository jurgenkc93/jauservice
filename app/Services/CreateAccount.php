<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class CreateAccount
{
    public function create(string $name,string $email,string $password): User
    {
        return DB::transaction(function() use($name,$email,$password){
            $user=User::create(['name'=>$name,'email'=>strtolower(trim($email)),'password'=>$password]);
            $person=['id'=>1,'name'=>$user->name,'givenNames'=>$user->name,'relation'=>'Yo','userId'=>$user->id,'email'=>$user->email,'sex'=>'','birth'=>'','death'=>'','deceased'=>false,'mother'=>0,'father'=>0,'spouses'=>[]];
            $tree=DB::table('family_trees')->insertGetId(['name'=>'Familia de '.$user->name,'owner_id'=>$user->id,'people'=>json_encode([$person]),'created_at'=>now(),'updated_at'=>now()]);
            DB::table('family_members')->insert(['tree_id'=>$tree,'user_id'=>$user->id,'role'=>'owner','created_at'=>now(),'updated_at'=>now()]);
            return $user->fresh();
        });
    }
}
