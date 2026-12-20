<?php
namespace Marve\Factory\Console\Commands;

use Marve\Factory\Console\ConsoleInterface;
use Marve\Factory\Console\DataHelper;
use Marve\Factory\Console\FileWriter;
use RuntimeException;

class ModeloMaker implements ConsoleInterface
{
    private $argv;
    private $datamembers;
    private $table;
    private $className;
    private $classComplete;
    private $namespace;
    private $force = false;

    public function execute(array $argv = []): int
    {
        $this->force = end($argv) === "--force";
        if ($this->force)
            array_pop($argv);

        if (count($argv) < 3 || count($argv) > 6)
        {
            $this->intructions();
            return 2;
        }

        $this->argv["Modelo"] = str_replace("\\", "/", $argv[0]);
        $this->argv["Tabla"] = $argv[1];
        $this->argv["id"] = $argv[2];
        $this->argv["Controller"] = $argv[3] ?? "";
        $this->argv["Complex"] = isset($argv[4]) ? str_replace("\\", "/", $argv[4]) : "";
        $this->argv["Relacion"] = $argv[5] ?? "";

        $modelParts = explode("/", $this->argv["Modelo"]);
        $complexParts = $this->argv["Complex"] === "" ? [] : explode("/", $this->argv["Complex"]);
        if (
            preg_match('/\A[A-Za-z][A-Za-z0-9_]*\z/D', $this->argv["Tabla"]) !== 1 ||
            preg_match('/\A[A-Za-z_][A-Za-z0-9_]*\z/D', $this->argv["id"]) !== 1 ||
            array_filter($modelParts, static fn($part) => preg_match('/\A[A-Za-z_][A-Za-z0-9_]*\z/D', $part) !== 1) !== [] ||
            array_filter($complexParts, static fn($part) => preg_match('/\A[A-Za-z_][A-Za-z0-9_]*\z/D', $part) !== 1) !== [] ||
            ($this->argv["Controller"] !== "" && preg_match('/\A[A-Za-z_][A-Za-z0-9_]*\z/D', $this->argv["Controller"]) !== 1) ||
            ($this->argv["Relacion"] !== "" && preg_match('/\A[A-Za-z_][A-Za-z0-9_]*\z/D', $this->argv["Relacion"]) !== 1)
        )
        {
            fwrite(STDERR, "Los nombres del modelo, tabla, controlador o relación no son válidos.".PHP_EOL);
            return 2;
        }

        if ($this->argv["Complex"] !== "" && $this->argv["Relacion"] === "")
        {
            fwrite(STDERR, "El modelo relacionado requiere especificar la relación.".PHP_EOL);
            return 2;
        }

        $root = realpath("../../..");
        if ($root === false)
            throw new RuntimeException("No se encontró la raíz de la aplicación.");

        $this->className = end($modelParts);
        $this->classComplete = implode("\\", $modelParts);
        $this->namespace = implode("\\", array_slice($modelParts, 0, -1));

        if (!$this->verify($this->argv["Tabla"]))
        {
            fwrite(STDERR, "No se pudieron obtener columnas de la tabla indicada.".PHP_EOL);
            return 1;
        }

        $writes = [
            "App/Models/Data/".$this->className."D.php" => $this->dataContents(),
            "App/Models/".$this->argv["Modelo"].".php" => $this->argv["Complex"] === ""
                ? $this->modelContents()
                : $this->complexContents()
        ];
        if ($this->argv["Controller"] !== "")
            $writes["App/Controllers/".$this->argv["Controller"].".php"] = $this->controllerContents();

        foreach ($writes as $relativePath => $_)
            FileWriter::assertWritable($root, $relativePath, $this->force);

        foreach ($writes as $relativePath => $contents)
            FileWriter::writeWithin($root, $relativePath, $contents, $this->force);

        return 0;
    }

    public static function getName(): string
    {
        return "Factory:Modelo";
    }

    public function intructions(): int
    {
        echo "console Factory:Modelo Modelo Tabla id [Controller] [Complex Relacion] [--force]".PHP_EOL;
        echo "Si usa Complex, Relacion es obligatorio".PHP_EOL;
        echo "---------------------------------".PHP_EOL;
        echo " --force : permite sobrescribir archivos existentes".PHP_EOL;
        echo "---------------------------------".PHP_EOL;
        return 0;
    }

    private function verify(string $table): bool
    {
        $helper = new DataHelper();
        $this->datamembers = $helper->getDataMembers($table);
        $this->table = $helper->createTable($table);

        return ($this->datamembers["public"] ?? "") !== "" && isset($this->table[1]);
    }

    private function dataContents(): string
    {
        $template = $this->readTemplate("Data.php");
        $replacements = [
            $this->className."D",
            $this->datamembers["public"] ?? "",
            $this->datamembers["datamembers"] ?? "",
            $this->table[1] ?? ""
        ];

        return str_replace(["<classname>", "<public>", "<datamembers>", "<create>"], $replacements, $template);
    }

    private function modelContents(): string
    {
        $template = $this->readTemplate("Model.php");
        if ($this->namespace === "")
            $template = str_replace("namespace App\\Models\\<namespace>;", "namespace App\\Models;", $template);

        $replacements = [
            $this->className,
            $this->namespace,
            $this->className."D",
            $this->argv["Tabla"],
            $this->argv["id"]
        ];

        return str_replace(["<class>", "<namespace>", "<classD>", "<table>", "<tableid>"], $replacements, $template);
    }

    private function complexContents(): string
    {
        $template = $this->readTemplate("ComplexModel.php");
        if ($this->namespace !== "")
            $template = str_replace("namespace App\\Models;", "namespace App\\Models\\".$this->namespace.";", $template);

        $relatedModel = implode("\\", explode("/", $this->argv["Complex"]));
        $replacements = [
            $this->className,
            $this->className."D",
            $this->argv["Tabla"],
            $this->argv["id"],
            $relatedModel,
            $this->argv["Relacion"]
        ];

        return str_replace(
            ["<class>", "<classD>", "<table>", "<tableid>", "<Modelo>", "<ModeloRelacion>"],
            $replacements,
            $template
        );
    }

    private function controllerContents(): string
    {
        $template = $this->readTemplate("Controller.php");
        $replacements = [
            $this->classComplete,
            $this->className,
            $this->argv["Controller"],
            $this->argv["id"]
        ];

        return str_replace(["<classComplete>", "<modelo>", "<controller>", "<key>"], $replacements, $template);
    }

    private function readTemplate(string $filename): string
    {
        $contents = file_get_contents(__DIR__."/../Format/".$filename);
        if ($contents === false)
            throw new RuntimeException("No se pudo leer la plantilla: $filename");

        return $contents;
    }
}
