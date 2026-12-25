<?php

declare(strict_types=1);

namespace App\Model;

class DeviceModel extends Database
{
    /**
     * @return list<array{device_id: int, device_type: string, damage_possible: int}>
     */
    public function getAllDevices(): array
    {
        return $this->select("SELECT device_id, device_type, damage_possible FROM devices ORDER BY device_id ASC");
    }

    /**
     * @return array{device_id: int, device_type: string, damage_possible: int}|null
     */
    public function getDeviceById(int $id): ?array
    {
        $rows = $this->select(
            "SELECT device_id, device_type, damage_possible FROM devices WHERE device_id = ?",
            ["i", $id]
        );

        return $rows[0] ?? null;
    }

    /**
     * @param array{device_id: int, device_type: string, damage_possible: int} $data
     */
    public function insertNewDevice(array $data): void
    {
        $this->simpleStatementHandler(
            "INSERT INTO devices (device_id, device_type, damage_possible) VALUES(?, ?, ?)",
            ["isi", [$data['device_id'], $data['device_type'], $data['damage_possible']]]
        );
    }

    /**
     * @param array{device_id: int, device_type: string, damage_possible: int} $data
     */
    public function updateOneDevice(array $data): void
    {
        $this->simpleStatementHandler(
            "UPDATE devices SET device_type = ?, damage_possible = ? WHERE device_id = ?",
            ["sii", [$data['device_type'], $data['damage_possible'], $data['device_id']]]
        );
    }

    /**
     * @return bool false if there was no such device
     */
    public function deleteDeviceById(int $id): bool
    {
        return $this->simpleStatementHandler("DELETE FROM devices WHERE device_id = ?", ["i", $id]) > 0;
    }
}
