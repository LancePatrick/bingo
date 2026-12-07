<?php

declare(strict_types=1);

if (version_compare(PHP_VERSION, '8.2.0', '<')) {
    fwrite(STDERR, "PHP 8.2 or newer is required. Detected PHP " . PHP_VERSION . ".\n");
    exit(1);
}

if (!extension_loaded('pdo_mysql')) {
    fwrite(STDERR, "Enable the pdo_mysql extension in the Laragon PHP configuration.\n");
    exit(2);
}

fwrite(STDOUT, "PHP " . PHP_VERSION . " and pdo_mysql verified.\n");
