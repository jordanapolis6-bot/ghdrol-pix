<?php

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

header('Content-Type: application/json');

$publicKey = "dsrp_cc8e50c50e7d0968b6023720bffb4f76";
$privateKey = "dsrp_46a1a115a627ed19b6fa8b80ff4772c2bdef6d46dbb8b29ca567f9d34dc5a3d6";

$input = json_decode(file_get_contents("php://input"), true);

$nome = trim($input['nome'] ?? '');
$email = trim($input['email'] ?? '');

$valor = floatval($input['valor'] ?? 79.90);

$payload = [

    "offerId" => 22041,

    "amount" => $valor,

    "paymentMethod" => "PIX",

    "customer" => [
        "name" => $nome,
        "email" => $email
    ]

];

$curl = curl_init();

curl_setopt_array($curl, [

    CURLOPT_URL => "https://api.disruptybr.app/api/sales",

    CURLOPT_RETURNTRANSFER => true,

    CURLOPT_POST => true,

    CURLOPT_POSTFIELDS => json_encode($payload),

    CURLOPT_HTTPHEADER => [

        "X-Api-Public-Key: " . $publicKey,
        "X-Api-Private-Key: " . $privateKey,
        "Content-Type: application/json"

    ],

    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_SSL_VERIFYHOST => false,

    CURLOPT_TIMEOUT => 60

]);

$response = curl_exec($curl);

$error = curl_error($curl);

$httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);

curl_close($curl);

if ($error) {

    echo json_encode([
        "success" => false,
        "error" => $error
    ]);

    exit;
}

$result = json_decode($response, true);

if ($httpCode === 200 || $httpCode === 201) {

    $pixCode =
        $result['payment']['pix']['key'] ?? '';

    echo json_encode([

        "success" => true,

        "pixCode" => $pixCode,

        "pixQrCode" =>
            "https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=" .
            urlencode($pixCode)

    ]);

} else {

    echo json_encode([

        "success" => false,

        "http_code" => $httpCode,

        "response" => $result,

        "raw" => $response

    ]);

}
