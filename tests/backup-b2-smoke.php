<?php
// Standalone integration test. Only run against a disposable database.
require __DIR__ . '/../system/classes/dbbackup.class.php';
if (getenv('GEEKLOG_BACKUP_TEST_DB') !== 'geeklog_backup_ci') {
    throw new RuntimeException('A dedicated disposable database is required.');
}
$db = new mysqli('127.0.0.1', 'root', 'test', 'geeklog_backup_ci', 3306);
if ($db->connect_errno) { throw new RuntimeException($db->connect_error); }
function DB_query($sql) {
    global $db;
    $result = $db->query($sql);
    if ($result === false) { throw new RuntimeException($db->error); }
    return $result;
}
function DB_fetchArray($result, $both = true) {
    return $result->fetch_array($both ? MYSQLI_BOTH : MYSQLI_ASSOC);
}
function DB_escapeString($value) {
    global $db;
    return $db->real_escape_string($value);
}
function COM_errorLog($message) { throw new RuntimeException($message); }
function check($condition, $message) {
    if (!$condition) { throw new RuntimeException($message); }
}
$mode = isset($argv[1]) ? $argv[1] : '';
check(in_array($mode, array('timestamp', 'batch'), true), 'Unknown test mode');
$dir = sys_get_temp_dir() . '/geeklog-backup-' . uniqid();
mkdir($dir);
$_CONF = array('backup_path' => $dir . '/', 'dbdump_max_files' => 0);
$_TABLES = array('fixture' => 'backup_fixture');
$_VARS = array();
$_DB_host = 'localhost';
$_DB_name = 'geeklog_backup_ci';
$counts = $mode === 'timestamp' ? array(2) : array(9999, 10000, 10001, 20001);
try {
    foreach ($counts as $count) {
        foreach (array(false, true) as $gzip) {
            foreach (array(false, true) as $ajax) {
                DB_query('DROP TABLE IF EXISTS backup_fixture');
                if ($mode === 'timestamp') {
                    DB_query('CREATE TABLE backup_fixture (id BIGINT PRIMARY KEY, ts TIMESTAMP NULL, ms TIMESTAMP(3) NULL, us TIMESTAMP(6) NULL, dt DATETIME NULL, d DATE NULL, t TIME NULL, n INT, txt VARCHAR(100))');
                    DB_query("INSERT INTO backup_fixture VALUES (1,'2026-12-03 08:30:00','2026-12-03 08:30:00.123','2026-12-03 08:30:00.123456','2026-12-03 08:30:00','2026-12-03','08:30:00',42,'O''Brien'),(2,NULL,NULL,NULL,NULL,NULL,NULL,-7,'')");
                } else {
                    DB_query('CREATE TABLE backup_fixture (id INT PRIMARY KEY)');
                    for ($i = 1; $i <= $count; $i += 500) {
                        $values = array();
                        for ($j = $i; $j <= min($count, $i + 499); $j++) { $values[] = '(' . $j . ')'; }
                        DB_query('INSERT INTO backup_fixture VALUES ' . implode(',', $values));
                    }
                }
                $expected = DB_query('SELECT * FROM backup_fixture ORDER BY id')->fetch_all(MYSQLI_ASSOC);
                $_CONF['dbdump_gzip'] = $gzip;
                $backup = new dbBackup();
                $filename = $backup->getBackupFilename();
                if ($ajax) {
                    check($backup->initBackup(), 'init failed');
                    $start = 0;
                    do {
                        list($rc, $processed, $next) = $backup->backupTable('backup_fixture', false, $start);
                        check($rc !== -2 && ($rc !== 1 || $next > $start), 'backup did not progress');
                        $start = $next;
                    } while ($rc === 1);
                    check($backup->completeBackup(), 'completion failed');
                } else {
                    check($backup->performBackUp(), 'backup failed');
                }
                $files = glob($dir . '/*.sql*');
                check(count($files) === 1, 'expected one backup file');
                $path = $files[0];
                $sql = $gzip ? file_get_contents('compress.zlib://' . $path) : file_get_contents($path);
                check(is_string($sql) && strpos($sql, 'Database Backup Finished.') !== false, 'incomplete backup');
                check($db->multi_query($sql), 'restore failed: ' . $db->error);
                do {
                    if ($result = $db->store_result()) { $result->free(); }
                    if (!$db->more_results()) { break; }
                    check($db->next_result(), 'restore failed: ' . $db->error);
                } while (true);
                $actual = DB_query('SELECT * FROM backup_fixture ORDER BY id')->fetch_all(MYSQLI_ASSOC);
                check($expected === $actual, 'restored rows differ');
                unlink($path);
                echo "PASS $mode rows=$count gzip=" . (int)$gzip . " ajax=" . (int)$ajax . PHP_EOL;
            }
        }
    }
} finally {
    DB_query('DROP TABLE IF EXISTS backup_fixture');
    foreach (glob($dir . '/*') as $file) { unlink($file); }
    rmdir($dir);
}
