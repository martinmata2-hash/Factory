<?php
namespace App\Core;

use App\Enum\Permiso;
use App\Models\Data\PermisosD;
use Marve\Ela\Core\CurrentUser;
use Marve\Ela\Core\Generic;
use Marve\Ela\Core\Model;
use Marve\Ela\Core\DotEnv;

class Permisos extends Model
{
   
         
    /**
     *
     * @var PermisosD
     */
    public $data;

    public function __construct( $data_base = "")
    {
        if($data_base == "")
            $data_base = DotEnv::getDB();           
        $this->data_base = $data_base;
        $this->message = array();        
        parent::__construct($data_base, "permisosespeciales");
        $this->createTable(new PermisosD());
        $this->updateTable();
        //TODO define the rules for adding and editing
        $this->addRules = 
        [
            //"AjuNombre"=>"required|unique:AjuNombre",
            //"AjuValor"=>"required|min:0",            
        ];
        $this->editRules = 
        [
            //"AjuNombre"=>"required|",
            //"AjuValor"=>"required|min:0",            
        ];
    }    
    
    static function getPermisos(int $usuario, Permiso $permiso, String $archivo)
    {
        $PERMISOS = new Permisos();
        $ARCHIVOS = new Generic(CurrentUser::getDb(), "archivos");
        $archivoid = $ARCHIVOS->get($archivo,"ArcPath");
        $permisos = $PERMISOS->get(0,"","PerUsuario = $usuario AND PerArchivo = $archivoid->ArcID");
        //dd($permisos);
        if($permisos !== 0)
        {            
            if(count($permisos) > 0)
            {
                $per = $permisos[0];                
                return match ($permiso) 
                {
                    Permiso::Agregar => $per->PerAdd == "1",
                    Permiso::Editar => $per->PerEdit == "1",
                    default => false
                };
            }
        }
        return false;    
    }
    
}
