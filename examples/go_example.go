package main

import (
    "fmt"
    "io"
    "net/http"
)

func main() {
    url := "http://127.0.0.1:8000/index.php?cep=89296776&numero=1501"

    resp, err := http.Get(url)
    if err != nil {
        panic(err)
    }
    defer resp.Body.Close()

    body, err := io.ReadAll(resp.Body)
    if err != nil {
        panic(err)
    }

    fmt.Println(string(body))
}
