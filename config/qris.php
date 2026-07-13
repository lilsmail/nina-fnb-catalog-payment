<?php
function qris_parse_tlv($payload) {
    $payload = preg_replace('/\s+/', '', trim($payload));
    $items = [];
    $i = 0;
    $lenPayload = strlen($payload);

    while ($i + 4 <= $lenPayload) {
        $id = substr($payload, $i, 2);
        $lengthRaw = substr($payload, $i + 2, 2);
        if (!ctype_digit($id) || !ctype_digit($lengthRaw)) {
            break;
        }
        $length = intval($lengthRaw);
        $value = substr($payload, $i + 4, $length);
        if (strlen($value) < $length) {
            break;
        }
        if ($id === '63') {
            break;
        }
        $items[] = ['id' => $id, 'value' => $value];
        $i += 4 + $length;
    }

    return $items;
}

function qris_format_tlv($id, $value) {
    return $id . str_pad(strlen($value), 2, '0', STR_PAD_LEFT) . $value;
}

function qris_crc16($data) {
    $crc = 0xFFFF;
    $length = strlen($data);

    for ($i = 0; $i < $length; $i++) {
        $crc ^= ord($data[$i]) << 8;
        for ($bit = 0; $bit < 8; $bit++) {
            if (($crc & 0x8000) !== 0) {
                $crc = (($crc << 1) ^ 0x1021) & 0xFFFF;
            } else {
                $crc = ($crc << 1) & 0xFFFF;
            }
        }
    }

    return strtoupper(str_pad(dechex($crc), 4, '0', STR_PAD_LEFT));
}

function qris_build_dynamic_payload($staticPayload, $amount, $orderCode = '') {
    $amount = max(0, intval($amount));
    $staticPayload = preg_replace('/\s+/', '', trim((string) $staticPayload));

    // Fallback simulasi agar halaman tetap bisa dicoba walaupun payload QRIS asli belum diisi.
    if ($staticPayload === '') {
        return 'NINA-FNB-CATERING|ORDER:' . $orderCode . '|AMOUNT:' . $amount;
    }

    $items = qris_parse_tlv($staticPayload);
    $result = [];
    $hasPointOfInitiation = false;
    $amountInserted = false;

    foreach ($items as $item) {
        if ($item['id'] === '54' || $item['id'] === '63') {
            continue;
        }

        if ($item['id'] === '01') {
            // 12 = dynamic QR, agar QRIS membawa nominal transaksi.
            $item['value'] = '12';
            $hasPointOfInitiation = true;
        }

        if ($item['id'] === '58' && !$amountInserted) {
            $result[] = ['id' => '54', 'value' => (string) $amount];
            $amountInserted = true;
        }

        $result[] = $item;
    }

    if (!$hasPointOfInitiation) {
        array_splice($result, 1, 0, [['id' => '01', 'value' => '12']]);
    }

    if (!$amountInserted) {
        $result[] = ['id' => '54', 'value' => (string) $amount];
    }

    $payload = '';
    foreach ($result as $item) {
        $payload .= qris_format_tlv($item['id'], $item['value']);
    }

    $payloadForCrc = $payload . '6304';
    return $payloadForCrc . qris_crc16($payloadForCrc);
}
?>
