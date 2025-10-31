<?php

namespace App\Controllers;

use App\Http\Request;
use App\Security;

class ResourceController
{
    private string $store;
    private bool $hospitalScoped;
    private array $writeRoles;

    public function __construct(string $store, bool $hospitalScoped = true, array $writeRoles = [])
    {
        $this->store = $store;
        $this->hospitalScoped = $hospitalScoped;
        $this->writeRoles = $writeRoles;
    }

    public function index(Request $req, ?string $hospitalId = null): array
    {
        $items = read_json($this->store);
        if ($this->hospitalScoped) {
            if (!$hospitalId) return [];
            return array_values(array_filter($items, fn($p) => ($p['hospital_id'] ?? null) === $hospitalId));
        }
        return $items;
    }

    public function show(Request $req, ?string $hospitalId, string $id): array
    {
        $items = read_json($this->store);
        foreach ($items as $item) {
            if ($item['id'] === $id && (!$this->hospitalScoped || ($item['hospital_id'] ?? null) === $hospitalId)) {
                return $item;
            }
        }
        return ['error' => 'Not found'];
    }

    public function store(Request $req, ?string $hospitalId = null): array
    {
        if (!empty($this->writeRoles)) {
            Security::requireRole($req, $this->writeRoles);
        }
        $payload = $req->body;
        $items = read_json($this->store);
        $new = array_merge($payload, [
            'id' => uuidv4(),
            'created_at' => date('c')
        ]);
        if ($this->hospitalScoped) {
            $new['hospital_id'] = $hospitalId;
        }
        $items[] = $new;
        write_json($this->store, $items);
        return $new;
    }

    public function update(Request $req, ?string $hospitalId, string $id): array
    {
        if (!empty($this->writeRoles)) {
            Security::requireRole($req, $this->writeRoles);
        }
        $payload = $req->body;
        $items = read_json($this->store);
        foreach ($items as &$item) {
            if ($item['id'] === $id && (!$this->hospitalScoped || ($item['hospital_id'] ?? null) === $hospitalId)) {
                $item = array_merge($item, array_intersect_key($payload, $item));
                write_json($this->store, $items);
                return $item;
            }
        }
        return ['error' => 'Not found'];
    }
}

