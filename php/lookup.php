<?php
// Look up one BIN with BinAPI24 through RapidAPI. PHP 8.1 or later, with the curl extension.
// Send only the BIN, the first 6 to 8 digits of the card number: never the whole number.
//
//   RAPIDAPI_KEY=your-key php lookup.php 52294896

const HOST = 'binapi241.p.rapidapi.com';

function lookUpBin(string $bin, string $key): array
{
    // The key is not set, or still the placeholder: the gateway would answer 403 as if you had no subscription.
    if (str_starts_with($key, 'YOUR_')) {
        throw new InvalidArgumentException('Set RAPIDAPI_KEY to your RapidAPI key');
    }
    // \z, not $: $ would also let a BIN with a line break after it through.
    if (!preg_match('/^[0-9]{6,8}\z/', $bin)) {
        throw new InvalidArgumentException('Pass the first 6 to 8 digits of the card only');
    }
    $curl = curl_init('https://' . HOST . '/bin-lookup/' . $bin);
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_HTTPHEADER => ['X-RapidAPI-Key: ' . $key, 'X-RapidAPI-Host: ' . HOST],
    ]);
    $body = curl_exec($curl);
    if ($body === false) {
        throw new RuntimeException('BIN lookup failed: ' . curl_error($curl));
    }
    $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    // 401: no key was sent. 403: check your key and your subscription. 429: your plan's limit is reached.
    if ($status !== 200) {
        throw new RuntimeException("BIN lookup answered $status: $body");
    }
    return json_decode($body, true, 512, JSON_THROW_ON_ERROR);
}

$card = lookUpBin($argv[1] ?? '52294896', getenv('RAPIDAPI_KEY') ?: 'YOUR_RAPIDAPI_KEY');
echo $card['is_valid']
    ? "{$card['card_brand']} {$card['card_type']}, {$card['bank']}, {$card['country']}"
    : 'BIN not recognised';
echo PHP_EOL, json_encode($card, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), PHP_EOL;
