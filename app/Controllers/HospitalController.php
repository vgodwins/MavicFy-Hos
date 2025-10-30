<?php

namespace App\Controllers;

use App\Http\Request;
use App\Security;

class HospitalController
{
    private string $store = 'data/hospitals.json';

    public function index(Request $req): array
    {
        $items = read_json($this->store);
        return $items;
    }

    public function show(Request $req, string $id): array
    {
        $items = read_json($this->store);
        foreach ($items as $item) {
            if ($item['id'] === $id) {
                return $item;
            }
        }
        return ['error' => 'Hospital not found'];
    }

    public function store(Request $req): array
    {
        Security::requireRole($req, ['SuperAdmin', 'HospitalAdmin']);
        $payload = $req->body;
        $items = read_json($this->store);
        $new = [
            'id' => uuidv4(),
            'name' => $payload['name'] ?? 'Unnamed',
            'code' => $payload['code'] ?? null,
            'address' => $payload['address'] ?? null,
            'phone' => $payload['phone'] ?? null,
            'email' => $payload['email'] ?? null,
            'status' => 'active',
            'created_at' => date('c')
        ];
        $items[] = $new;
        write_json($this->store, $items);
        return $new;
    }

    public function update(Request $req, string $id): array
    {
        Security::requireRole($req, ['SuperAdmin', 'HospitalAdmin']);
        $payload = $req->body;
        $items = read_json($this->store);
        foreach ($items as &$item) {
            if ($item['id'] === $id) {
                $item = array_merge($item, array_intersect_key($payload, $item));
                write_json($this->store, $items);
                return $item;
            }
        }
        return ['error' => 'Hospital not found'];
    }
}

