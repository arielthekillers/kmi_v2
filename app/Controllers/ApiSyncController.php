<?php

namespace App\Controllers;

use App\Core\Database;

class ApiSyncController
{
    public function handleSync()
    {
        header('Content-Type: application/json; charset=utf-8');

        // 1. Verify Secret Key
        $secret = $_POST['secret'] ?? '';
        $expectedSecret = getenv('SYNC_SECRET_KEY');

        if (empty($expectedSecret) || !hash_equals($expectedSecret, (string)$secret)) {
            http_response_code(403);
            echo json_encode(['error' => 'Invalid or missing secret key.']);
            return;
        }

        $action = $_POST['action'] ?? '';

        $db = Database::getInstance();
        $conn = $db->getConnection();

        if ($action === 'export_meta') {
            // READ-ONLY: Ambil daftar tabel dasar, struktur CREATE TABLE, dan perkiraan/jumlah baris
            @set_time_limit(120);
            $stmt = $conn->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'");
            $tables = $stmt->fetchAll(\PDO::FETCH_COLUMN);
            $meta = [];

            foreach ($tables as $table) {
                $safeTable = str_replace('`', '', $table);
                $createRow = $conn->query("SHOW CREATE TABLE `$safeTable`")->fetch(\PDO::FETCH_ASSOC);
                $countVal = (int)$conn->query("SELECT COUNT(*) FROM `$safeTable`")->fetchColumn();
                $meta[] = [
                    'table' => $safeTable,
                    'create_sql' => $createRow['Create Table'] ?? '',
                    'row_count' => $countVal
                ];
            }

            echo json_encode(['success' => true, 'tables' => $meta], JSON_INVALID_UTF8_SUBSTITUTE);
            return;
        } elseif ($action === 'export_table') {
            // READ-ONLY: Ekspor isi satu tabel secara bertahap (chunked)
            @set_time_limit(120);
            $table = trim((string)($_POST['table'] ?? ''));
            $offset = max(0, (int)($_POST['offset'] ?? 0));
            $limit = max(1, min(5000, (int)($_POST['limit'] ?? 1000)));

            $validTables = $conn->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(\PDO::FETCH_COLUMN);
            if (!in_array($table, $validTables, true)) {
                http_response_code(400);
                echo json_encode(['error' => 'Invalid table name.']);
                return;
            }

            $cols = $conn->query("SHOW COLUMNS FROM `$table`")->fetchAll(\PDO::FETCH_COLUMN);
            $stmtData = $conn->prepare("SELECT * FROM `$table` LIMIT :limit OFFSET :offset");
            $stmtData->bindValue(':limit', $limit, \PDO::PARAM_INT);
            $stmtData->bindValue(':offset', $offset, \PDO::PARAM_INT);
            $stmtData->execute();
            $rows = $stmtData->fetchAll(\PDO::FETCH_NUM);

            echo json_encode([
                'success' => true,
                'table' => $table,
                'columns' => $cols,
                'rows' => $rows,
                'count' => count($rows)
            ], JSON_INVALID_UTF8_SUBSTITUTE);
            return;
        } elseif ($action === 'compare') {
            // Receive local schema and compare
            $localSchemaJson = $_POST['schema'] ?? '{}';
            $localSchema = json_decode($localSchemaJson, true);

            if (!is_array($localSchema)) {
                echo json_encode(['error' => 'Invalid schema data.']);
                return;
            }

            // Get Prod Tables
            $stmt = $conn->query("SHOW TABLES");
            $prodTables = $stmt->fetchAll(\PDO::FETCH_COLUMN);

            $queriesToRun = [];

            foreach ($localSchema as $table => $tableData) {
                if (!in_array($table, $prodTables)) {
                    // Table missing in prod, get CREATE TABLE statement
                    $queriesToRun[] = $tableData['create_sql'] . ";";
                } else {
                    // Compare columns
                    $stmt = $conn->query("SHOW COLUMNS FROM `$table`");
                    $prodCols = $stmt->fetchAll(\PDO::FETCH_COLUMN);
                    
                    $localCols = $tableData['columns'];
                    $missingCols = array_diff($localCols, $prodCols);
                    
                    if (!empty($missingCols)) {
                        $createSqlLines = explode("\n", $tableData['create_sql']);
                        
                        foreach ($missingCols as $col) {
                            $defLine = "";
                            foreach ($createSqlLines as $line) {
                                $trimmed = trim($line);
                                if (strpos($trimmed, "`$col`") === 0) {
                                    $defLine = rtrim($trimmed, ",");
                                    break;
                                }
                            }
                            if ($defLine) {
                                $queriesToRun[] = "ALTER TABLE `$table` ADD COLUMN $defLine;";
                            }
                        }
                    }
                }
            }

            echo json_encode(['success' => true, 'queries' => $queriesToRun]);

        } elseif ($action === 'apply') {
            $queriesJson = $_POST['queries'] ?? '[]';
            $queries = json_decode($queriesJson, true);

            if (!is_array($queries)) {
                echo json_encode(['error' => 'Invalid queries data.']);
                return;
            }

            $success = 0;
            $errors = [];
            
            // Disable foreign key checks to allow creating tables in any order
            $conn->exec("SET FOREIGN_KEY_CHECKS = 0;");
            
            foreach ($queries as $sql) {
                try {
                    $conn->exec($sql);
                    $success++;
                } catch (\PDOException $e) {
                    $errors[] = "Error running: $sql | " . $e->getMessage();
                }
            }

            // Re-enable foreign key checks
            $conn->exec("SET FOREIGN_KEY_CHECKS = 1;");

            echo json_encode(['success' => true, 'executed' => $success, 'errors' => $errors]);
        } else {
            echo json_encode(['error' => 'Invalid action.']);
        }
    }
}
