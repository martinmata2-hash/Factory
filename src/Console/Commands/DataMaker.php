<?php
namespace Marve\Factory\Console\Commands;

use Marve\Factory\Console\ConsoleInterface;
use Marve\Factory\Console\DataHelper;
use Marve\Factory\Console\FileWriter;
use RuntimeException;

class DataMaker implements ConsoleInterface
{       
    private $argv;
    private $datamembers;
    private $table;

    private $className;
    private $temp;
    private $force = false;

    public function execute(array $argv = []): int 
    {
        if (
            count($argv) < 2 ||
            count($argv) > 3 ||
            (isset($argv[2]) && $argv[2] !== "--force")
        )
        {
            $this->intructions();
            return 2;
        }

        $this->argv["Modelo"] = str_replace("\\", "/", $argv[0]);
        $this->argv["Tabla"] = $argv[1];       
        $this->force = ($argv[2] ?? null) === "--force";

        $modelParts = explode("/", $this->argv["Modelo"]);
        if (
            preg_match('/\A[A-Za-z][A-Za-z0-9_]*\z/D', $this->argv["Tabla"]) !== 1 ||
            array_filter($modelParts, static fn($part) => preg_match('/\A[A-Za-z_][A-Za-z0-9_]*\z/D', $part) !== 1) !== []
        )
        {
            fwrite(STDERR, "El nombre del modelo o de la tabla no es válido.".PHP_EOL);
            return 2;
        }

        $rootfolder = realpath("../../..");
        if ($rootfolder === false)
            throw new RuntimeException("No se encontró la raíz de la aplicación.");

        if ($this->verify($this->argv["Tabla"]))
            return $this->data($rootfolder);

        fwrite(STDERR, "No se pudieron obtener columnas de la tabla indicada.".PHP_EOL);
        return 1;
    }    

    public static function getName(): string 
    { 
        return "Factory:Data";
    }

    public function intructions(): int 
    { 
        echo "console Factory:Data Modelo Tabla [--force]".PHP_EOL;
        echo "---------------------------------".PHP_EOL;  
        echo " Modelo : Nombre de la clase".PHP_EOL;
        echo " Tabla : Nombre de la tabla".PHP_EOL;        
        echo " --force : permite sobrescribir el archivo existente".PHP_EOL;
        echo "---------------------------------".PHP_EOL;
        return 0;
    }

    private function verify($tabla)
    {
        $this->temp = explode("/",$this->argv["Modelo"]);
        $this->className = end($this->temp);

        $HELPER = new DataHelper();
        $this->datamembers = $HELPER->getDataMembers($tabla);
        $this->table = $HELPER->createTable($tabla);        
        return $this->datamembers["public"] !== "" && isset($this->table[1]);
    }    
    private function data($folder): int
    {
        echo "Creando clases en folder App/Models/Data/".$this->argv["Modelo"]."D.php \n";
               
        $classD = file_get_contents(__DIR__."/../Format/Data.php");
        if ($classD === false)
            throw new RuntimeException("No se pudo leer la plantilla Format/Data.php.");

        $buscar = array("<classname>","<public>","<datamembers>","<create>");        
        $reemplazar = array($this->className."D", $this->datamembers["public"],$this->datamembers["datamembers"],$this->table[1]);
        $classD = str_replace($buscar,$reemplazar, $classD);
        $relativePath = "App/Models/Data/".$this->className."D.php";
        FileWriter::assertWritable($folder, $relativePath, $this->force);
        FileWriter::writeWithin($folder, $relativePath, $classD, $this->force);

        return 0;
    }
    
}

