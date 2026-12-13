<?php

namespace App\Models;

use CodeIgniter\Model;

class SettingModel extends Model
{
    protected $table            = 'settings';
    protected $primaryKey       = 'key';
    protected $useAutoIncrement = false;
    protected $returnType       = 'array';
    protected $useTimestamps    = true;

    protected $allowedFields = ['key', 'value'];

    public function getValue(string $key, ?string $default = null): ?string
    {
        $row = $this->find($key);

        return is_array($row) ? ($row['value'] ?? $default) : $default;
    }

    public function getBool(string $key, bool $default = false): bool
    {
        $val = $this->getValue($key);
        if ($val === null) {
            return $default;
        }

        return in_array(strtolower(trim($val)), ['1', 'true', 'yes', 'on'], true);
    }

    public function setValue(string $key, ?string $value): void
    {
        $existing = $this->find($key);
        if ($existing === null) {
            $this->insert(['key' => $key, 'value' => $value]);
            return;
        }

        $this->update($key, ['value' => $value]);
    }
}
