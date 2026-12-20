<?php
namespace Marve\Factory\Console;

use RuntimeException;

final class FileWriter
{
    public static function assertWritable(string $root, string $relativePath, bool $overwrite = false): void
    {
        [$rootPath, $target] = self::resolveTarget($root, $relativePath);
        $directory = dirname($target);
        $cursor = $rootPath;

        foreach (array_slice(self::segments($relativePath), 0, -1) as $segment)
        {
            $cursor .= DIRECTORY_SEPARATOR.$segment;
            if (is_link($cursor))
                throw new RuntimeException("El destino contiene un enlace simbólico: $cursor");

            if (file_exists($cursor) && !is_dir($cursor))
                throw new RuntimeException("El directorio de destino no es válido: $cursor");

            if (is_dir($cursor))
            {
                $resolved = realpath($cursor);
                if ($resolved === false || !self::isWithin($rootPath, $resolved))
                    throw new RuntimeException("El directorio de destino sale de la raíz permitida.");
                $cursor = $resolved;
            }
        }

        if (is_link($target))
            throw new RuntimeException("No se sobrescriben enlaces simbólicos: $target");

        if (file_exists($target) && !is_file($target))
            throw new RuntimeException("El destino no es un archivo regular: $target");

        if (file_exists($target) && !$overwrite)
            throw new RuntimeException("El archivo ya existe; se requiere --force: $target");

        if (is_dir($directory) && !self::isWithin($rootPath, realpath($directory) ?: ''))
            throw new RuntimeException("El directorio de destino sale de la raíz permitida.");
    }

    public static function writeWithin(string $root, string $relativePath, string $contents, bool $overwrite = false): void
    {
        self::assertWritable($root, $relativePath, $overwrite);
        [$rootPath, $target] = self::resolveTarget($root, $relativePath);
        $directory = dirname($target);

        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory))
            throw new RuntimeException("No se pudo crear el directorio de destino: $directory");

        $resolvedDirectory = realpath($directory);
        if ($resolvedDirectory === false || !self::isWithin($rootPath, $resolvedDirectory))
            throw new RuntimeException("El directorio de destino sale de la raíz permitida.");

        self::assertWritable($rootPath, $relativePath, $overwrite);

        if ($overwrite)
        {
            $written = file_put_contents($target, $contents, LOCK_EX);
            if ($written === false || $written !== strlen($contents))
                throw new RuntimeException("No se pudo escribir el archivo de destino: $target");
            return;
        }

        $stream = fopen($target, 'xb');
        if ($stream === false)
            throw new RuntimeException("No se pudo crear el archivo de destino: $target");

        $offset = 0;
        $length = strlen($contents);
        while ($offset < $length)
        {
            $written = fwrite($stream, substr($contents, $offset));
            if ($written === false || $written === 0)
            {
                fclose($stream);
                unlink($target);
                throw new RuntimeException("No se pudo completar la escritura del archivo: $target");
            }
            $offset += $written;
        }

        if (!fclose($stream))
        {
            unlink($target);
            throw new RuntimeException("No se pudo cerrar el archivo de destino: $target");
        }
    }

    private static function resolveTarget(string $root, string $relativePath): array
    {
        $rootPath = realpath($root);
        if ($rootPath === false || !is_dir($rootPath))
            throw new RuntimeException("La raíz de destino no existe: $root");

        $segments = self::segments($relativePath);
        return [$rootPath, $rootPath.DIRECTORY_SEPARATOR.implode(DIRECTORY_SEPARATOR, $segments)];
    }

    private static function segments(string $relativePath): array
    {
        $normalized = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $relativePath);
        if ($normalized === '' || str_starts_with($normalized, DIRECTORY_SEPARATOR) || preg_match('/\A[A-Za-z]:/', $normalized) === 1)
            throw new RuntimeException("La ruta de destino debe ser relativa.");

        $segments = explode(DIRECTORY_SEPARATOR, $normalized);
        foreach ($segments as $segment)
        {
            if ($segment === '' || $segment === '.' || $segment === '..' || str_contains($segment, ':'))
                throw new RuntimeException("La ruta de destino contiene un segmento no permitido.");
        }

        return $segments;
    }

    private static function isWithin(string $root, string $path): bool
    {
        return $path === $root || str_starts_with($path, $root.DIRECTORY_SEPARATOR);
    }
}
