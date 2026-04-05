# Contributing

Thanks for contributing to CepCoordenadas.

## Development Setup

1. Install XAMPP or PHP 8+.
2. Run local server:

```powershell
C:\xampp\php\php.exe -S 127.0.0.1:8000 -t .
```

3. Test endpoint:

```powershell
Invoke-WebRequest -Uri "http://127.0.0.1:8000/index.php?cep=01001000" -UseBasicParsing | Select-Object -ExpandProperty Content
```

## Pull Request Checklist

- Keep changes focused.
- Update README when behavior changes.
- Validate PHP syntax:

```powershell
C:\xampp\php\php.exe -l .\index.php
```

- Include examples when adding new parameters.

## Commit Style

Use clear commit messages, for example:

- feat: add optional numero parameter
- fix: improve geocoding fallback
- docs: update API examples
