
<?php

// Secret Key
define("SECRET_KEY", "Admin#1234");

// Algoritma Stream XOR
function streamXOR($data, $key)
{
    $result = "";

    for ($i = 0; $i < strlen($data); $i++) {

        $result .= $data[$i] ^ $key[$i % strlen($key)];

    }

    return $result;
}

// Enkripsi
function encrypt($data)
{
    return base64_encode(streamXOR($data, SECRET_KEY));
}

// Dekripsi
function decrypt($data)
{
    return streamXOR(base64_decode($data), SECRET_KEY);
}
