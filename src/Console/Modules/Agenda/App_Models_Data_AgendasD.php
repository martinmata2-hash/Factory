<?php
namespace App\Models\Data;
use Marve\Ela\MySql\Interfaces\DataInterface;
use stdClass;


class AgendasD extends stdClass implements DataInterface
{
    /**
* @var int
*
*/public $AgeID;
/**
* @var int
*
*/public $AgeCliente;
/**
* @var string
*
*/
public $AgeFecha;
/**
* @var string
*
*/
public $AgeInicio;
/**
* @var string
*
*/
public $AgeFin;
/**
* @var string
*
*/
public $AgeActividad;
/**
* @var int
*
*/public $AgeRelacion;
/**
* @var string
*
*/
public $AgeTitulo;
/**
* @var string
*
*/
public $AgeDescripcion;
/**
* @var int
*
*/public $updated;

    public function __construct($datos = null)
    {
        try
        {
            if ($datos == null)
            {
                $this->AgeID = 0;
$this->AgeCliente = 0;
$this->AgeFecha = "";
$this->AgeInicio = "";
$this->AgeFin = "";
$this->AgeActividad = "";
$this->AgeRelacion = 0;
$this->AgeTitulo = "";
$this->AgeDescripcion = "";
$this->updated = 0;

            }
            else
            {
                foreach ($datos as $k => $v)
                {
                    $this->$k = $v;
                }
            }
        }
        catch (\Exception $e)
        {}
    }
    public function sql()
    {
        return "CREATE TABLE `agendas` (
  `AgeID` int(11) NOT NULL AUTO_INCREMENT,
  `AgeCliente` int(11) NOT NULL,
  `AgeFecha` datetime NOT NULL DEFAULT current_timestamp(),
  `AgeInicio` datetime NOT NULL,
  `AgeFin` datetime NOT NULL,
  `AgeActividad` varchar(40) NOT NULL,
  `AgeRelacion` int(11) NOT NULL,
  `AgeTitulo` varchar(100) NOT NULL,
  `AgeDescripcion` tinytext NOT NULL,
  `updated` int(1) NOT NULL,
  PRIMARY KEY (`AgeID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_estonian_ci COMMENT='Agenda de actividades'";
    }
}
