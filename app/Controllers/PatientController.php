<?php

namespace App\Controllers;

use App\Http\Request;
use App\Security;

class PatientController
{
    private string $store = 'data/patients.json';

    public function index(Request $req, string $hospitalId): array
    {
        $items = read_json($this->store);
        return array_values(array_filter($items, fn($p) => ($p['hospital_id'] ?? null) === $hospitalId));
    }

    public function show(Request $req, string $hospitalId, string $patientId): array
    {
        $items = read_json($this->store);
        foreach ($items as $item) {
            if ($item['id'] === $patientId && ($item['hospital_id'] ?? null) === $hospitalId) {
                return $item;
            }
        }
        return ['error' => 'Patient not found'];
    }

    public function store(Request $req, string $hospitalId): array
    {
        Security::requireRole($req, ['Receptionist', 'Doctor', 'HospitalAdmin']);
        $payload = $req->body;
        $items = read_json($this->store);
        $new = [
            'id' => uuidv4(),
            'hospital_id' => $hospitalId,
            'first_name' => $payload['first_name'] ?? 'Unknown',
            'last_name' => $payload['last_name'] ?? 'Unknown',
            'dob' => $payload['dob'] ?? null,
            'sex' => $payload['sex'] ?? null,
            'phone' => $payload['phone'] ?? null,
            'email' => $payload['email'] ?? null,
            'address' => $payload['address'] ?? null,
            'created_at' => date('c')
        ];
        $items[] = $new;
        write_json($this->store, $items);
        return $new;
    }

    public function update(Request $req, string $hospitalId, string $patientId): array
    {
        Security::requireRole($req, ['Doctor', 'HospitalAdmin']);
        $payload = $req->body;
        $items = read_json($this->store);
        foreach ($items as &$item) {
            if ($item['id'] === $patientId && ($item['hospital_id'] ?? null) === $hospitalId) {
                $item = array_merge($item, array_intersect_key($payload, $item));
                write_json($this->store, $items);
                return $item;
            }
        }
        return ['error' => 'Patient not found'];
    }
}

