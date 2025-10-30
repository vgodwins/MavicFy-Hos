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

$req = new Request();
$router = new Router();

$hospital = new HospitalController();
$patient = new PatientController();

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

$router->dispatch($req);

