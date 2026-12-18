<?php
//Autoloader - CHT2520 Advanced Web Programming
//Namespacing and a Front Controller
spl_autoload_register(function (string $class): void {
    $path = __DIR__ . '/' . str_replace('\\', '/', $class) . '.php';
    if (is_file($path)) {
        require $path;
    }
});
