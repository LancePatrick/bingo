<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit(1);
}

$host = getenv('BINGO_INSTALL_DB_HOST') ?: '127.0.0.1';
$port = getenv('BINGO_INSTALL_DB_PORT') ?: '3306';
$name = getenv('BINGO_INSTALL_DB_DATABASE') ?: 'bingo_interactive';
$user = getenv('BINGO_INSTALL_DB_USERNAME') ?: 'root';
$password = getenv('BINGO_INSTALL_DB_PASSWORD');
$password = $password === false ? '' : $password;

if (!extension_loaded('pdo_mysql')) {
    fwrite(STDERR, "MYSQL_ERROR: PHP extension pdo_mysql is not enabled.\n");
    exit(2);
}

if (!preg_match('/^[A-Za-z0-9_]{1,64}$/D', $name) || !ctype_digit($port) || (int) $port < 1 || (int) $port > 65535) {
    fwrite(STDERR, "MYSQL_ERROR: Invalid database name or port.\n");
    exit(2);
}

try {
    $pdo = new PDO(
        "mysql:host={$host};port={$port};charset=utf8mb4",
        $user,
        $password,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 5]
    );

    $quotedName = '`' . $name . '`';
    try {
        $pdo->exec("USE {$quotedName}");
        echo "MySQL database is available: {$name}\n";
        exit(0);
    } catch (PDOException $error) {
        $code = (int) ($error->errorInfo[1] ?? 0);
        if ($code !== 1049) {
            throw $error;
        }
    }

    $pdo->exec("CREATE DATABASE {$quotedName} CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "MySQL database created: {$name}\n";
    exit(0);
} catch (PDOException $error) {
    $code = (int) ($error->errorInfo[1] ?? 0);
    if ($code === 1045) {
        $reason = 'Access denied: incorrect MySQL username/password or insufficient login permissions.';
    } elseif ($code === 2002 || $code === 2003) {
        $reason = 'Cannot connect to MySQL. Start MySQL in Laragon and verify host/port.';
    } elseif ($code === 1044 || $code === 1142) {
        $reason = 'User cannot access/create this database. Adjust MySQL privileges or create it in phpMyAdmin.';
    } else {
        $reason = "MySQL refused the operation (error {$code}). Check connection settings and permissions.";
    }
    fwrite(STDERR, "MYSQL_ERROR: {$reason}\n");
    exit(3);
}
