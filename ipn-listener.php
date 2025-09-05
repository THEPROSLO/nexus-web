<?php
// Read POST data from PayPal
$raw_post_data = file_get_contents('php://input');
$raw_post_array = explode('&', $raw_post_data);
$myPost = [];
foreach ($raw_post_array as $keyval) {
    $keyval = explode('=', $keyval);
    if (count($keyval) == 2) {
        $myPost[$keyval[0]] = urldecode($keyval[1]);
    }
}

// Build verification string
$req = 'cmd=_notify-validate';
foreach ($myPost as $key => $value) {
    $value = urlencode($value);
    $req .= "&$key=$value";
}

// Verify with PayPal
$ch = curl_init('https://ipnpb.paypal.com/cgi-bin/webscr'); // Use https://ipnpb.sandbox.paypal.com/cgi-bin/webscr for testing
curl_setopt($ch, CURLOPT_HTTP_VERSION, CURL_HTTP_VERSION_1_1);
curl_setopt($ch, CURLOPT_POST, 1);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
curl_setopt($ch, CURLOPT_POSTFIELDS, $req);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 1);
curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
curl_setopt($ch, CURLOPT_FORBID_REUSE, 1);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Connection: Close']);
$res = curl_exec($ch);
curl_close($ch);

// Process if verified
if (strcmp($res, 'VERIFIED') == 0 && $_POST['payment_status'] === 'Completed') {
    $coach_name = $_POST['item_name']; // e.g., "Coaching with CapGun"
    $amount = $_POST['mc_gross']; // Total paid
    $hours = $_POST['quantity']; // Hours booked
    $payer_email = $_POST['payer_email'];
    $payer_name = $_POST['custom'];
    $txn_id = $_POST['txn_id']; // Unique transaction ID

    // Log to file (or update database)
    $log = "Payment verified: $coach_name, $hours hours, $$amount, Payer: $payer_name ($payer_email), Txn ID: $txn_id\n";
    file_put_contents('payments.log', $log, FILE_APPEND);

    // Send confirmation email (optional)
    $to = 'nxscoaching@gmail.com';
    $subject = 'New Coaching Reservation';
    $message = "New reservation for $coach_name\nHours: $hours\nAmount: $$amount\nPayer: $payer_name ($payer_email)\nTransaction ID: $txn_id";
    mail($to, $subject, $message);
} else {
    // Log invalid attempts
    file_put_contents('payments.log', 'Invalid payment attempt: ' . print_r($_POST, true) . "\n", FILE_APPEND);
}
?>