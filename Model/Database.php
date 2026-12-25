<?php

declare(strict_types=1);

namespace App\Model;

class Database
{
    protected \mysqli $connection;

    public function __construct()
    {
        // Database errors are thrown as mysqli_sql_exception instead of being returned as false.
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

        $this->connection = new \mysqli(DB_HOST, DB_USERNAME, DB_PASSWORD, DB_DATABASE_NAME, DB_PORT);
        $this->connection->set_charset('utf8mb4');
    }

    /**
     * @param array{0?: string, 1?: mixed} $params types and values for bind_param
     * @return list<array<string, mixed>>
     */
    public function select(string $query, array $params = []): array
    {
        $stmt = $this->executeStatement($query, $params);
        $result = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return $result;
    }

    /**
     * @param array{0?: string, 1?: mixed} $params types and values for bind_param
     * @return int number of affected rows
     */
    public function simpleStatementHandler(string $query, array $params = []): int
    {
        $stmt = $this->executeStatement($query, $params);
        $affected = (int) $stmt->affected_rows;
        $stmt->close();

        return $affected;
    }

    /**
     * @param array{0?: string, 1?: mixed} $params
     */
    private function executeStatement(string $query, array $params): \mysqli_stmt
    {
        $stmt = $this->connection->prepare($query);

        if ($params) {
            $values = is_array($params[1]) ? $params[1] : [$params[1]];
            $stmt->bind_param($params[0], ...$values);
        }

        $stmt->execute();

        return $stmt;
    }
}
