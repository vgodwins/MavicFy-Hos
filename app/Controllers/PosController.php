<?php

namespace App\Controllers;

use App\Http\Request;
use App\Security;

class PosController
{
    private string $salesStore = 'data/pos_sales.json';
    private string $inventoryStore = 'data/inventory.json';
    private string $medicinesStore = 'data/medicines.json';
    private string $paymentsStore = 'data/payments.json';

    public function index(Request $req, string $hospitalId): array
    {
        $items = read_json($this->salesStore);
        return array_values(array_filter($items, fn($s) => ($s['hospital_id'] ?? null) === $hospitalId));
    }

    /**
     * Process POS checkout: decrement inventory, record sale, append payment.
     * Allowed roles: Cashier, Accountant, HospitalAdmin.
     */
    public function checkout(Request $req, string $hospitalId): array
    {
        Security::requireRole($req, ['Cashier', 'Accountant', 'HospitalAdmin']);

        $payload = $req->body;
        $items = is_array($payload['items'] ?? null) ? $payload['items'] : [];
        if (empty($items)) {
            return ['error' => 'No items'];
        }

        // Load stores
        $inventory = read_json($this->inventoryStore);
        $medicines = read_json($this->medicinesStore);
        $sales = read_json($this->salesStore);
        $payments = read_json($this->paymentsStore);

        // Normalize items and compute total
        $normalized = [];
        $total = 0.0;
        foreach ($items as $it) {
            $qty = (int)($it['quantity'] ?? 0);
            $barcode = trim((string)($it['barcode'] ?? ''));
            if ($qty <= 0) { continue; }

            // Find medicine by barcode to enrich name/price if missing
            $med = null;
            if ($barcode !== '') {
                foreach ($medicines as $m) {
                    if (($m['hospital_id'] ?? null) === $hospitalId && ($m['barcode'] ?? '') === $barcode) { $med = $m; break; }
                }
            }
            $name = $it['name'] ?? ($med['name'] ?? 'Item');
            $price = (float)($it['price'] ?? ($med['price'] ?? 0));
            $lineTotal = $price * $qty;
            $total += $lineTotal;
            $normalized[] = [
                'barcode' => $barcode,
                'name' => $name,
                'price' => $price,
                'quantity' => $qty,
                'line_total' => $lineTotal
            ];

            // Decrement inventory where sku matches barcode
            if ($barcode !== '') {
                foreach ($inventory as &$inv) {
                    if (($inv['hospital_id'] ?? null) === $hospitalId && ($inv['sku'] ?? '') === $barcode) {
                        $current = (int)($inv['quantity'] ?? 0);
                        $inv['quantity'] = max(0, $current - $qty);
                        break;
                    }
                }
                unset($inv);
            }
        }

        // Create sale record
        $sale = [
            'id' => uuidv4(),
            'hospital_id' => $hospitalId,
            'items' => $normalized,
            'total' => $total,
            'customer_name' => $payload['customer_name'] ?? '',
            'method' => $payload['method'] ?? 'Cash',
            'reference' => $payload['reference'] ?? '',
            'notes' => $payload['notes'] ?? '',
            'created_at' => date('c')
        ];
        $sales[] = $sale;

        // Append payment record
        $payment = [
            'id' => uuidv4(),
            'hospital_id' => $hospitalId,
            'method' => $sale['method'],
            'amount' => $sale['total'],
            'reference' => $sale['reference'],
            'notes' => 'POS sale ' . $sale['id'],
            'created_at' => date('c')
        ];
        $payments[] = $payment;

        // Persist
        write_json($this->inventoryStore, $inventory);
        write_json($this->salesStore, $sales);
        write_json($this->paymentsStore, $payments);

        return $sale;
    }
}

