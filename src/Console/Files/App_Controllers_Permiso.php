<?php
namespace App\Controllers;
//#TODO Verifica la clase
use App\Core\Access;
use App\Core\Permisos;
use Marve\Ela\Controllers\ModelController;
use stdClass;

class Permiso extends ModelController
{    	
    /**
     */
    public function __construct() 
    {                
        $this->class = new Access();
        $this->key = "PusUsuario";
    }       
    
    protected function store($data)
	{	
        $permisos = array();
        $data->PusPermisos = explode(",", $data->PusPermisos);
        foreach ($data->PusPermisos as $key =>$item) 
        {
            if(str_contains($item, "edit") || str_contains($item, "add")) 
            {                
                $permisos[] = $item;
                unset($data->PusPermisos[$key]);
            }
        }	
        $data->PusPermisos = implode(',',array_unique($data->PusPermisos));          
        foreach ($permisos as $key =>$item) 
        {
            $PERMISO = new Permisos();
            $permiso = new stdClass();
            $permiso->PerUsuario = $data->PusUsuario;
            $permiso->PerArchivo = explode("_", $item)[1];
            if(str_contains($item, "edit"))
                $permiso->PerEdit = 1;
            if(str_contains($item, "add"))
                $permiso->PerAdd = 1;
            $existe = $PERMISO->get(0,"","PerUsuario = $data->PusUsuario AND PerArchivo = $permiso->PerArchivo"); 
            if($existe !== 0)
            {                
                    $PERMISO->edit($permiso, $existe[0]->PerID,"PerID" );
            }
            else
                $PERMISO->store($permiso);
        }
        return parent::store($data);
	}
        
    protected function get($data)
	{	  		                    
        $this->request = $this->class->get($data->usuario, "PusUsuario");        
        return $this->request;		
	}

    protected function special($data)
    {
        $list = array();
        $permisos = (new Permisos())->get(0,"","PerUsuario = $data->usuario");
        foreach ($permisos as $key => $item) 
        {
            if($item->PerEdit == 1)
                $list[] = "id_edit_".$item->PerArchivo;
            if($item->PerAdd == 1)
                $list[] = "id_add_".$item->PerArchivo;
        }
        $this->request = implode(",", $list);
        return $this->request;
    }

}
