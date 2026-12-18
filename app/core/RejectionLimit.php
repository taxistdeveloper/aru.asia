<?php

/**
 * Пауза на подачу после нескольких отказов модератора подряд (реклама, мероприятия).
 * Таблица хранит счётчик отказов и время окончания паузы для каждого заявителя.
 */
class RejectionLimit
{
    const MAX_REJECTIONS = 3;
    const BLOCK_HOURS = 12;

    private $db;
    private $table;
    private $keyColumn;

    /** $table и $keyColumn — только константы из кода, в SQL они подставляются как есть */
    public function __construct(PDO $db, string $table, string $keyColumn)
    {
        $this->db = $db;
        $this->table = $table;
        $this->keyColumn = $keyColumn;
    }

    /** Учитывает отказ. На третьем подряд включает паузу и начинает счёт заново. */
    public function add($key): void
    {
        $this->db->prepare("INSERT INTO {$this->table} ({$this->keyColumn}, rejections) VALUES (:key, 1)
                ON DUPLICATE KEY UPDATE rejections = rejections + 1")
            ->execute([':key' => $key]);
        $this->db->prepare("UPDATE {$this->table} SET rejections = 0, blocked_until = :until
                WHERE {$this->keyColumn} = :key AND rejections >= :max")
            ->execute([
                ':until' => date('Y-m-d H:i:s', time() + self::BLOCK_HOURS * 3600),
                ':key' => $key,
                ':max' => self::MAX_REJECTIONS,
            ]);
    }

    /** Одобрение прерывает серию отказов */
    public function reset($key): void
    {
        $this->db->prepare("UPDATE {$this->table} SET rejections = 0 WHERE {$this->keyColumn} = :key")
            ->execute([':key' => $key]);
    }

    /** Когда закончится пауза (d.m.Y H:i) или null, если подавать можно */
    public function blockedUntil($key): ?string
    {
        $stmt = $this->db->prepare("SELECT blocked_until FROM {$this->table} WHERE {$this->keyColumn} = :key");
        $stmt->execute([':key' => $key]);
        $until = strtotime((string)$stmt->fetchColumn());
        return $until && $until > time() ? date('d.m.Y H:i', $until) : null;
    }
}
