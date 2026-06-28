<?php

namespace App\Models;

use PDO;

abstract class Model
{
    protected PDO $db;
    protected string $table;
    protected string $primaryKey = 'id';

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function findAll(array $orderBy = []): array
    {
        $sql = "SELECT * FROM {$this->table}";
        if (!empty($orderBy)) {
            $parts = [];
            foreach ($orderBy as $col => $dir) {
                $dir = strtoupper($dir) === 'DESC' ? 'DESC' : 'ASC';
                $parts[] = "`{$col}` {$dir}";
            }
            $sql .= ' ORDER BY ' . implode(', ', $parts);
        }

        return $this->db->query($sql)->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE {$this->primaryKey} = :id");
        $stmt->execute(['id' => $id]);

        $result = $stmt->fetch();
        return $result === false ? null : $result;
    }

    public function find(array $conditions, array $order = []): array
    {
        $clauses = [];
        $params = [];
        foreach ($conditions as $column => $value) {
            $clauses[] = "{$column} = :{$column}";
            $params[$column] = $value;
        }

        $sql = "SELECT * FROM {$this->table}";
        if ($clauses) {
            $sql .= ' WHERE ' . implode(' AND ', $clauses);
        }
        if ($order) {
            $sql .= ' ORDER BY ' . implode(',', array_map(fn($k, $v) => "$k $v", array_keys($order), $order));
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public function save(array $data): int
    {
        $columns = array_keys($data);
        $placeholders = array_map(fn($column) => ":{$column}", $columns);

        $sql = sprintf(
            'INSERT INTO %s (%s) VALUES (%s)',
            $this->table,
            implode(', ', $columns),
            implode(', ', $placeholders)
        );

        $stmt = $this->db->prepare($sql);
        $stmt->execute($data);

        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $set = [];
        foreach ($data as $column => $value) {
            $set[] = "{$column} = :{$column}";
        }

        $data['id'] = $id;
        $sql = sprintf(
            'UPDATE %s SET %s WHERE %s = :id',
            $this->table,
            implode(', ', $set),
            $this->primaryKey
        );

        $stmt = $this->db->prepare($sql);
        return $stmt->execute($data);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM {$this->table} WHERE {$this->primaryKey} = :id");
        return $stmt->execute(['id' => $id]);
    }
}
