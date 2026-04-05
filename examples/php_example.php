<?php

declare(strict_types=1);

$url = 'http://127.0.0.1:8000/index.php?cep=89296776&numero=1501';

$json = file_get_contents($url);
if ($json === false) {
    throw new RuntimeException('Falha ao chamar API');
}

$data = json_decode($json, true);
print_r($data);
