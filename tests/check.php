<?php

$root = dirname(__DIR__);
$files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
$count = 0;
foreach ($files as $file) {
    $path = $file->getPathname();
    if (str_contains($path, DIRECTORY_SEPARATOR.'vendor'.DIRECTORY_SEPARATOR)
        || str_contains($path, DIRECTORY_SEPARATOR.'.git'.DIRECTORY_SEPARATOR)
        || ! str_ends_with($path, '.php') || str_ends_with($path, '.blade.php')) {
        continue;
    }
    exec(escapeshellarg(PHP_BINARY).' -l '.escapeshellarg($path).' 2>&1', $output, $status);
    if ($status !== 0) {
        fwrite(STDERR, implode(PHP_EOL, $output).PHP_EOL);
        exit($status);
    }
    $count++;
    $output = [];
}
echo "PHP syntax valid in {$count} files.\n";
