<?php
namespace App\Console\Commands;
class SuperadminUser extends AdminUser {
    protected $signature='app:superadmin {email : Correo de la cuenta} {--create : Crear la cuenta si no existe} {--name= : Nombre para una cuenta nueva}';
    protected $description='Promueve una cuenta a Superadmin protegido o crea una nueva con contraseña interactiva';
    protected bool $superadmin=true;
}
