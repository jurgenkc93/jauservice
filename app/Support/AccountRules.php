<?php
namespace App\Support;
use Illuminate\Validation\Rules\Password;
class AccountRules {
    public static function password(): Password {
        return Password::min(10)->mixedCase()->numbers()->rules([
            function($attribute,$value,$fail){
                if(is_string($value) && (str_contains($value,"\0") || (config('hashing.driver','bcrypt')==='bcrypt' && strlen($value)>72)))
                    $fail('Esta contraseña no se puede usar. Utiliza una más corta y sin caracteres de control.');
            },
        ]);
    }
}
