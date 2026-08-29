<?php

namespace App\Forms\Forms;

use Marve\Ela\Core\CurrentUser;
use Marve\Ela\Html\Form\Form;
use Marve\Ela\Html\Form\GrupoSelect;
use Marve\Ela\Html\Form\Input;

class Agenda
{
    public static function form($arguments = [])
    {                        
       $FORMA = new Form(1,true,false);
        $FORMA->fields("agendaForma", "agendaForma", "<center>Agendar Evento</center>");            
            $TITULO = new Input("text");
            $TITULO->fields("AgeTitulo", "AgeTitulo", "Título")
            ->hidden("AgeID","AgeID", $arguments['AgeID'] ?? 0);
        $FORMA->add($TITULO);            
            $CLIENTE = new GrupoSelect();
            $CLIENTE->fields("AgeCliente", "AgeCliente", "Cliente")
            ->fromDB(CurrentUser::getDb(), "clientes", "CliNombre", "CliID", $arguments['AgeCliente'] ?? 0, 
            isset($arguments['AgeCliente']) ?"CliID = " . $arguments['AgeCliente'] : "0");
        $FORMA->add($CLIENTE);
            $DESCRIPCION = new Input("text");
            $DESCRIPCION->fields("AgeDescripcion", "AgeDescripcion", "Descripción");
        $FORMA->add($DESCRIPCION);            
            $INICIO = new Input("text");
            $INICIO->fields("AgeInicio", "AgeInicio", "Inicio");
        $FORMA->add($INICIO);
            $FIN = new Input("text");
            $FIN->fields("AgeFin", "AgeFin", "Fin");
        $FORMA->add($FIN);                     
        return $FORMA->render();
    }
}