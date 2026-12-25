<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Model\DeviceModel;

class DeviceController extends BaseController
{
    private const DUPLICATE_ENTRY = 1062; // MySQL error number

    protected string $apiName = 'devices';

    /**
     * Method GET
     * All records
     * .../api/devices
     */
    protected function indexAction(): string
    {
        return $this->response((new DeviceModel())->getAllDevices(), 200);
    }

    /**
     * Method GET
     * One record by id
     * .../api/devices/{id}
     */
    protected function viewAction(): string
    {
        $id = $this->getId();
        $device = (new DeviceModel())->getDeviceById($id);

        if ($device === null) {
            throw new HttpException(404, "Device with id=$id not found");
        }

        return $this->response($device, 200);
    }

    /**
     * Method POST
     * Insert new record
     * .../api/devices + form-data or JSON {device_id, device_type, damage_possible}
     */
    protected function createAction(): string
    {
        $errors = [];
        $data = [
            'device_id' => $this->readDeviceId($errors),
            'device_type' => $this->readDeviceType($errors),
            'damage_possible' => $this->readDamagePossible($errors),
        ];
        if ($errors) {
            return $this->response(['error' => 'Invalid input', 'fields' => $errors], 400);
        }

        try {
            (new DeviceModel())->insertNewDevice($data);
        } catch (\mysqli_sql_exception $e) {
            if ($e->getCode() === self::DUPLICATE_ENTRY) {
                throw new HttpException(409, "Device with id={$data['device_id']} already exists");
            }
            throw $e;
        }

        return $this->response($data, 201);
    }

    /**
     * Method PUT
     * Update one record by id
     * .../api/devices/{id} + x-www-form-urlencoded or JSON {device_type, damage_possible}
     */
    protected function updateAction(): string
    {
        $id = $this->getId();

        $errors = [];
        $data = [
            'device_id' => $id,
            'device_type' => $this->readDeviceType($errors),
            'damage_possible' => $this->readDamagePossible($errors),
        ];
        if ($errors) {
            return $this->response(['error' => 'Invalid input', 'fields' => $errors], 400);
        }

        // The number of changed rows cannot tell "not found" from "nothing changed",
        // so the device is looked up first.
        $deviceModel = new DeviceModel();
        if ($deviceModel->getDeviceById($id) === null) {
            throw new HttpException(404, "Device with id=$id not found");
        }
        $deviceModel->updateOneDevice($data);

        return $this->response($data, 200);
    }

    /**
     * Method DELETE
     * Delete one record by id
     * .../api/devices/{id}
     */
    protected function deleteAction(): string
    {
        $id = $this->getId();

        if (!(new DeviceModel())->deleteDeviceById($id)) {
            throw new HttpException(404, "Device with id=$id not found");
        }

        return $this->response(['message' => 'Data deleted'], 200);
    }

    /**
     * @param array<string, string> $errors
     */
    private function readDeviceId(array &$errors): int
    {
        $id = $this->parseId($this->requestParams['device_id'] ?? null);
        if ($id === null) {
            $errors['device_id'] = 'Required, a positive integer';
        }

        return $id ?? 0;
    }

    /**
     * @param array<string, string> $errors
     */
    private function readDeviceType(array &$errors): string
    {
        $value = $this->requestParams['device_type'] ?? null;
        $text = is_string($value) ? trim($value) : '';

        if ($text === '' || mb_strlen($text) > 255) {
            $errors['device_type'] = 'Required, a text of 1 to 255 characters';
        }

        return $text;
    }

    /**
     * @param array<string, string> $errors
     */
    private function readDamagePossible(array &$errors): int
    {
        $value = $this->requestParams['damage_possible'] ?? null;

        if (!in_array($value, [0, 1, '0', '1', true, false], true)) {
            $errors['damage_possible'] = 'Required, 0 or 1';

            return 0;
        }

        return (int) $value;
    }
}
