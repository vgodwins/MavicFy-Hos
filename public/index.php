<?php

require __DIR__ . '/../app/helpers.php';

spl_autoload_register(function ($class) {
    $prefix = 'App\\';
    $base_dir = __DIR__ . '/../app/';
    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }
    $relative_class = substr($class, $len);
    $file = $base_dir . str_replace('\\', '/', $relative_class) . '.php';
    if (file_exists($file)) {
        require $file;
    }
});

use App\Http\Request;
use App\Router;
use App\Controllers\HospitalController;
use App\Controllers\PatientController;
use App\Controllers\ResourceController;
use App\Controllers\PosController;

$req = new Request();
$router = new Router();

// Serve SPA index.html at root path
if ($req->method === 'GET' && ($req->path === '/' || $req->path === '')) {
    header('Content-Type: text/html; charset=utf-8');
    readfile(__DIR__ . '/index.html');
    exit;
}

$hospital = new HospitalController();
$patient = new PatientController();

// Generic module controllers (hospital-scoped unless noted)
$appointments = new ResourceController('data/appointments.json', true, ['Receptionist', 'Doctor', 'HospitalAdmin']);
$invoices = new ResourceController('data/invoices.json', true, ['Accountant', 'HospitalAdmin', 'SuperAdmin']);
$payments = new ResourceController('data/payments.json', true, ['Cashier', 'Accountant', 'HospitalAdmin']);
$staff = new ResourceController('data/staff.json', true, ['HospitalAdmin']);
$inventory = new ResourceController('data/inventory.json', true, ['InventoryManager', 'HospitalAdmin']);
$vendors = new ResourceController('data/vendors.json', true, ['InventoryManager', 'HospitalAdmin']);
$purchases = new ResourceController('data/purchases.json', true, ['InventoryManager', 'HospitalAdmin', 'Accountant']);
$medicines = new ResourceController('data/medicines.json', true, ['Pharmacist', 'HospitalAdmin']);
$prescriptions = new ResourceController('data/prescriptions.json', true, ['Doctor', 'HospitalAdmin']);
$labTests = new ResourceController('data/lab_tests.json', true, ['LabTechnician', 'Doctor', 'HospitalAdmin']);
$radiology = new ResourceController('data/radiology.json', true, ['RadiologyTechnician', 'Doctor', 'HospitalAdmin']);
$wards = new ResourceController('data/wards.json', true, ['HospitalAdmin']);
$beds = new ResourceController('data/beds.json', true, ['HospitalAdmin']);
$documents = new ResourceController('data/documents.json', true, ['HospitalAdmin']);
$notifications = new ResourceController('data/notifications.json', true, ['HospitalAdmin', 'SuperAdmin']);
$settings = new ResourceController('data/settings.json', false, ['HospitalAdmin', 'SuperAdmin']);
// POS controller
$pos = new PosController();
// Finance and administration additions
$accounts = new ResourceController('data/accounts.json', true, ['Accountant', 'HospitalAdmin', 'SuperAdmin']);
$incomes = new ResourceController('data/incomes.json', true, ['Accountant', 'HospitalAdmin', 'SuperAdmin']);
$expenditures = new ResourceController('data/expenditures.json', true, ['Accountant', 'HospitalAdmin', 'SuperAdmin']);
$salaries = new ResourceController('data/salaries.json', true, ['Accountant', 'HospitalAdmin', 'SuperAdmin']);
$departments = new ResourceController('data/departments.json', true, ['HospitalAdmin']);
$referrals = new ResourceController('data/referrals.json', true, ['Doctor', 'HospitalAdmin']);

// Hospitals
$router->add('GET', '/hospitals', fn($r) => $hospital->index($r));
$router->add('POST', '/hospitals', fn($r) => $hospital->store($r));
$router->add('GET', '/hospitals/{id}', fn($r, $id) => $hospital->show($r, $id));
$router->add('PUT', '/hospitals/{id}', fn($r, $id) => $hospital->update($r, $id));

// Patients (scoped by hospital)
$router->add('GET', '/hospitals/{hospitalId}/patients', fn($r, $hid) => $patient->index($r, $hid));
$router->add('POST', '/hospitals/{hospitalId}/patients', fn($r, $hid) => $patient->store($r, $hid));
$router->add('GET', '/hospitals/{hospitalId}/patients/{patientId}', fn($r, $hid, $pid) => $patient->show($r, $hid, $pid));
$router->add('PUT', '/hospitals/{hospitalId}/patients/{patientId}', fn($r, $hid, $pid) => $patient->update($r, $hid, $pid));

// Appointments
$router->add('GET', '/hospitals/{hospitalId}/appointments', fn($r, $hid) => $appointments->index($r, $hid));
$router->add('POST', '/hospitals/{hospitalId}/appointments', fn($r, $hid) => $appointments->store($r, $hid));
$router->add('GET', '/hospitals/{hospitalId}/appointments/{id}', fn($r, $hid, $id) => $appointments->show($r, $hid, $id));
$router->add('PUT', '/hospitals/{hospitalId}/appointments/{id}', fn($r, $hid, $id) => $appointments->update($r, $hid, $id));

// Billing: Invoices
$router->add('GET', '/hospitals/{hospitalId}/invoices', fn($r, $hid) => $invoices->index($r, $hid));
$router->add('POST', '/hospitals/{hospitalId}/invoices', fn($r, $hid) => $invoices->store($r, $hid));
$router->add('GET', '/hospitals/{hospitalId}/invoices/{id}', fn($r, $hid, $id) => $invoices->show($r, $hid, $id));
$router->add('PUT', '/hospitals/{hospitalId}/invoices/{id}', fn($r, $hid, $id) => $invoices->update($r, $hid, $id));

// Billing: Payments
$router->add('GET', '/hospitals/{hospitalId}/payments', fn($r, $hid) => $payments->index($r, $hid));
$router->add('POST', '/hospitals/{hospitalId}/payments', fn($r, $hid) => $payments->store($r, $hid));
$router->add('GET', '/hospitals/{hospitalId}/payments/{id}', fn($r, $hid, $id) => $payments->show($r, $hid, $id));
$router->add('PUT', '/hospitals/{hospitalId}/payments/{id}', fn($r, $hid, $id) => $payments->update($r, $hid, $id));

// Staff
$router->add('GET', '/hospitals/{hospitalId}/staff', fn($r, $hid) => $staff->index($r, $hid));
$router->add('POST', '/hospitals/{hospitalId}/staff', fn($r, $hid) => $staff->store($r, $hid));
$router->add('GET', '/hospitals/{hospitalId}/staff/{id}', fn($r, $hid, $id) => $staff->show($r, $hid, $id));
$router->add('PUT', '/hospitals/{hospitalId}/staff/{id}', fn($r, $hid, $id) => $staff->update($r, $hid, $id));

// Inventory
$router->add('GET', '/hospitals/{hospitalId}/inventory', fn($r, $hid) => $inventory->index($r, $hid));
$router->add('POST', '/hospitals/{hospitalId}/inventory', fn($r, $hid) => $inventory->store($r, $hid));
$router->add('GET', '/hospitals/{hospitalId}/inventory/{id}', fn($r, $hid, $id) => $inventory->show($r, $hid, $id));
$router->add('PUT', '/hospitals/{hospitalId}/inventory/{id}', fn($r, $hid, $id) => $inventory->update($r, $hid, $id));

// Vendors
$router->add('GET', '/hospitals/{hospitalId}/vendors', fn($r, $hid) => $vendors->index($r, $hid));
$router->add('POST', '/hospitals/{hospitalId}/vendors', fn($r, $hid) => $vendors->store($r, $hid));
$router->add('GET', '/hospitals/{hospitalId}/vendors/{id}', fn($r, $hid, $id) => $vendors->show($r, $hid, $id));
$router->add('PUT', '/hospitals/{hospitalId}/vendors/{id}', fn($r, $hid, $id) => $vendors->update($r, $hid, $id));

// Purchases
$router->add('GET', '/hospitals/{hospitalId}/purchases', fn($r, $hid) => $purchases->index($r, $hid));
$router->add('POST', '/hospitals/{hospitalId}/purchases', fn($r, $hid) => $purchases->store($r, $hid));
$router->add('GET', '/hospitals/{hospitalId}/purchases/{id}', fn($r, $hid, $id) => $purchases->show($r, $hid, $id));
$router->add('PUT', '/hospitals/{hospitalId}/purchases/{id}', fn($r, $hid, $id) => $purchases->update($r, $hid, $id));

// Medicines
$router->add('GET', '/hospitals/{hospitalId}/medicines', fn($r, $hid) => $medicines->index($r, $hid));
$router->add('POST', '/hospitals/{hospitalId}/medicines', fn($r, $hid) => $medicines->store($r, $hid));
$router->add('GET', '/hospitals/{hospitalId}/medicines/{id}', fn($r, $hid, $id) => $medicines->show($r, $hid, $id));
$router->add('PUT', '/hospitals/{hospitalId}/medicines/{id}', fn($r, $hid, $id) => $medicines->update($r, $hid, $id));

// Prescriptions
$router->add('GET', '/hospitals/{hospitalId}/prescriptions', fn($r, $hid) => $prescriptions->index($r, $hid));
$router->add('POST', '/hospitals/{hospitalId}/prescriptions', fn($r, $hid) => $prescriptions->store($r, $hid));
$router->add('GET', '/hospitals/{hospitalId}/prescriptions/{id}', fn($r, $hid, $id) => $prescriptions->show($r, $hid, $id));
$router->add('PUT', '/hospitals/{hospitalId}/prescriptions/{id}', fn($r, $hid, $id) => $prescriptions->update($r, $hid, $id));

// Lab Tests
$router->add('GET', '/hospitals/{hospitalId}/lab-tests', fn($r, $hid) => $labTests->index($r, $hid));
$router->add('POST', '/hospitals/{hospitalId}/lab-tests', fn($r, $hid) => $labTests->store($r, $hid));
$router->add('GET', '/hospitals/{hospitalId}/lab-tests/{id}', fn($r, $hid, $id) => $labTests->show($r, $hid, $id));
$router->add('PUT', '/hospitals/{hospitalId}/lab-tests/{id}', fn($r, $hid, $id) => $labTests->update($r, $hid, $id));

// Radiology
$router->add('GET', '/hospitals/{hospitalId}/radiology', fn($r, $hid) => $radiology->index($r, $hid));
$router->add('POST', '/hospitals/{hospitalId}/radiology', fn($r, $hid) => $radiology->store($r, $hid));
$router->add('GET', '/hospitals/{hospitalId}/radiology/{id}', fn($r, $hid, $id) => $radiology->show($r, $hid, $id));
$router->add('PUT', '/hospitals/{hospitalId}/radiology/{id}', fn($r, $hid, $id) => $radiology->update($r, $hid, $id));

// Wards
$router->add('GET', '/hospitals/{hospitalId}/wards', fn($r, $hid) => $wards->index($r, $hid));
$router->add('POST', '/hospitals/{hospitalId}/wards', fn($r, $hid) => $wards->store($r, $hid));
$router->add('GET', '/hospitals/{hospitalId}/wards/{id}', fn($r, $hid, $id) => $wards->show($r, $hid, $id));
$router->add('PUT', '/hospitals/{hospitalId}/wards/{id}', fn($r, $hid, $id) => $wards->update($r, $hid, $id));

// Beds
$router->add('GET', '/hospitals/{hospitalId}/beds', fn($r, $hid) => $beds->index($r, $hid));
$router->add('POST', '/hospitals/{hospitalId}/beds', fn($r, $hid) => $beds->store($r, $hid));
$router->add('GET', '/hospitals/{hospitalId}/beds/{id}', fn($r, $hid, $id) => $beds->show($r, $hid, $id));
$router->add('PUT', '/hospitals/{hospitalId}/beds/{id}', fn($r, $hid, $id) => $beds->update($r, $hid, $id));

// Documents
$router->add('GET', '/hospitals/{hospitalId}/documents', fn($r, $hid) => $documents->index($r, $hid));
$router->add('POST', '/hospitals/{hospitalId}/documents', fn($r, $hid) => $documents->store($r, $hid));
$router->add('GET', '/hospitals/{hospitalId}/documents/{id}', fn($r, $hid, $id) => $documents->show($r, $hid, $id));
$router->add('PUT', '/hospitals/{hospitalId}/documents/{id}', fn($r, $hid, $id) => $documents->update($r, $hid, $id));

// Notifications
$router->add('GET', '/hospitals/{hospitalId}/notifications', fn($r, $hid) => $notifications->index($r, $hid));
$router->add('POST', '/hospitals/{hospitalId}/notifications', fn($r, $hid) => $notifications->store($r, $hid));
$router->add('GET', '/hospitals/{hospitalId}/notifications/{id}', fn($r, $hid, $id) => $notifications->show($r, $hid, $id));
$router->add('PUT', '/hospitals/{hospitalId}/notifications/{id}', fn($r, $hid, $id) => $notifications->update($r, $hid, $id));

// Settings (global)
$router->add('GET', '/settings', fn($r) => $settings->index($r, null));
$router->add('POST', '/settings', fn($r) => $settings->store($r, null));
$router->add('GET', '/settings/{id}', fn($r, $id) => $settings->show($r, null, $id));
$router->add('PUT', '/settings/{id}', fn($r, $id) => $settings->update($r, null, $id));

// POS Sales
$router->add('GET', '/hospitals/{hospitalId}/pos-sales', fn($r, $hid) => $pos->index($r, $hid));
$router->add('POST', '/hospitals/{hospitalId}/pos-sales/checkout', fn($r, $hid) => $pos->checkout($r, $hid));

// Accounts
$router->add('GET', '/hospitals/{hospitalId}/accounts', fn($r, $hid) => $accounts->index($r, $hid));
$router->add('POST', '/hospitals/{hospitalId}/accounts', fn($r, $hid) => $accounts->store($r, $hid));
$router->add('GET', '/hospitals/{hospitalId}/accounts/{id}', fn($r, $hid, $id) => $accounts->show($r, $hid, $id));
$router->add('PUT', '/hospitals/{hospitalId}/accounts/{id}', fn($r, $hid, $id) => $accounts->update($r, $hid, $id));

// Incomes
$router->add('GET', '/hospitals/{hospitalId}/incomes', fn($r, $hid) => $incomes->index($r, $hid));
$router->add('POST', '/hospitals/{hospitalId}/incomes', fn($r, $hid) => $incomes->store($r, $hid));
$router->add('GET', '/hospitals/{hospitalId}/incomes/{id}', fn($r, $hid, $id) => $incomes->show($r, $hid, $id));
$router->add('PUT', '/hospitals/{hospitalId}/incomes/{id}', fn($r, $hid, $id) => $incomes->update($r, $hid, $id));

// Expenditures
$router->add('GET', '/hospitals/{hospitalId}/expenditures', fn($r, $hid) => $expenditures->index($r, $hid));
$router->add('POST', '/hospitals/{hospitalId}/expenditures', fn($r, $hid) => $expenditures->store($r, $hid));
$router->add('GET', '/hospitals/{hospitalId}/expenditures/{id}', fn($r, $hid, $id) => $expenditures->show($r, $hid, $id));
$router->add('PUT', '/hospitals/{hospitalId}/expenditures/{id}', fn($r, $hid, $id) => $expenditures->update($r, $hid, $id));

// Salaries
$router->add('GET', '/hospitals/{hospitalId}/salaries', fn($r, $hid) => $salaries->index($r, $hid));
$router->add('POST', '/hospitals/{hospitalId}/salaries', fn($r, $hid) => $salaries->store($r, $hid));
$router->add('GET', '/hospitals/{hospitalId}/salaries/{id}', fn($r, $hid, $id) => $salaries->show($r, $hid, $id));
$router->add('PUT', '/hospitals/{hospitalId}/salaries/{id}', fn($r, $hid, $id) => $salaries->update($r, $hid, $id));

// Departments
$router->add('GET', '/hospitals/{hospitalId}/departments', fn($r, $hid) => $departments->index($r, $hid));
$router->add('POST', '/hospitals/{hospitalId}/departments', fn($r, $hid) => $departments->store($r, $hid));
$router->add('GET', '/hospitals/{hospitalId}/departments/{id}', fn($r, $hid, $id) => $departments->show($r, $hid, $id));
$router->add('PUT', '/hospitals/{hospitalId}/departments/{id}', fn($r, $hid, $id) => $departments->update($r, $hid, $id));

// Referrals
$router->add('GET', '/hospitals/{hospitalId}/referrals', fn($r, $hid) => $referrals->index($r, $hid));
$router->add('POST', '/hospitals/{hospitalId}/referrals', fn($r, $hid) => $referrals->store($r, $hid));
$router->add('GET', '/hospitals/{hospitalId}/referrals/{id}', fn($r, $hid, $id) => $referrals->show($r, $hid, $id));
$router->add('PUT', '/hospitals/{hospitalId}/referrals/{id}', fn($r, $hid, $id) => $referrals->update($r, $hid, $id));

$router->dispatch($req);
