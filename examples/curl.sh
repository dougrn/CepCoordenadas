#!/usr/bin/env bash

# CEP de rua (com numero)
curl "http://127.0.0.1:8000/index.php?cep=89296776&numero=1501"

# CEP de rua (sem numero)
curl "http://127.0.0.1:8000/index.php?cep=01001000"

# CEP geral com complementos
curl "http://127.0.0.1:8000/index.php?cep=01000000&rua=Avenida%20Paulista&numero=1578&cidade=Sao%20Paulo&estado=SP"
