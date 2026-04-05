# API de Geocodificacao por CEP e Endereco

## Visao Geral
Esta API em PHP recebe um CEP e parametros opcionais de endereco para retornar coordenadas geograficas (latitude e longitude).

Ela foi desenhada para o cenario brasileiro e combina fontes de dados para melhorar a assertividade:

- **ViaCEP** para validacao e enriquecimento do endereco pelo CEP.
- **OpenStreetMap Nominatim** como geocoder principal.
- **ArcGIS World Geocoding** como fallback para melhorar casos em que o Nominatim nao encontra a rua com precisao.

## Objetivo Funcional
A API atende a dois cenarios:

1. **CEP de rua**
   - Identifica que o CEP possui logradouro.
   - Tenta obter geocode da rua.
2. **CEP geral (cidade)**
   - Quando o CEP nao aponta um logradouro especifico.
   - Usa os parametros opcionais (`rua`, `numero`, `cidade`, `estado`) para montar a busca.

## Endpoint
- Metodo: `GET`
- Arquivo: `index.php`

Exemplo base:

```txt
http://127.0.0.1:8000/index.php?cep=01001000
```

## Parametros

| Parametro | Obrigatorio | Descricao |
|---|---|---|
| `cep` | Sim | CEP com 8 digitos (com ou sem mascara). |
| `rua` | Nao | Nome da rua (mais util para CEP geral). |
| `numero` | Nao | Numero do endereco. Nao possui valor padrao. |
| `cidade` | Nao | Cidade do endereco (usada no CEP geral e em fallbacks). |
| `estado` | Nao | UF do endereco, ex: `SC`, `SP`. |

## Fluxo de Resolucao

### 1) Validacao de CEP
- Remove caracteres nao numericos.
- Exige 8 digitos.

### 2) Consulta no ViaCEP
- Se nao encontrar CEP, retorna erro `404`.
- Define tipo:
  - `cep_de_rua` quando ha logradouro.
  - `cep_geral` quando nao ha logradouro.

### 3) Geocodificacao
A API tenta, em ordem:

1. Nominatim estruturado (rua/bairro/cidade/estado/cep).
2. Nominatim por texto completo do endereco.
3. ArcGIS (fallback para rua).
4. Nominatim por cidade/estado (fallback de menor precisao).

## Campo de Precisao
No objeto `coordenadas`, o campo `precisao` indica o tipo do resultado:

- `rua` -> encontrado por rua no Nominatim.
- `endereco_completo` -> encontrado por texto de endereco.
- `rua_arcgis` -> encontrado por rua via ArcGIS.
- `cidade` -> fallback para nivel de cidade.

## Campo de Fonte
No objeto `fonte`:

- `endereco`: sempre `ViaCEP` (origem dos dados de CEP).
- `geocoding`: `OpenStreetMap Nominatim` ou `ArcGIS World Geocoding`, conforme o resultado final.

## Exemplos de Uso

### Exemplo 1: CEP de rua
```txt
GET /index.php?cep=01001000
```

### Exemplo 2: CEP de rua com numero
```txt
GET /index.php?cep=89296776&numero=1501
```

### Exemplo 3: CEP geral com endereco complementar
```txt
GET /index.php?cep=01000000&rua=Avenida Paulista&numero=1578&cidade=Sao Paulo&estado=SP
```

### Exemplo 4: CEP geral com cidade/estado
```txt
GET /index.php?cep=01000000&cidade=Sao Paulo&estado=SP
```

## Exemplo de Resposta (Sucesso)
```json
{
  "ok": true,
  "tipo_cep": "cep_de_rua",
  "consulta": {
    "cep": "89296-776",
    "logradouro": "Rua Afonso Koehler",
    "numero": "1501",
    "bairro": "Barro Preto",
    "cidade": "Rio Negrinho",
    "estado": "SC"
  },
  "coordenadas": {
    "latitude": -26.280871008654,
    "longitude": -49.528336035799,
    "display_name": "Rua Afonso Koehler 1501, Rio Negrinho, Santa Catarina, 89296-776",
    "precisao": "rua_arcgis"
  },
  "fonte": {
    "endereco": "ViaCEP",
    "geocoding": "ArcGIS World Geocoding"
  }
}
```

## Exemplo de Resposta (Erro de Validacao)
```json
{
  "ok": false,
  "mensagem": "CEP invalido. Informe 8 digitos."
}
```

## Executando Localmente (XAMPP)

### 1) Inicie o servidor embutido do PHP (opcional para teste rapido)
No PowerShell, dentro da pasta do projeto:

```powershell
C:\xampp\php\php.exe -S 127.0.0.1:8000 -t .
```

### 2) Chame o endpoint
Exemplo no PowerShell:

```powershell
Invoke-WebRequest -Uri "http://127.0.0.1:8000/index.php?cep=89296776&numero=1501" -UseBasicParsing | Select-Object -ExpandProperty Content
```

## Estrutura Basica do GitHub

Este repositorio agora inclui uma estrutura padrao para colaboracao:

- `.github/workflows/ci.yml` para validacao de sintaxe PHP em push e pull request.
- `.github/pull_request_template.md` para padronizar PRs.
- `.github/ISSUE_TEMPLATE/bug_report.md` para abertura de bugs.
- `.github/ISSUE_TEMPLATE/feature_request.md` para sugestoes de melhorias.
- `CONTRIBUTING.md` com guia de contribuicao.
- `.gitignore` com padroes basicos para projeto PHP.

## Exemplos em Varias Linguagens

Pasta `examples/` com chamadas de consumo da API:

- `curl.sh`
- `python_example.py`
- `javascript_example.mjs`
- `php_example.php`
- `csharp_example.cs`
- `java_example.java`
- `go_example.go`

Observacao:
- Todos os exemplos usam a URL local `http://127.0.0.1:8000/index.php`.
- Inicie o servidor PHP antes de executar os exemplos.

## Codigos HTTP
- `200` -> sucesso.
- `400` -> entrada invalida (ex: CEP mal formatado).
- `404` -> CEP inexistente ou sem coordenadas suficientes para o contexto.

## Observacoes Importantes
- Geocodificacao depende da cobertura e qualidade da base externa.
- Alguns enderecos podem retornar apenas `cidade` quando a rua nao estiver bem mapeada.
- Em certos casos, a grafia retornada pode variar entre provedores.

## Estrutura do Projeto

```txt
.
├── .github/
│   ├── ISSUE_TEMPLATE/
│   │   ├── bug_report.md
│   │   └── feature_request.md
│   ├── workflows/
│   │   └── ci.yml
│   └── pull_request_template.md
├── examples/
│   ├── curl.sh
│   ├── python_example.py
│   ├── javascript_example.mjs
│   ├── php_example.php
│   ├── csharp_example.cs
│   ├── java_example.java
│   └── go_example.go
├── .gitignore
├── CONTRIBUTING.md
├── index.php
└── README.md
```

## Melhorias Futuras Sugeridas
- Adicionar cache para reduzir chamadas externas e latencia.
- Incluir logs de diagnostico por tentativa de provedor.
- Configurar timeout/retry por provedor de forma parametrizavel.
- Expor um campo `tentativas` no JSON para auditoria do fluxo.
