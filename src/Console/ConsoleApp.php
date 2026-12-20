<?php
namespace Marve\Factory\Console;

use DirectoryIterator;

class ConsoleApp
{
	private array $commands = [];
	private array $args = [];
	private string $commandName = '';

	public function __construct(private string $namespace, private array $argv) {}

	public function run(): int
	{
		$this->registerCommands();

		if (!$this->parseOptions())
			return 0;

		$commandClass = $this->commands[$this->commandName] ?? null;
		if ($commandClass === null)
		{
			fwrite(STDERR, "Comando no reconocido: {$this->commandName}".PHP_EOL);
			$this->printCommandList();
			return 2;
		}

		$commandInstance = new $commandClass();
		if (!($commandInstance instanceof ConsoleInterface))
			throw new ConsoleExcepcion("El comando no implementa ConsoleInterface: $commandClass");

		return $commandInstance->execute($this->args);
	}

	private function registerCommands(): void
	{
		foreach (new DirectoryIterator(__DIR__.'/Commands') as $commandFile)
		{
			if (
				!$commandFile->isFile() ||
				$commandFile->isLink() ||
				strtolower($commandFile->getExtension()) !== 'php'
			)
			{
				continue;
			}

			$commandClass = $this->namespace.pathinfo($commandFile->getFilename(), PATHINFO_FILENAME);
			if (!class_exists($commandClass) || !is_subclass_of($commandClass, ConsoleInterface::class))
				throw new ConsoleExcepcion("Comando inválido en {$commandFile->getFilename()}");

			$name = $commandClass::getName();
			if ($name === '' || isset($this->commands[$name]))
				throw new ConsoleExcepcion("Nombre de comando vacío o duplicado: $name");

			$this->commands[$name] = $commandClass;
		}
	}

	private function parseOptions(): bool
	{
		if (!isset($this->argv[1]))
		{
			$this->printCommandList();
			return false;
		}

		$this->commandName = $this->argv[1];
		$this->args = array_slice($this->argv, 2);

		return true;
	}

	private function printCommandList(): void
	{
		echo "Lista de comandos ejecutables".PHP_EOL.PHP_EOL;
		foreach (array_keys($this->commands) as $name)
			echo $name.PHP_EOL;
	}
}
