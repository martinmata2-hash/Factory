<?php
namespace Marve\Factory\Console\Commands;
use DirectoryIterator;
use Marve\Factory\Console\ConsoleInterface;
use Marve\Factory\Console\FileWriter;
use RuntimeException;

class ModuloMaker implements ConsoleInterface
{       
    private $argv;
    private $datamembers;
    private $table;

    private $className;
    private $temp;
    private $force = false;

    public function execute(array $argv = []): int 
    {
        $module = $argv[0] ?? "";
        if (
			preg_match('/\A[A-Za-z][A-Za-z0-9]*\z/D', $module) !== 1 ||
			count($argv) > 2 ||
			(isset($argv[1]) && $argv[1] !== "--force")
        )
        {
			$this->intructions();
			return 2;
        }        

        $this->force = ($argv[1] ?? null) === "--force";
        $modulesRoot = realpath(__DIR__ . '/../Modules');
        if ($modulesRoot === false)
			throw new RuntimeException("No se encontró el directorio de módulos.");

        $sourcePath = $modulesRoot.DIRECTORY_SEPARATOR.$module;
        if (is_link($sourcePath))
            throw new RuntimeException("No se permiten módulos que sean enlaces simbólicos.");

        $source = realpath($sourcePath);
        if ($source === false || dirname($source) !== $modulesRoot)
			throw new RuntimeException("No se encontró el módulo solicitado.");

        $root = realpath("../../..");
        if ($root === false)
			throw new RuntimeException("No se encontró la raíz de la aplicación.");

        $files = [];
        $commandFiles = new DirectoryIterator($source);
        foreach ($commandFiles as $commandFile) 
        {
			if (!$commandFile->isFile()) 
            {
				continue;
			}
			if ($commandFile->isLink())
			    throw new RuntimeException("No se copian archivos de módulo que sean enlaces simbólicos.");

			$contents = file_get_contents($commandFile->getPathname());
			if ($contents === false)
			    throw new RuntimeException("No se pudo leer el archivo: ".$commandFile->getFilename());

			$relativePath = str_replace("_", "/", $commandFile->getFilename());
			FileWriter::assertWritable($root, $relativePath, $this->force);
			$files[$relativePath] = $contents;
        }

        foreach ($files as $relativePath => $contents)
			FileWriter::writeWithin($root, $relativePath, $contents, $this->force);

        return 0;
    }

    public static function getName(): string 
    { 
        return "Factory:Modulos";
    }

    public function intructions(): int 
    { 
        echo "console Factory:Modulos Modulo [--force]".PHP_EOL;
        echo "Modulo : nombre de una carpeta existente en src/Console/Modules".PHP_EOL;
        echo "---------------------------------".PHP_EOL;  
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
            throw new RuntimeException("No se pudo escribir el archivo de destino: $filepath");

        return $written;
    }
    
}

