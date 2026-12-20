<?php
namespace Marve\Factory\Console;

use Marve\Ela\Core\DotEnv;
use Marve\Ela\MySql\Query;
use InvalidArgumentException;
use RuntimeException;

class DataHelper extends Query
{
    function __construct() 
    {
        parent::__construct(DotEnv::getDB());        
    }
        
    /**
     * 
     * @param string $tabla
     * @return array
     */
    protected function getFields($tabla): array
    {
        $fields = $this->conection->query('SHOW COLUMNS FROM '.$this->quoteIdentifier($tabla));
        if ($fields === false || !is_object($fields) || !method_exists($fields, 'fetch_object'))
            throw new RuntimeException("No se pudieron consultar las columnas de la tabla.");

        $datos = [];
        while ($fila = $fields->fetch_object())
        {
            $datos[] = $fila;
        }

        return $datos;
    }

    public function getDataMembers($tabla): array
    {
        $datos = $this->getFields($tabla);

        $datamembers = "";
        $public = "";
        foreach ($datos as $value)
        {
            $field = $value->Field ?? null;
            if (
                !is_string($field) ||
                preg_match('/\A[A-Za-z_][A-Za-z0-9_]*\z/', $field) !== 1 ||
                strcasecmp($field, 'this') === 0
            )
            {
                throw new RuntimeException("Nombre de columna no válido para generar una propiedad PHP.");
            }

            $type = strtolower((string)($value->Type ?? ""));
            $isInteger = preg_match('/\A(?:tinyint|smallint|mediumint|int|bigint)\b/', $type) === 1;
            if ($isInteger)
            {
                $assignment = " = 0;";
                $phpType = "int";
            }
            else
            {
                $assignment = " = \"\";";
                $phpType = "string";
            }

            $public .= "/**\n* @var $phpType\n*\n*/\npublic \$$field;\n";
            $datamembers .= '$this->'.$field.$assignment."\n";
        }

        return ["public" => $public, "datamembers" => $datamembers];
    }

    public function createTable($tabla)
    {
        $result = $this->conection->query('SHOW CREATE TABLE '.$this->quoteIdentifier($tabla));
        if ($result === false || !is_object($result) || !method_exists($result, 'fetch_array'))
            throw new RuntimeException("No se pudo consultar la definición de la tabla.");

        $row = $result->fetch_array();
        return is_array($row) ? $row : [];
    }

    public function dropTable($tabla)
    {
        return $this->conection->query('DROP TABLE IF EXISTS '.$this->quoteIdentifier($tabla));
    }

    public function createTableFromQuery($query)
    {
        if (!is_string($query) || trim($query) === '')
            throw new InvalidArgumentException("La consulta SQL no puede estar vacía.");

        return $this->conection->query($query);
    }

    private function quoteIdentifier($identifier): string
    {
        if (
            !is_string($identifier) ||
            preg_match('/\A[A-Za-z_][A-Za-z0-9_]*\z/', $identifier) !== 1
        )
        {
            throw new InvalidArgumentException("Identificador SQL no válido.");
        }

        return '`'.$identifier.'`';
    }
}
