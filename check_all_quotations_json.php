<?php
// check_all_quotations_json.php
require_once __DIR__ . '/src/Database.php';
require_once __DIR__ . '/src/QuotationModel.php';

// Mock request
$_GET['id'] = 0;

function check_id($id)
{
    $_GET['id'] = $id;
    ob_start();
    // We include the API file. It should output JSON and exit.
    // Since it exits, we can't loop easily with 'include'.
    // Actually, we can't 'include' multiple times because of 'require_once' and 'exit'.
    // So we'll have to use the model directly to simulate.

    // Actually, let's just inspect the data via json_encode directly using the same logic.
    $model = new QuotationModel();
    $q = $model->getQuotationById($id);
    if ($q) {
        $json = json_encode($q);
        if ($json === false) {
            return "JSON Encode Error for ID $id: " . json_last_error_msg();
        }
        return "OK";
    }
    return "Not Found";
}

$model = new QuotationModel();
$quotes = $model->getAllQuotations();

echo "Checking " . count($quotes) . " quotations...\n";

foreach ($quotes as $q) {
    $res = check_id($q['id']);
    if ($res !== "OK") {
        echo "FAIL: " . $res . "\n";
    }
}
echo "Done.\n";
