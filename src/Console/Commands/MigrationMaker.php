<?php
namespace Marve\Factory\Console\Commands;

use Marve\Factory\Console\ConsoleInterface;

class MigrationMaker implements ConsoleInterface
{
    public function execute(array $argv = []): int
    {
        fwrite(
            STDERR,
            "Factory:Migration está deshabilitado hasta verificar una fuente segura de credenciales ".
            "y un procedimiento de respaldo/restauración portable.".PHP_EOL
        );
        return 2;
    }

    public static function getName(): string
    {
        return "Factory:Migration";
    }

    public function intructions(): int
    {
        echo "Factory:Migration está temporalmente deshabilitado.".PHP_EOL;
        echo "Requiere validar credenciales y respaldo/restauración antes de reactivarse.".PHP_EOL;
        return 0;
    }
}
