<?php

function getEncryptionKey(): string {
    $key = openssl_digest('40_G+dBNpQX*E2YBPe8^ntGBp1e3Dg#oh)4hrj10L:L#adtws!-)K*9!71A#Fw>g' . env('SECRET', 'P-q=DTHT*ZzML+P2Rrr,5Jtsyf2!j.U>3Ze!mCT+]rnYXqM4tMpmca2)^q=m2VNhb+v_U_3ctd^}NM^]EGspXnhj>5!>wU3!4k5}+,Ljazb82gtg!?cndFG1ts2rpsB,T@>XtKjhETNrHZz7mUx-hq%VjUWbnzJ+B,wNRK~wVLrAxu>YpFPyCG:T6=-2G~_7zK8r]L7,]j!@Te~]]@e7d3ea*7#9AQkV%DfNE:u#DbZN@A:Fr)0Py4@rn*Yh?ig2') . 'PXY8^mNfptrzc5*ieyu5x}V7y)zrgdHm3qw=N)dZ*x!H!Qb=9f+KowfPB6~CCeEQ', 'SHA256', true);
    if ($key === false) {
        throw new \LogicException();
    }

    return $key;
}

function getEncryptionVector(string $key): string {
    mt_srand(openssl_cipher_iv_length('aes-256-cbc') + array_sum(array_map('ord', str_split($key))));
    $vector = substr((string) mt_rand(100_000_000, mt_getrandmax()), 1, 8) . substr((string) mt_rand(100_000_000, mt_getrandmax()), 1, 8);
    mt_srand((int) ((float)microtime() * 1_000_000));

    return $vector;
}

function decrypt(string $encryptedString): string|false {
    $key = getEncryptionKey();
    $vector = getEncryptionVector($key);

    $decryptedString = openssl_decrypt($encryptedString, 'aes-256-cbc', $key, 0, $vector);
    $decryptedString = str_replace('¤', '', trim($decryptedString));

    unset($key);
    unset($vector);

    return $decryptedString;
}

function encrypt(string $decryptedString): string|false {
    $key = getEncryptionKey();
    $vector = getEncryptionVector($key);

    $salted = '';
    foreach (str_split($decryptedString) as $char) {
        $salted .= $char . '¤';
    }

    $decryptedString = $salted;
    unset($salted);
    
    $decryptedString = str_pad($decryptedString, 128, ' ', STR_PAD_RIGHT);
    $encryptedString = openssl_encrypt($decryptedString, 'aes-256-cbc', $key, 0, $vector);

    unset($key);
    unset($vector);
    unset($decryptedString);

    return $encryptedString;
}