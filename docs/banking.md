# Bancos en GeoMaster

## Modelo

- `bancos`: entidad bancaria actual (`id`, `country`, `nombre`).
- `bancos_codigos`: códigos asociados al banco actual (`country`, `codigo`, `banco_id`, `bic`).
- La identidad de un código es `(country, codigo)`.
- Varios códigos pueden apuntar al mismo `banco_id`.
- `bic` pertenece al código. Si es `NULL`, GeoMaster devuelve `""` y no intenta heredarlo desde otro código del banco.

## Repositorio

`GeoMaster\\Repository\\BankRepository` expone:

- `getBancoByCodigo(string $country, string $codigo): ?Bank`
- `getBancoById(int $id): ?Bank`
- `getCodigosByBanco(int $id): array<BankCode>`
- `getBancoByBic(string $bic): ?Bank`
- `getBancosByCountry(string $country, int $limit = 300, int $offset = 0): array<Bank>`
- `getCodigosByCountry(string $country, int $limit = 500, int $offset = 0): array<BankCode>`
- `searchBancos(string $country, string $texto, int $limit = 100, int $offset = 0): array<Bank>`
- `existsCodigo(string $country, string $codigo): bool`
- `getBancoCompletoByCodigo(string $country, string $codigo): ?BankCode`

`searchBancos()` usa una búsqueda parcial equivalente a `nombre LIKE '%texto%'`.
