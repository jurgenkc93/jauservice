<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class KinshipTypeSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [];
        $add = function ($code, $label, $category, $proximity, $offset, $role = null, $description = '') use (&$rows) {
            $rows[] = ['code'=>$code, 'label'=>$label, 'category'=>$category, 'proximity'=>$proximity,
                'generation_offset'=>$offset, 'structural_role'=>$role,
                'description'=>$description ?: 'La persona nueva tiene este parentesco respecto de la persona de referencia.'];
        };
        $add('partner', 'Cónyuge / pareja', 'pareja', 0, 0, 'spouse');
        $add('ex_partner', 'Expareja', 'pareja', 0, 0, 'spouse');
        $add('father', 'Padre', 'consanguinidad', 1, -1, 'father');
        $add('mother', 'Madre', 'consanguinidad', 1, -1, 'mother');
        $add('child', 'Hijo/a', 'consanguinidad', 1, 1, 'child');
        $add('sibling', 'Hermano/a', 'consanguinidad', 2, 0, 'sibling');
        $add('half_sibling', 'Medio hermano/a', 'consanguinidad', 2, 0);
        foreach ([2=>['Abuelo/a','Nieto/a'],3=>['Bisabuelo/a','Bisnieto/a'],4=>['Tatarabuelo/a','Tataranieto/a']] as $n=>$labels) {
            $add('ancestor_'.$n, $labels[0], 'consanguinidad', $n, -$n);
            $add('descendant_'.$n, $labels[1], 'consanguinidad', $n, $n);
        }
        for ($n=5; $n<=12; $n++) {
            $add('ancestor_'.$n, 'Ascendiente · '.$n.' generaciones', 'consanguinidad', $n, -$n);
            $add('descendant_'.$n, 'Descendiente · '.$n.' generaciones', 'consanguinidad', $n, $n);
        }
        foreach ([1=>['Tío/a','Sobrino/a'],2=>['Tío/a abuelo/a','Sobrino/a nieto/a'],3=>['Tío/a bisabuelo/a','Sobrino/a bisnieto/a']] as $n=>$labels) {
            $add('uncle_'.$n, $labels[0], 'consanguinidad', $n+2, -$n);
            $add('nephew_'.$n, $labels[1], 'consanguinidad', $n+2, $n);
        }
        for ($degree=1; $degree<=10; $degree++) {
            for ($removed=0; $removed<=6; $removed++) {
                foreach ($removed ? [-1,1] : [0] as $sign) {
                    $offset=$removed*$sign;
                    $label='Primo/a de grado '.$degree.($removed ? ' · '.$removed.' generaciones '.($sign<0?'mayor':'menor') : '');
                    $add('cousin_'.$degree.'_'.$offset, $label, 'consanguinidad', 2*($degree+1)+$removed, $offset,
                        null, 'Grado genealógico de primo; cercanía = generaciones hasta el ancestro común y de regreso. No es el grado civil del primo.');
                }
            }
        }
        foreach ([['father_in_law','Suegro/a',1,-1],['child_in_law','Yerno / nuera',1,1],['sibling_in_law','Cuñado/a',2,0],['step_parent','Padrastro / madrastra',1,-1],['step_child','Hijastro/a',1,1],['step_sibling','Hermanastro/a',2,0],['uncle_in_law','Tío/a político/a',3,-1],['nephew_in_law','Sobrino/a político/a',3,1],['grandparent_in_law','Abuelo/a político/a',2,-2],['grandchild_in_law','Nieto/a político/a',2,2],['co_in_law','Consuegro/a',null,0],['co_sibling_in_law','Concuñado/a',null,0]] as [$code,$label,$rank,$offset]) {
            $add($code,$label,'afinidad',$rank,$offset);
        }
        $add('adoptive_parent','Progenitor/a adoptivo/a','adopción',1,-1);
        $add('adoptive_child','Hijo/a adoptivo/a','adopción',1,1);
        $add('adoptive_sibling','Hermano/a por adopción','adopción',2,0);
        foreach (['godparent'=>'Padrino / madrina','godchild'=>'Ahijado/a','co_godparent'=>'Compadre / comadre','guardian'=>'Tutor/a','other'=>'Otro vínculo familiar'] as $code=>$label) {
            $add($code,$label,'social',null,null);
        }
        DB::table('kinship_types')->upsert($rows, ['code'], ['label','category','proximity','generation_offset','structural_role','description']);
    }
}
