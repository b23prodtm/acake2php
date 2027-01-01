<?php
/**
 * Create the application tables directly from Config/Schema/AppSchema.
 *
 * Why not "cake bake migration"? cakephp/bake is a require-dev package
 * and the production image installs composer dependencies with --no-dev,
 * so the bake command does not exist at first boot ("Unknown command
 * 'cake bake'") and no table was ever created. cakephp/migrations is in
 * require, but there are no committed migration files to run either.
 * Table creation at first boot must not depend on a dev-only code
 * generator: this script reads the same schema definition and issues
 * CREATE TABLE IF NOT EXISTS for every declared table.
 *
 * Connection settings come from the environment only
 * (MYSQL_HOST/MYSQL_TCP_PORT/MYSQL_USER/MYSQL_PASSWORD/MYSQL_DATABASE);
 * no credential is printed. Any failure exits non-zero.
 */

$root = dirname(__DIR__);
$schemaFile = isset($argv[1]) && $argv[1] !== ''
    ? $argv[1]
    : $root . DIRECTORY_SEPARATOR . 'Config' . DIRECTORY_SEPARATOR
        . 'Schema' . DIRECTORY_SEPARATOR . 'AppSchema.php';
if (!is_file($schemaFile) && is_file($root . DIRECTORY_SEPARATOR . $schemaFile)) {
    $schemaFile = $root . DIRECTORY_SEPARATOR . $schemaFile;
}
if (!is_file($schemaFile)) {
    $template = $root . DIRECTORY_SEPARATOR . 'Config' . DIRECTORY_SEPARATOR
        . 'Schema' . DIRECTORY_SEPARATOR . 'AppSchema.template';
    if (is_file($template)) {
        $schemaFile = $template;
    } else {
        fwrite(STDERR, "ERROR: schema file not found: $schemaFile\n");
        exit(1);
    }
}

require $root . DIRECTORY_SEPARATOR . 'Config' . DIRECTORY_SEPARATOR
    . 'Schema' . DIRECTORY_SEPARATOR . 'CakeSchema.php';
require $schemaFile;

$host = getenv('MYSQL_HOST') ?: 'db';
$port = (int)(getenv('MYSQL_TCP_PORT') ?: 3306);
$user = getenv('MYSQL_USER');
$password = getenv('MYSQL_PASSWORD');
$database = getenv('MYSQL_DATABASE');
if (!$user || !$database) {
    fwrite(STDERR, "ERROR: MYSQL_USER and MYSQL_DATABASE must be set\n");
    exit(1);
}

// Optional dedicated test database for CakePHP fixtures. The mysqldb
// image is linuxserver/mariadb: it does not execute
// /docker-entrypoint-initdb.d scripts, and its /config/initdb.d SQL
// bootstrap runs on first boot only, so an existing volume never gains
// the test database from init scripts. Ensure it idempotently here, on
// every application boot, but only when local/CI compose explicitly
// opts in with CREATE_TEST_DATABASE=1. The balena root compose sets it
// to 0, so production creates no test database.
$createTestDatabase = getenv('CREATE_TEST_DATABASE');
if ($createTestDatabase === '1' || $createTestDatabase === 'true') {
    $testDatabase = getenv('TEST_MYSQL_DATABASE');
    $rootPassword = getenv('MYSQL_ROOT_PASSWORD');
    if (!$testDatabase || !preg_match('/^[A-Za-z0-9_]+$/', $testDatabase)) {
        fwrite(STDERR, "ERROR: TEST_MYSQL_DATABASE must contain only "
            . "letters, digits and underscores\\n");
        exit(1);
    }
    if ($testDatabase === $database) {
        fwrite(STDERR, "ERROR: TEST_MYSQL_DATABASE must differ from "
            . "MYSQL_DATABASE\\n");
        exit(1);
    }
    if (!$rootPassword) {
        fwrite(STDERR, "ERROR: MYSQL_ROOT_PASSWORD must be set to "
            . "create the test database\\n");
        exit(1);
    }
    $rootConn = @new mysqli($host, 'root', $rootPassword, '', $port);
    if ($rootConn->connect_errno) {
        fwrite(STDERR, 'ERROR: MariaDB root connection failed: '
            . $rootConn->connect_error . "\\n");
        exit(1);
    }
    $testIdent = '`' . $testDatabase . '`';
    $userLiteral = "'" . $rootConn->real_escape_string($user) . "'";
    $statements = [
        'CREATE DATABASE IF NOT EXISTS ' . $testIdent,
        'GRANT ALL PRIVILEGES ON ' . $testIdent . '.* TO '
            . $userLiteral . "@'%'",
        'FLUSH PRIVILEGES',
    ];
    foreach ($statements as $statement) {
        if (!$rootConn->query($statement)) {
            fwrite(STDERR, 'ERROR: ensuring test database failed: '
                . $rootConn->error . "\\n");
            exit(1);
        }
    }
    $result = $rootConn->query(
        "SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA "
        . "WHERE SCHEMA_NAME = '"
        . $rootConn->real_escape_string($testDatabase) . "'"
    );
    if (!$result || $result->num_rows !== 1) {
        fwrite(STDERR, "ERROR: test database still missing after "
            . "creation\\n");
        exit(1);
    }
    $rootConn->close();
    echo "Test database ready: $testDatabase\\n";
}

$conn = @new mysqli($host, $user, $password, $database, $port);
if ($conn->connect_errno) {
    fwrite(STDERR, 'ERROR: MariaDB connection failed: '
        . $conn->connect_error . "\n");
    exit(1);
}

function quoteIdent($name)
{
    return '`' . str_replace('`', '``', $name) . '`';
}

function columnSql($conn, $name, $attrs, $primaryColumns)
{
    $type = isset($attrs['type']) ? $attrs['type'] : 'string';
    $length = isset($attrs['length']) ? $attrs['length'] : null;
    switch ($type) {
        case 'integer':
            $sql = 'INT' . ($length ? '(' . (int)$length . ')' : '');
            break;
        case 'biginteger':
            $sql = 'BIGINT' . ($length ? '(' . (int)$length . ')' : '');
            break;
        case 'string':
            $sql = 'VARCHAR(' . ($length ? (int)$length : 255) . ')';
            break;
        case 'text':
            $sql = 'TEXT';
            break;
        case 'decimal':
            $sql = 'DECIMAL(' . ($length ? $length : '10,2') . ')';
            break;
        case 'float':
            $sql = 'FLOAT';
            break;
        case 'boolean':
            $sql = 'TINYINT(1)';
            break;
        case 'date':
            $sql = 'DATE';
            break;
        case 'datetime':
        case 'timestamp':
            $sql = 'DATETIME';
            break;
        case 'binary':
            $sql = 'BLOB';
            break;
        case 'mediumbinary':
            $sql = 'MEDIUMBLOB';
            break;
        default:
            fwrite(STDERR, "ERROR: unsupported column type '$type' "
                . "for column '$name'\n");
            exit(1);
    }
    if (!empty($attrs['unsigned'])) {
        $sql .= ' UNSIGNED';
    }
    $isPrimary = in_array($name, $primaryColumns, true);
    $nullable = !empty($attrs['null']) && !$isPrimary;
    $sql .= $nullable ? ' NULL' : ' NOT NULL';
    if (!empty($attrs['autoIncrement'])) {
        $sql .= ' AUTO_INCREMENT';
    } elseif (array_key_exists('default', $attrs)) {
        $default = $attrs['default'];
        if ($default === null) {
            if ($nullable) {
                $sql .= ' DEFAULT NULL';
            }
        } elseif (is_numeric($default)
            && in_array($type, ['integer', 'biginteger', 'decimal', 'float', 'boolean'], true)
        ) {
            $sql .= ' DEFAULT ' . $default;
        } else {
            $sql .= " DEFAULT '" . $conn->real_escape_string((string)$default) . "'";
        }
    }
    return quoteIdent($name) . ' ' . $sql;
}

$schema = new Config\Schema\AppSchema();
$reflect = new ReflectionObject($schema);
$created = [];
foreach ($reflect->getProperties(ReflectionProperty::IS_PUBLIC) as $property) {
    $table = $property->getName();
    $definition = $property->getValue($schema);
    if (!is_array($definition) || $table === 'file') {
        continue;
    }
    $indexes = isset($definition['indexes']) && is_array($definition['indexes'])
        ? $definition['indexes'] : [];
    $params = isset($definition['tableParameters'])
        && is_array($definition['tableParameters'])
        ? $definition['tableParameters'] : [];

    $primaryColumns = [];
    if (isset($indexes['PRIMARY']['column'])) {
        $primaryColumns = (array)$indexes['PRIMARY']['column'];
    } else {
        foreach ($definition as $field => $attrs) {
            if (is_array($attrs) && isset($attrs['key'])
                && $attrs['key'] === 'primary'
            ) {
                $primaryColumns[] = $field;
            }
        }
    }

    $parts = [];
    foreach ($definition as $field => $attrs) {
        if ($field === 'indexes' || $field === 'tableParameters'
            || !is_array($attrs)
        ) {
            continue;
        }
        $parts[] = columnSql($conn, $field, $attrs, $primaryColumns);
    }
    if ($primaryColumns) {
        $parts[] = 'PRIMARY KEY ('
            . implode(', ', array_map('quoteIdent', $primaryColumns)) . ')';
    }
    foreach ($indexes as $indexName => $index) {
        if ($indexName === 'PRIMARY' || !isset($index['column'])) {
            continue;
        }
        $columns = (array)$index['column'];
        $name = substr($table . '_' . implode('_', $columns) . '_idx', 0, 64);
        $parts[] = (!empty($index['unique']) ? 'UNIQUE KEY ' : 'KEY ')
            . quoteIdent($name) . ' ('
            . implode(', ', array_map('quoteIdent', $columns)) . ')';
    }

    $engine = isset($params['engine']) ? $params['engine'] : 'InnoDB';
    $charset = isset($params['charset']) ? $params['charset'] : 'utf8';
    $collate = isset($params['collate']) ? $params['collate'] : 'utf8_general_ci';
    $sql = 'CREATE TABLE IF NOT EXISTS ' . quoteIdent($table)
        . ' (' . implode(', ', $parts) . ')'
        . ' ENGINE=' . $engine
        . ' DEFAULT CHARSET=' . $charset
        . ' COLLATE=' . $collate;
    if (!$conn->query($sql)) {
        fwrite(STDERR, "ERROR: creating table '$table' failed: "
            . $conn->error . "\n");
        exit(1);
    }
    $created[] = $table;
}

if (!$created) {
    fwrite(STDERR, "ERROR: no table declared in $schemaFile\n");
    exit(1);
}

// Verify, do not trust: every declared table must now exist.
$result = $conn->query('SHOW TABLES');
$existing = [];
while ($row = $result->fetch_row()) {
    $existing[] = $row[0];
}
$missing = array_diff($created, $existing);
if ($missing) {
    fwrite(STDERR, 'ERROR: tables still missing after creation: '
        . implode(', ', $missing) . "\n");
    exit(1);
}

$seeds = [
    'posts' => "INSERT INTO posts (title, slug, body, status, created, modified, published_at) VALUES
        ('Welcome to acake2php', 'welcome-to-acake2php', 'Welcome to the acake2php demo.', 'published', NOW(), NOW(), NOW()),
        ('Explore the demo', 'explore-the-demo', 'Explore our posts and guestbook.', 'published', NOW(), NOW(), NOW()),
        ('A draft post', 'a-draft-post', 'This post is not published.', 'draft', NOW(), NOW(), NULL)",
    'guestbook_entries' => "INSERT INTO guestbook_entries (author, message, status, created) VALUES
        ('Alice', 'Welcome to the guestbook!', 'visible', NOW()),
        ('Bob', 'Enjoy exploring the demo.', 'visible', NOW())",
];
foreach ($seeds as $table => $sql) {
    if (!in_array($table, $created, true)) {
        continue;
    }
    // Serialize empty checks across simultaneous initializations.
    $lock = 'acake2php_seed_' . md5($database . ':' . $table);
    $result = $conn->query("SELECT GET_LOCK('$lock', 30)");
    if (!$result || (int)$result->fetch_row()[0] !== 1) {
        fwrite(STDERR, "ERROR: could not lock demo seed for '$table'\n");
        exit(1);
    }
    $result = $conn->query('SELECT 1 FROM ' . quoteIdent($table) . ' LIMIT 1');
    if (!$result || (!$result->num_rows && !$conn->query($sql))) {
        fwrite(STDERR, "ERROR: seeding '$table' failed: " . $conn->error . "\n");
        exit(1);
    }
    $conn->query("SELECT RELEASE_LOCK('$lock')");
}
echo 'Tables ready (' . count($created) . '): '
    . implode(', ', $created) . "\n";
