<?php

declare(strict_types=1);

$driver = getenv('DB_CONNECTION') ?: 'pgsql';
$database = getenv('DB_DATABASE') ?: '';
$host = getenv('DB_HOST') ?: '127.0.0.1';
$port = getenv('DB_PORT') ?: null;
$username = getenv('DB_USERNAME') ?: null;
$password = getenv('DB_PASSWORD') ?: null;
$timeout = (int) (getenv('WAIT_FOR_DB_TIMEOUT') ?: 180);
$tables = array_values(array_filter(array_map(
    static fn (string $table): string => trim($table),
    explode(',', getenv('WAIT_FOR_TABLES') ?: ''),
)));

$startedAt = time();

while (true) {
    try {
        $pdo = connect($driver, $host, $port, $database, $username, $password);

        if ($tables === [] || tablesExist($pdo, $driver, $database, $tables)) {
            fwrite(STDOUT, "Database is ready.\n");

            exit(0);
        }

        fwrite(STDOUT, 'Waiting for tables: '.implode(', ', $tables)."...\n");
    } catch (Throwable $exception) {
        fwrite(STDOUT, "Waiting for database connection...\n");
    }

    if ((time() - $startedAt) >= $timeout) {
        fwrite(STDERR, "Timed out while waiting for the database.\n");

        exit(1);
    }

    sleep(2);
}

function connect(
    string $driver,
    string $host,
    ?string $port,
    string $database,
    ?string $username,
    ?string $password,
): PDO {
    return match ($driver) {
        'pgsql' => new PDO(
            sprintf(
                'pgsql:host=%s;port=%s;dbname=%s',
                $host,
                $port ?: '5432',
                $database,
            ),
            $username,
            $password,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION],
        ),
        'mysql', 'mariadb' => new PDO(
            sprintf(
                'mysql:host=%s;port=%s;dbname=%s',
                $host,
                $port ?: '3306',
                $database,
            ),
            $username,
            $password,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION],
        ),
        'sqlite' => new PDO(
            sprintf('sqlite:%s', $database),
            null,
            null,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION],
        ),
        default => throw new RuntimeException("Unsupported database driver [{$driver}] for wait script."),
    };
}

/**
 * @param  list<string>  $tables
 */
function tablesExist(PDO $pdo, string $driver, string $database, array $tables): bool
{
    foreach ($tables as $table) {
        if (! tableExists($pdo, $driver, $database, $table)) {
            return false;
        }
    }

    return true;
}

function tableExists(PDO $pdo, string $driver, string $database, string $table): bool
{
    return match ($driver) {
        'pgsql' => pgsqlTableExists($pdo, $table),
        'mysql', 'mariadb' => mysqlTableExists($pdo, $database, $table),
        'sqlite' => sqliteTableExists($pdo, $table),
        default => false,
    };
}

function pgsqlTableExists(PDO $pdo, string $table): bool
{
    $statement = $pdo->prepare('select to_regclass(:table) is not null');
    $statement->execute([
        'table' => 'public.'.$table,
    ]);

    return (bool) $statement->fetchColumn();
}

function mysqlTableExists(PDO $pdo, string $database, string $table): bool
{
    $statement = $pdo->prepare(
        'select count(*) from information_schema.tables where table_schema = :database and table_name = :table',
    );
    $statement->execute([
        'database' => $database,
        'table' => $table,
    ]);

    return (int) $statement->fetchColumn() > 0;
}

function sqliteTableExists(PDO $pdo, string $table): bool
{
    $statement = $pdo->prepare("select count(*) from sqlite_master where type = 'table' and name = :table");
    $statement->execute([
        'table' => $table,
    ]);

    return (int) $statement->fetchColumn() > 0;
}
