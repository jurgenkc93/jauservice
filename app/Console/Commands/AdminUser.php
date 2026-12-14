<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\CreateAccount;
use App\Support\Audit;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class AdminUser extends Command
{
    protected $signature='app:admin {email : Correo de la cuenta} {--create : Crear la cuenta si no existe} {--name= : Nombre para una cuenta nueva}';
    protected $description='Promueve una cuenta a administrador o crea un administrador con su árbol familiar';

    public function handle(CreateAccount $accounts): int
    {
        $email=strtolower(trim($this->argument('email')));
        if(Validator::make(['email'=>$email],['email'=>'required|email|max:254'])->fails()){
            $this->error('El correo no es válido.');return self::FAILURE;
        }
        $user=User::where('email',$email)->first();
        if(!$user && !$this->option('create')){
            $this->error('La cuenta no existe. Usa --create para crearla.');return self::FAILURE;
        }
        $name=$password=null;
        if(!$user){
            if(!$this->input->isInteractive()){$this->error('Crear una cuenta requiere una terminal interactiva para introducir la contraseña.');return self::FAILURE;}
            $name=$this->option('name')??$this->ask('Nombre');
            $password=$this->secret('Contraseña (mínimo 10 caracteres)');
            $confirmation=$this->secret('Confirmar contraseña');
            $validation=Validator::make(['name'=>$name,'password'=>$password,'password_confirmation'=>$confirmation],['name'=>'required|string|max:100','password'=>'required|string|min:10|max:128|confirmed']);
            if($validation->fails()){$this->error('Nombre o contraseña inválidos; la contraseña debe tener entre 10 y 128 caracteres y coincidir con su confirmación.');return self::FAILURE;}
        }
        $id=DB::transaction(function() use($user,$name,$email,$password,$accounts){
            $account=$user?User::whereKey($user->id)->lockForUpdate()->firstOrFail():$accounts->create($name,$email,$password);
            $account->forceFill(['is_admin'=>true])->save();
            return $account->id;
        });
        Audit::write('account.admin.granted',['actor_id'=>$id,'source'=>'console']);
        $this->info('Cuenta administradora lista. Se conservaron los datos y la contraseña de cualquier cuenta existente.');
        return self::SUCCESS;
    }
}
