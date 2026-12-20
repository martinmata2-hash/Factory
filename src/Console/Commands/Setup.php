<?php
namespace Marve\Factory\Console\Commands;
use DirectoryIterator;
use Marve\Factory\Console\ConsoleInterface;
use Marve\Factory\Console\FileWriter;
use RuntimeException;

class Setup implements ConsoleInterface
{       
    private $argv;
    private $datamembers;
    private $table;

    private $className;
    private $temp;
    private $force = false;

    public function execute(array $argv = []): int 
    {
        if (($argv[0] ?? null) !== "All" || count($argv) > 2 || (isset($argv[1]) && $argv[1] !== "--force"))
        {
			$this->intructions();
			return 2;
        }

        $this->force = ($argv[1] ?? null) === "--force";
        $root = realpath("../../..");
        if ($root === false)
			throw new RuntimeException("No se encontró la raíz de la aplicación.");

        $files = [];
        $commandFiles = new DirectoryIterator(__DIR__ . '/../Files');
        foreach ($commandFiles as $commandFile)
        {
			if (!$commandFile->isFile())
            {
			    continue;
			}

			$class = file_get_contents($commandFile->getPathname());
			if ($class === false)
			    throw new RuntimeException("No se pudo leer la plantilla: ".$commandFile->getFilename());

			$relativePath = str_replace("_", "/", $commandFile->getFilename());
			FileWriter::assertWritable($root, $relativePath, $this->force);
			$files[$relativePath] = $class;
        }

        foreach ($files as $relativePath => $contents)
			FileWriter::writeWithin($root, $relativePath, $contents, $this->force);

        return 0;
    }

    public static function getName(): string 
    { 
        return "Factory:Setup";
    }

    public function intructions(): int 
    { 
        echo "console Factory:Setup All [--force]".PHP_EOL;
        echo "---------------------------------".PHP_EOL;  
        echo " All : requerido".PHP_EOL;
        echo " --force : permite sobrescribir archivos existentes".PHP_EOL;
        echo "---------------------------------".PHP_EOL;
        return 0;
    }
   
     public function safe_file_put_contents($filepath, $data, $flags = 0) 
    {
        $dir = dirname($filepath);
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir))
            throw new RuntimeException("No se pudo crear el directorio de destino: $dir");

        if (is_link($filepath) || (file_exists($filepath) && !$this->force))
            throw new RuntimeException("El archivo ya existe o es un enlace simbólico: $filepath");

        $written = file_put_contents($filepath, $data, $flags | LOCK_EX);
        if ($written === false)
        {
            throw new RuntimeException("No se pudo escribir el archivo de destino: $filepath");
        }

        return $written;
    }        
}
