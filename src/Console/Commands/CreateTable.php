<?php
namespace Marve\Factory\Console\Commands;

use DirectoryIterator;
use Marve\Ela\Core\DotEnv;
use Marve\Ela\MySql\QueryHelper;
use Marve\Factory\Console\ConsoleInterface;
use Marve\Factory\Console\DataHelper;
use RuntimeException;

class CreateTable implements ConsoleInterface
{
    public function execute(array $argv = []): int
    {
        if (count($argv) !== 2 || $argv[1] !== "--confirm")
        {
            $this->intructions();
            return 2;
        }

        $dataClasses = [];
        if ($argv[0] === "All")
        {
            $root = realpath("../../..");
            if ($root === false)
                throw new RuntimeException("No se encontró la raíz de la aplicación.");

            $directory = $root.DIRECTORY_SEPARATOR."App".DIRECTORY_SEPARATOR."Models".DIRECTORY_SEPARATOR."Data";
            if (!is_dir($directory))
                throw new RuntimeException("No se encontró el directorio de clases Data: $directory");

            foreach (new DirectoryIterator($directory) as $file)
            {
                if (!$file->isFile() || preg_match('/\A[A-Za-z_][A-Za-z0-9_]*D\.php\z/D', $file->getFilename()) !== 1)
                    continue;

                $dataClasses[] = substr($file->getFilename(), 0, -4);
            }
        }
        elseif (preg_match('/\A[A-Za-z_][A-Za-z0-9_]*D\z/D', $argv[0]) === 1)
        {
            $dataClasses[] = $argv[0];
        }
        else
        {
            fwrite(STDERR, "La clase Data debe ser un identificador PHP terminado en D.".PHP_EOL);
            return 2;
        }

        foreach ($dataClasses as $dataClass)
        {
            if (!class_exists("App\\Models\\Data\\".$dataClass))
                throw new RuntimeException("No existe la clase Data: App\\Models\\Data\\$dataClass");
        }

        $helper = new DataHelper();
        $created = $helper->conection->query(
            "CREATE TABLE IF NOT EXISTS migrations (
                `MigID` INT NOT NULL AUTO_INCREMENT,
                `MigTable` VARCHAR(40) NOT NULL,
                `MigVersion` SMALLINT NOT NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`MigID`)
            ) ENGINE = MyISAM;"
        );
        if ($created === false)
            throw new RuntimeException("No se pudo crear/verificar la tabla migrations.");

        foreach ($dataClasses as $dataClass)
            $this->createTableForClass($helper, $dataClass);

        return 0;
    }

    public static function getName(): string
    {
        return "Factory:CreateTable";
    }

    public function intructions(): int
    {
        echo "console Factory:CreateTable DataClass|All --confirm".PHP_EOL;
        echo "Este comando modifica la base de datos.".PHP_EOL;
        echo "DataClass debe terminar en D; All procesa las clases Data válidas.".PHP_EOL;
        return 0;
    }

    private function createTableForClass(DataHelper $helper, string $dataClass): void
    {
        $className = "App\\Models\\Data\\".$dataClass;
        if (!class_exists($className))
            throw new RuntimeException("No existe la clase Data: $className");

        $table = strtolower(substr($dataClass, 0, -1));
        $query = new QueryHelper($table, DotEnv::getDB());
        $rows = $query->Init("MigID, MigVersion")
            ->Table("migrations")
            ->Condition("MigTable = '$table'")
            ->Render();
        $record = is_array($rows) ? ($rows[0] ?? null) : null;
        $version = (int)($record->MigVersion ?? 0) + 1;
        $id = (int)($record->MigID ?? 0);

        $sql = "INSERT INTO migrations (MigID, MigTable, MigVersion) ".
            "VALUES ($id, '$table', $version) ".
            "ON DUPLICATE KEY UPDATE MigVersion = $version";
        if ($helper->conection->query($sql) === false)
            throw new RuntimeException("No se pudo registrar la versión de la tabla: $table");

        $data = new $className();
        if (!method_exists($data, "sql"))
            throw new RuntimeException("La clase Data no implementa sql(): $className");

        $sql = $data->sql();
        if (!is_string($sql) || $sql === "" || $helper->createTableFromQuery($sql) === false)
            throw new RuntimeException("No se pudo crear la tabla: $table");
    }
}
