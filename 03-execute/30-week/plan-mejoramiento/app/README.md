# app — Frontend de Archive (React + Vite)

Pantallas de operación para el administrador y los archivistas. Consume el contrato de
[`../docs/api-contract.md`](../docs/api-contract.md).

| Ruta | Pantalla | Historia | Rol |
|---|---|---|---|
| (sin sesión) | Inicio de sesión | HU-01 | Todos |
| `/expedientes` | Catálogo, búsqueda, edición, baja y carátula | HU-03, HU-04 | Consulta todos; cambios solo admin |
| `/funcionarios` | Registrar y buscar | HU-05 | Admin y archivista |
| `/prestar` | Registrar un préstamo | HU-06 | Admin y archivista |
| `/prestamos` | Listar, ver estado y devolver | HU-07, HU-08 | Admin y archivista |
| `/vencidos` | Vencidos por días de retraso | HU-09 | Admin y archivista |
| `/reporte` | Más solicitados | HU-10 | Admin |
| `/archivistas` | Dar de alta archivistas | HU-02 | Admin |

## Ejecutar

Desde [`../infra`](../infra): `docker compose --env-file .env up -d --build`. La aplicación queda en
`http://localhost:5173`.

## Recorrido de punta a punta (evidencia de T-22)

1. Entrar como admin y ver el catálogo sembrado.
2. Crear un archivista en **Archivistas**, salir y entrar con ese usuario.
3. En **Prestar**, elegir un funcionario sin vencidos y un expediente; registrar el préstamo.
4. En **Préstamos**, ver el estado **Abierto** y pulsar **Devolver**; el estado pasa a **Cerrado**.
5. En **Vencidos**, ver los 3 expedientes sembrados con sus días de retraso.
6. Salir, entrar como admin y generar el **Reporte** del último mes.
