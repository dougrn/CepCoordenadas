import requests

base_url = "http://127.0.0.1:8000/index.php"
params = {
    "cep": "89296776",
    "numero": "1501",
}

response = requests.get(base_url, params=params, timeout=15)
response.raise_for_status()

print(response.json())
