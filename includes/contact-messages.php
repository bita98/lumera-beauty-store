<?php

function ensureContactMessagesTable(PDO $pdo): void
{
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS contact_messages (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            name VARCHAR(150) NOT NULL,
            email VARCHAR(255) NOT NULL,
            subject VARCHAR(200) DEFAULT NULL,
            message TEXT NOT NULL,
            is_read TINYINT(1) NOT NULL DEFAULT 0,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );

    $columns = $pdo->query('SHOW COLUMNS FROM contact_messages')->fetchAll(PDO::FETCH_COLUMN);

    if (!in_array('is_read', $columns, true)) {
        $pdo->exec(
            'ALTER TABLE contact_messages
             ADD COLUMN is_read TINYINT(1) NOT NULL DEFAULT 0'
        );
    }
}

function contactMessagesUnreadCount(PDO $pdo): int
{
    try {
        ensureContactMessagesTable($pdo);

        return (int) $pdo->query(
            'SELECT COUNT(*) FROM contact_messages WHERE is_read = 0'
        )->fetchColumn();
    } catch (PDOException $exception) {
        error_log('contactMessagesUnreadCount failed: ' . $exception->getMessage());

        return 0;
    }
}
