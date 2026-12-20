<?php
namespace Marve\Factory\Console\Commands;
use DirectoryIterator;
use Marve\Factory\Console\ConsoleInterface;
use RuntimeException;

class DataUpdate implements ConsoleInterface
{       
    private $argv;
    private $datamembers;
    private $table;

    private $className;
    private $temp;

    public function execute(array $argv = []): int 
    {
        if (count($argv) !== 1 || $argv[0] !== "All")
        {
            $this->intructions();
            return 2;
        }

        $root = realpath("../../..");
        if ($root === false)
            throw new RuntimeException("No se encontró la raíz de la aplicación.");

        $folders = $root.DIRECTORY_SEPARATOR."App".DIRECTORY_SEPARATOR."Models".DIRECTORY_SEPARATOR."Data";
        if (!is_dir($folders))
            throw new RuntimeException("No se encontró el directorio de modelos Data: $folders");

        $commandFiles = new DirectoryIterator($folders);
        foreach ($commandFiles as $commandFile)
        {
            if (
                !$commandFile->isFile() ||
                preg_match('/\A[A-Za-z_][A-Za-z0-9_]*D\.php\z/D', $commandFile->getFilename()) !== 1
            )
            {
                continue;
            }

            $model = substr($commandFile->getFilename(), 0, -5);
            $table = strtolower($model);
            $status = (new DataMaker())->execute([$model, $table, "--force"]);
            if ($status !== 0)
                return $status;
        }

        return 0;
    }

    public static function getName(): string 
    { 
        return "Factory:DataUpdate";
    }

    public function intructions(): int 
    { 
        echo "console Factory:DataUpdate All".PHP_EOL;        
        echo "---------------------------------".PHP_EOL;  
        echo " All : Es requerido".PHP_EOL;        
        echo "---------------------------------".PHP_EOL;
        return 0;
    }
   
    
}

