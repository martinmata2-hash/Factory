<?php
namespace App\Controllers;
use Marve\Ela\Controllers\ModelController;
//#TODO Verifica la clase
use App\Models\Taller\Agendas;
use Marve\Ela\Core\CurrentUser;

class Agenda extends ModelController
{
    /**
     */
    public function __construct() 
    {                
      $this->class = new Agendas(CurrentUser::getDb());
      parent::__construct("AgeID");        
    }      
    
    protected function agenda($data) 
    {
      $eventosCalendartio = [];
      $respuesta =  $this->class->get("0","","date(AgeInicio) >= '" . date('Y-m-d')."'","AgeInicio ASC");      
        if($respuesta !== 0)
        {
          foreach($respuesta as $evento)
          {
            $eventosCalendartio[] = [
              'id' => $evento->AgeID,
              'title' => $evento->AgeTitulo,
              'start' => $evento->AgeInicio,
              'end' => $evento->AgeFin,
            ];
          }
        }
        $this->request = $eventosCalendartio;
        return $this->request;
    }
}
