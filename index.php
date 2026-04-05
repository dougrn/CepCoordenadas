<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

$cepInput = $_GET['cep'] ?? '';
$ruaInput = trim((string) ($_GET['rua'] ?? ''));
$cidadeInput = trim((string) ($_GET['cidade'] ?? ''));
$estadoInput = strtoupper(trim((string) ($_GET['estado'] ?? '')));
$numeroInput = trim((string) ($_GET['numero'] ?? ''));
$numeroFinal = $numeroInput;
$numeroResposta = $numeroFinal !== '' ? $numeroFinal : null;

$cep = preg_replace('/\D/', '', (string) $cepInput);

if ($cep === '' || strlen($cep) !== 8) {
    respond(400, [
        'ok' => false,
        'mensagem' => 'CEP inválido. Informe 8 dígitos.',
    ]);
}

$viaCep = buscarViaCep($cep);

if ($viaCep === null || isset($viaCep['erro'])) {
    respond(404, [
        'ok' => false,
        'mensagem' => 'CEP não encontrado na base do ViaCEP.',
    ]);
}

$logradouroViaCep = trim((string) ($viaCep['logradouro'] ?? ''));
$bairroViaCep = trim((string) ($viaCep['bairro'] ?? ''));
$cidadeViaCep = trim((string) ($viaCep['localidade'] ?? ''));
$estadoViaCep = strtoupper(trim((string) ($viaCep['uf'] ?? '')));
$tipoCep = $logradouroViaCep !== '' ? 'cep_de_rua' : 'cep_geral';

if ($tipoCep === 'cep_de_rua') {
    $logradouroComNumero = montarRuaComNumero($logradouroViaCep, $numeroFinal);

    $consultaPrincipal = [
        'street' => $logradouroComNumero,
        'suburb' => $bairroViaCep,
        'city' => $cidadeViaCep,
        'state' => $estadoViaCep,
        'postalcode' => formatarCep($cep),
        'country' => 'Brazil',
    ];

    $consultaEnderecoCompleto = montarQueryEndereco([
        $logradouroComNumero,
        $bairroViaCep,
        $cidadeViaCep,
        $estadoViaCep,
        formatarCep($cep),
        'Brazil',
    ]);

    $consultaCidade = [
        'street' => $logradouroComNumero,
        'suburb' => $bairroViaCep,
        'city' => $cidadeViaCep,
        'state' => $estadoViaCep,
        'country' => 'Brazil',
    ];

    $coords = buscarCoordenadasComFallback(
        $consultaPrincipal,
        $consultaEnderecoCompleto,
        $consultaCidade,
        $consultaCidade
    );

    if ($coords === null) {
        respond(404, [
            'ok' => false,
            'mensagem' => 'Não foi possível obter coordenadas para o CEP de rua.',
            'tipo_cep' => $tipoCep,
            'consulta' => [
                'cep' => formatarCep($cep),
                'logradouro' => $logradouroViaCep,
                'numero' => $numeroResposta,
                'bairro' => $bairroViaCep,
                'cidade' => $cidadeViaCep,
                'estado' => $estadoViaCep,
            ],
        ]);
    }

    respond(200, [
        'ok' => true,
        'tipo_cep' => $tipoCep,
        'consulta' => [
            'cep' => formatarCep($cep),
            'logradouro' => $logradouroViaCep,
            'numero' => $numeroResposta,
            'bairro' => $bairroViaCep,
            'cidade' => $cidadeViaCep,
            'estado' => $estadoViaCep,
        ],
        'coordenadas' => $coords,
        'fonte' => [
            'endereco' => 'ViaCEP',
            'geocoding' => fonteGeocodingPorPrecisao((string) ($coords['precisao'] ?? '')),
        ],
    ]);
}

$ruaFinal = $ruaInput;
$ruaComNumeroFinal = montarRuaComNumero($ruaFinal, $numeroFinal);
$cidadeFinal = $cidadeInput !== '' ? $cidadeInput : $cidadeViaCep;
$estadoFinal = $estadoInput !== '' ? $estadoInput : $estadoViaCep;

$queryPartes = [];
if ($ruaComNumeroFinal !== '') {
    $queryPartes[] = $ruaComNumeroFinal;
}
if ($cidadeFinal !== '') {
    $queryPartes[] = $cidadeFinal;
}
if ($estadoFinal !== '') {
    $queryPartes[] = $estadoFinal;
}
$queryPartes[] = 'Brazil';

$query = montarQueryEndereco($queryPartes);

if ($query === 'Brazil') {
    respond(400, [
        'ok' => false,
        'mensagem' => 'Para CEP geral, informe ao menos cidade ou estado para melhorar a busca.',
        'tipo_cep' => $tipoCep,
        'cep' => formatarCep($cep),
    ]);
}

$consultaPrincipal = [
    'street' => $ruaComNumeroFinal,
    'city' => $cidadeFinal,
    'state' => $estadoFinal,
    'postalcode' => formatarCep($cep),
    'country' => 'Brazil',
];

$consultaCidade = [
    'city' => $cidadeFinal,
    'state' => $estadoFinal,
    'country' => 'Brazil',
];

$coords = buscarCoordenadasComFallback($consultaPrincipal, $query, $consultaCidade, $consultaPrincipal);

if ($coords === null) {
    respond(404, [
        'ok' => false,
        'mensagem' => 'Não foi possível obter coordenadas para o CEP geral com os parâmetros informados.',
        'tipo_cep' => $tipoCep,
        'consulta' => [
            'cep' => formatarCep($cep),
            'rua' => $ruaFinal,
            'numero' => $numeroResposta,
            'cidade' => $cidadeFinal,
            'estado' => $estadoFinal,
        ],
    ]);
}

respond(200, [
    'ok' => true,
    'tipo_cep' => $tipoCep,
    'consulta' => [
        'cep' => formatarCep($cep),
        'rua' => $ruaFinal,
        'numero' => $numeroResposta,
        'cidade' => $cidadeFinal,
        'estado' => $estadoFinal,
    ],
    'coordenadas' => $coords,
    'fonte' => [
        'endereco' => 'ViaCEP',
        'geocoding' => fonteGeocodingPorPrecisao((string) ($coords['precisao'] ?? '')),
    ],
]);

function buscarViaCep(string $cep): ?array
{
    $url = 'https://viacep.com.br/ws/' . $cep . '/json/';
    $json = requisicaoJson($url);

    return is_array($json) ? $json : null;
}

function buscarCoordenadasComFallback(array $consultaPrincipal, string $consultaLivre, array $consultaFallback, array $consultaRuaLimpa): ?array
{
    $street = (string) ($consultaPrincipal['street'] ?? '');
    $city = (string) ($consultaFallback['city'] ?? $consultaPrincipal['city'] ?? '');
    $state = (string) ($consultaFallback['state'] ?? $consultaPrincipal['state'] ?? '');

    $principal = buscarCoordenadasUmaConsulta($consultaPrincipal);
    if ($principal !== null && ($principal['precisao'] ?? '') !== 'cidade') {
        return $principal;
    }

    if ($principal !== null && ($principal['precisao'] ?? '') === 'cidade') {
        $ajustada = buscarCoordenadasUmaConsulta($consultaRuaLimpa);
        if ($ajustada !== null && ($ajustada['precisao'] ?? '') !== 'cidade') {
            $ajustada['precisao'] = 'rua_ajustada';
            return $ajustada;
        }

        $texto = buscarCoordenadasPorTexto($consultaLivre);
        if ($texto !== null) {
            $texto['precisao'] = 'endereco_completo';
            return $texto;
        }

        $arcgis = buscarCoordenadasArcGis($street, $city, $state);
        if ($arcgis !== null) {
            $arcgis['precisao'] = 'rua_arcgis';
            return $arcgis;
        }

        $cidadeTexto = buscarCoordenadasPorTexto(montarQueryEndereco([
            $consultaFallback['city'] ?? '',
            $consultaFallback['state'] ?? '',
            'Brazil',
        ]));

        if ($cidadeTexto !== null) {
            $cidadeTexto['precisao'] = 'cidade';
            return $cidadeTexto;
        }
    }

    $texto = buscarCoordenadasPorTexto($consultaLivre);
    if ($texto !== null) {
        $texto['precisao'] = 'endereco_completo';
        return $texto;
    }

    $arcgis = buscarCoordenadasArcGis($street, $city, $state);
    if ($arcgis !== null) {
        $arcgis['precisao'] = 'rua_arcgis';
        return $arcgis;
    }

    $cidade = buscarCoordenadasUmaConsulta($consultaFallback);
    if ($cidade !== null) {
        $cidade['precisao'] = 'cidade';
        if (($cidade['precisao'] ?? '') === 'cidade') {
            $ajustada = buscarCoordenadasUmaConsulta($consultaRuaLimpa);
            if ($ajustada !== null && ($ajustada['precisao'] ?? '') !== 'cidade') {
                $ajustada['precisao'] = 'rua_ajustada';
                return $ajustada;
            }
        }
        return $cidade;
    }

    $cidadeTexto = buscarCoordenadasPorTexto(montarQueryEndereco([
        $consultaFallback['city'] ?? '',
        $consultaFallback['state'] ?? '',
        'Brazil',
    ]));

    if ($cidadeTexto !== null) {
        $cidadeTexto['precisao'] = 'cidade';
        return $cidadeTexto;
    }

    return null;
}

function buscarCoordenadasPorTexto(string $consulta): ?array
{
    $consulta = trim($consulta);
    if ($consulta === '') {
        return null;
    }

    $url = 'https://nominatim.openstreetmap.org/search?' . http_build_query([
        'q' => $consulta,
        'format' => 'jsonv2',
        'limit' => 10,
        'countrycodes' => 'br',
        'addressdetails' => 1,
    ]);

    return buscarMelhorCoordenadaPorUrl($url, null);
}

function buscarCoordenadasArcGis(string $street, string $city, string $state): ?array
{
    $street = trim($street);
    $city = trim($city);
    $state = trim($state);

    if ($street === '' || $city === '') {
        return null;
    }

    $url = 'https://geocode.arcgis.com/arcgis/rest/services/World/GeocodeServer/findAddressCandidates?' . http_build_query([
        'address' => $street,
        'city' => $city,
        'region' => $state,
        'countryCode' => 'BRA',
        'maxLocations' => 1,
        'f' => 'pjson',
    ]);

    $json = requisicaoJson($url);

    if (!is_array($json) || !isset($json['candidates'][0]['location'])) {
        return null;
    }

    $candidate = $json['candidates'][0];
    $location = $candidate['location'];

    if (!isset($location['y'], $location['x'])) {
        return null;
    }

    return [
        'latitude' => (float) $location['y'],
        'longitude' => (float) $location['x'],
        'display_name' => $candidate['address'] ?? null,
    ];
}

function buscarCoordenadasUmaConsulta(array $consulta): ?array
{
    $estruturada = array_filter([
        'street' => $consulta['street'] ?? null,
        'suburb' => $consulta['suburb'] ?? null,
        'city' => $consulta['city'] ?? null,
        'state' => $consulta['state'] ?? null,
        'postalcode' => $consulta['postalcode'] ?? null,
        'country' => $consulta['country'] ?? 'Brazil',
    ], static function ($valor): bool {
        return trim((string) $valor) !== '';
    });

    $url = 'https://nominatim.openstreetmap.org/search?' . http_build_query($estruturada + [
        'format' => 'jsonv2',
        'limit' => 10,
        'countrycodes' => 'br',
        'addressdetails' => 1,
    ]);

    return buscarMelhorCoordenadaPorUrl($url, $consulta['street'] ?? null);
}

function buscarMelhorCoordenadaPorUrl(string $url, ?string $ruaDesejada): ?array
{
    $json = requisicaoJson($url);

    if (!is_array($json) || !isset($json[0])) {
        return null;
    }

    if ($ruaDesejada !== null && trim($ruaDesejada) !== '') {
        foreach ($json as $item) {
            if (resultadoCombinaComRua($item, $ruaDesejada)) {
                $coordenada = extrairCoordenada($item);
                if ($coordenada !== null) {
                    $coordenada['precisao'] = 'rua';
                    return $coordenada;
                }
            }
        }
    }

    foreach ($json as $item) {
        $coordenada = extrairCoordenada($item);
        if ($coordenada !== null) {
            $coordenada['precisao'] = $ruaDesejada !== null ? 'cidade' : 'endereco';
            return $coordenada;
        }
    }

    return null;
}

function extrairCoordenada(array $item): ?array
{
    $lat = isset($item['lat']) ? (float) $item['lat'] : null;
    $lon = isset($item['lon']) ? (float) $item['lon'] : null;

    if ($lat === null || $lon === null) {
        return null;
    }

    return [
        'latitude' => $lat,
        'longitude' => $lon,
        'display_name' => $item['display_name'] ?? null,
    ];
}

function resultadoCombinaComRua(array $item, string $ruaDesejada): bool
{
    $alvo = normalizarTexto($ruaDesejada);
    if ($alvo === '') {
        return false;
    }

    $displayName = normalizarTexto((string) ($item['display_name'] ?? ''));
    if ($displayName !== '' && mb_strpos($displayName, $alvo) !== false) {
        return true;
    }

    $address = $item['address'] ?? [];
    if (is_array($address)) {
        foreach (['road', 'pedestrian', 'footway', 'street'] as $campo) {
            $valor = normalizarTexto((string) ($address[$campo] ?? ''));
            if ($valor !== '' && mb_strpos($valor, $alvo) !== false) {
                return true;
            }
        }
    }

    return false;
}

function normalizarTexto(string $texto): string
{
    $texto = trim(mb_strtolower($texto));

    if ($texto === '') {
        return '';
    }

    $convertido = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $texto);

    return strtolower((string) ($convertido !== false ? $convertido : $texto));
}

function requisicaoJson(string $url): ?array
{
    $context = stream_context_create([
        'http' => [
            'method' => 'GET',
            'timeout' => 10,
            'header' => [
                'Accept: application/json',
                'User-Agent: CasaLimpaCepAPI/1.0 (contato@casalimpa.local)',
            ],
        ],
    ]);

    $conteudo = @file_get_contents($url, false, $context);

    if ($conteudo === false) {
        return null;
    }

    $dados = json_decode($conteudo, true);

    return is_array($dados) ? $dados : null;
}

function montarQueryEndereco(array $partes): string
{
    $filtradas = [];
    foreach ($partes as $parte) {
        $valor = trim((string) $parte);
        if ($valor !== '') {
            $filtradas[] = $valor;
        }
    }

    return implode(', ', $filtradas);
}

function formatarCep(string $cep): string
{
    return substr($cep, 0, 5) . '-' . substr($cep, 5);
}

function montarRuaComNumero(string $rua, string $numero): string
{
    $rua = trim($rua);
    $numero = trim($numero);

    if ($rua === '') {
        return '';
    }

    if ($numero === '') {
        return $rua;
    }

    return $rua . ', ' . $numero;
}

function fonteGeocodingPorPrecisao(string $precisao): string
{
    if ($precisao === 'rua_arcgis') {
        return 'ArcGIS World Geocoding';
    }

    return 'OpenStreetMap Nominatim';
}

function respond(int $statusCode, array $payload): void
{
    http_response_code($statusCode);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    exit;
}
