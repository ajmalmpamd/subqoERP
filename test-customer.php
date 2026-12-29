<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';

$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "\n========== CUSTOMER TEST ==========\n";

echo "\nCustomer count: ";
echo \App\Models\Customer::count();

$c = \App\Models\Customer::with('creator')
    ->where('customer_code', 'CUST-0001')
    ->first();

if ($c) {
    echo "\nCustomer name: " . $c->name;

    echo "\nCreator name: " . ($c->creator ? $c->creator->name : 'No creator');

    echo "\nCreator role: " . ($c->creator ? $c->creator->role->value : 'N/A');

    echo "\nCreator role label: " . ($c->creator ? $c->creator->role->label() : 'N/A');

    echo "\nActive status: " . $c->is_active;
} else {
    echo "\nCustomer CUST-0001 not found";
}

$results = \App\Models\Customer::active()
    ->search('Sharma')
    ->pluck('customer_code')
    ->join(', ');

echo "\n\nSearch Sharma: " . $results;

echo "\n\n========== TEST COMPLETED ==========\n";