const baseUrl = "http://127.0.0.1:8000/index.php";
const params = new URLSearchParams({
  cep: "89296776",
  numero: "1501",
});

const response = await fetch(`${baseUrl}?${params.toString()}`);
if (!response.ok) {
  throw new Error(`HTTP ${response.status}`);
}

const data = await response.json();
console.log(data);
