<?php
namespace Marve\Factory\Console\Commands;

use Marve\Factory\Console\ConsoleInterface;
use Marve\Factory\Console\FileWriter;
use RuntimeException;

class ControllerMaker implements ConsoleInterface
{       
    private $argv;
    private $datamembers;
    private $table;

    private $className;

    private $temp;

    private $classComplete;
    private $force = false;

    public function execute(array $argv = []): int
    {
        if (
            count($argv) < 3 ||
            count($argv) > 4 ||
            (isset($argv[3]) && $argv[3] !== "--force")
        )
        {
            $this->intructions();
            return 2;
        }

        $this->argv["Controller"] = $argv[0];
        $this->argv["Modelo"] = $argv[1];
        $this->argv["id"] = $argv[2];
        $this->force = ($argv[3] ?? null) === "--force";

        $modelParts = explode("/", str_replace("\\", "/", $this->argv["Modelo"]));
        if (
            preg_match('/\A[A-Za-z_][A-Za-z0-9_]*\z/D', $this->argv["Controller"]) !== 1 ||
            preg_match('/\A[A-Za-z_][A-Za-z0-9_]*\z/D', $this->argv["id"]) !== 1 ||
            array_filter($modelParts, static fn($part) => preg_match('/\A[A-Za-z_][A-Za-z0-9_]*\z/D', $part) !== 1) !== []
        )
        {
            fwrite(STDERR, "El nombre del controlador, modelo o llave no es válido.".PHP_EOL);
            return 2;
        }

        $rootfolder = realpath("../../..");
        if ($rootfolder === false)
            throw new RuntimeException("No se encontró la raíz de la aplicación.");

        $this->classComplete = implode("\\", $modelParts);
        $this->className = end($modelParts);
        return $this->controller($rootfolder);
    }

    public static function getName(): string 
    { 
        return "Factory:Controller";
    }

    public function intructions(): int 
    { 
        echo "console Factory:Controller Controller Modelo id [--force]".PHP_EOL;
        echo "---------------------------------".PHP_EOL;  
        echo " Controller : Nombre del Controllador".PHP_EOL;
        echo " Modelo : Nombre de la clase principal".PHP_EOL;        
        echo " id : Id de la Tabla".PHP_EOL;
        echo " --force : permite sobrescribir el archivo existente".PHP_EOL;
        echo "---------------------------------".PHP_EOL;
        return 0;
    }

    private function controller($folder): int
    {
        echo "Creando clases en folder App/Controllers/".$this->argv["Controller"].".php \n";
        $class = file_get_contents(__DIR__."/../Format/Controller.php");
        if ($class === false)
            throw new RuntimeException("No se pudo leer la plantilla Format/Controller.php.");

        $buscar = array("<classComplete>","<modelo>", "<controller>", "<key>");
        $reemplazar = array($this->classComplete,$this->className,$this->argv["Controller"], $this->argv["id"]);
        $class = str_replace($buscar, $reemplazar,$class);
        $relativePath = "App/Controllers/".$this->argv["Controller"].".php";
        FileWriter::assertWritable($folder, $relativePath, $this->force);
        FileWriter::writeWithin($folder, $relativePath, $class, $this->force);

        return 0;
    }
    
}

