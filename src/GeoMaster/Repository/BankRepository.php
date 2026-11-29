<?php

declare(strict_types=1);

namespace GeoMaster\Repository;

use GeoMaster\Entity\Bank;
use GeoMaster\Entity\BankCode;
use GeoMaster\GeoMasterConnection;
use PDO;
use PDOStatement;
use RuntimeException;

/**
 * Repositorio de consulta de entidades y códigos bancarios.
 *
 * Reglas de dominio:
 * - Un código se identifica por (country, codigo).
 * - Varios códigos pueden apuntar al mismo banco.
 * - El BIC pertenece al código bancario.
 * - Un BIC NULL se devuelve siempre como cadena vacía.
 * - No se infiere ni hereda el BIC desde otro código del mismo banco.
 *
 * @package GeoMaster\Repository
 * @author dc
 * @version 1.0.0
 */
class BankRepository
{
    /** Conexión PDO a la base de datos. */
    private PDO $conn;

    /**
     * Inicializa el repositorio con la conexión GeoMaster.
     */
    public function __construct()
    {
        $this->conn = GeoMasterConnection::getConnection();
    }

    /**
     * Obtiene el banco actual asociado a un código bancario.
     */
    public function getBancoByCodigo(
        string $country,
        string $codigo
    ): ?Bank {
        $sql = "
            SELECT b.id, b.country, b.nombre
            FROM bancos_codigos AS bc
            INNER JOIN bancos AS b
                ON b.country = bc.country
               AND b.id = bc.banco_id
            WHERE bc.country = :country
              AND bc.codigo = :codigo
            LIMIT 1
        ";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':country', $country, PDO::PARAM_STR);
        $stmt->bindValue(':codigo', $codigo, PDO::PARAM_STR);
        $stmt->execute();

        $row = $this->fetchAssoc($stmt);

        if ($row === null) {
            return null;
        }

        return $this->mapBank($row);
    }

    /**
     * Obtiene un banco por su identificador interno.
     */
    public function getBancoById(int $id): ?Bank
    {
        $sql = "
            SELECT id, country, nombre
            FROM bancos
            WHERE id = :id
            LIMIT 1
        ";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        $row = $this->fetchAssoc($stmt);

        if ($row === null) {
            return null;
        }

        return $this->mapBank($row);
    }

    /**
     * Obtiene todos los códigos asociados a un banco.
     *
     * @return list<BankCode>
     */
    public function getCodigosByBanco(int $id): array
    {
        $sql = "
            SELECT
                bc.country,
                bc.codigo,
                bc.banco_id,
                COALESCE(bc.bic, '') AS bic,
                b.nombre
            FROM bancos_codigos AS bc
            INNER JOIN bancos AS b
                ON b.country = bc.country
               AND b.id = bc.banco_id
            WHERE bc.banco_id = :id
            ORDER BY bc.country ASC, bc.codigo ASC
        ";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        return $this->mapBankCodes(
            $this->fetchAllAssoc($stmt)
        );
    }

    /**
     * Obtiene el banco asociado exactamente al BIC indicado.
     *
     * Si el mismo BIC aparece en varios códigos del mismo banco, solo devuelve
     * una instancia del banco. No se realiza ninguna inferencia sobre BIC NULL.
     */
    public function getBancoByBic(string $bic): ?Bank
    {
        $sql = "
            SELECT DISTINCT b.id, b.country, b.nombre
            FROM bancos_codigos AS bc
            INNER JOIN bancos AS b
                ON b.country = bc.country
               AND b.id = bc.banco_id
            WHERE bc.bic = :bic
            ORDER BY b.id ASC
            LIMIT 1
        ";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':bic', trim($bic), PDO::PARAM_STR);
        $stmt->execute();

        $row = $this->fetchAssoc($stmt);

        if ($row === null) {
            return null;
        }

        return $this->mapBank($row);
    }

    /**
     * Obtiene los bancos de un país.
     *
     * @return list<Bank>
     */
    public function getBancosByCountry(
        string $country,
        int $limit = 300,
        int $offset = 0
    ): array {
        $limit = max(1, $limit);
        $offset = max(0, $offset);

        $sql = "
            SELECT id, country, nombre
            FROM bancos
            WHERE country = :country
            ORDER BY nombre ASC
            LIMIT :limit OFFSET :offset
        ";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':country', $country, PDO::PARAM_STR);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $this->mapBanks(
            $this->fetchAllAssoc($stmt)
        );
    }

    /**
     * Obtiene todos los códigos bancarios de un país.
     *
     * @return list<BankCode>
     */
    public function getCodigosByCountry(
        string $country,
        int $limit = 500,
        int $offset = 0
    ): array {
        $limit = max(1, $limit);
        $offset = max(0, $offset);

        $sql = "
            SELECT
                bc.country,
                bc.codigo,
                bc.banco_id,
                COALESCE(bc.bic, '') AS bic,
                b.nombre
            FROM bancos_codigos AS bc
            INNER JOIN bancos AS b
                ON b.country = bc.country
               AND b.id = bc.banco_id
            WHERE bc.country = :country
            ORDER BY bc.codigo ASC
            LIMIT :limit OFFSET :offset
        ";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':country', $country, PDO::PARAM_STR);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $this->mapBankCodes(
            $this->fetchAllAssoc($stmt)
        );
    }

    /**
     * Busca bancos por país y fragmento de nombre.
     *
     * La búsqueda usa el patrón SQL equivalente a:
     * nombre LIKE '%texto%'
     *
     * @return list<Bank>
     */
    public function searchBancos(
        string $country,
        string $texto,
        int $limit = 100,
        int $offset = 0
    ): array {
        $limit = max(1, $limit);
        $offset = max(0, $offset);

        $sql = "
            SELECT id, country, nombre
            FROM bancos
            WHERE country = :country
              AND nombre LIKE :texto
            ORDER BY nombre ASC
            LIMIT :limit OFFSET :offset
        ";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':country', $country, PDO::PARAM_STR);
        $stmt->bindValue(
            ':texto',
            '%' . $texto . '%',
            PDO::PARAM_STR
        );
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $this->mapBanks(
            $this->fetchAllAssoc($stmt)
        );
    }

    /**
     * Indica si existe un código bancario para el país indicado.
     */
    public function existsCodigo(
        string $country,
        string $codigo
    ): bool {
        $sql = "
            SELECT 1
            FROM bancos_codigos
            WHERE country = :country
              AND codigo = :codigo
            LIMIT 1
        ";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':country', $country, PDO::PARAM_STR);
        $stmt->bindValue(':codigo', $codigo, PDO::PARAM_STR);
        $stmt->execute();

        return $stmt->fetchColumn() !== false;
    }

    /**
     * Obtiene en una sola consulta el código y los datos del banco asociado.
     *
     * El BIC se devuelve siempre como string. Si la base de datos contiene
     * NULL, BankCode::bic será ''.
     */
    public function getBancoCompletoByCodigo(
        string $country,
        string $codigo
    ): ?BankCode {
        $sql = "
            SELECT
                bc.country,
                bc.codigo,
                bc.banco_id,
                COALESCE(bc.bic, '') AS bic,
                b.nombre
            FROM bancos_codigos AS bc
            INNER JOIN bancos AS b
                ON b.country = bc.country
               AND b.id = bc.banco_id
            WHERE bc.country = :country
              AND bc.codigo = :codigo
            LIMIT 1
        ";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':country', $country, PDO::PARAM_STR);
        $stmt->bindValue(':codigo', $codigo, PDO::PARAM_STR);
        $stmt->execute();

        $row = $this->fetchAssoc($stmt);

        if ($row === null) {
            return null;
        }

        return $this->mapBankCode($row);
    }

    /**
     * Fetches a single associative row from a PDO statement.
     *
     * @param PDOStatement $stmt Executed PDO statement.
     *
     * @return array<string, mixed>|null
     *
     * @throws RuntimeException If PDO returns an unexpected row structure.
     */
    private function fetchAssoc(PDOStatement $stmt): ?array
    {
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row === false) {
            return null;
        }

        if (!is_array($row)) {
            throw new RuntimeException(
                'Unexpected PDO row type.'
            );
        }

        $result = [];

        foreach ($row as $key => $value) {
            if (!is_string($key)) {
                throw new RuntimeException(
                    'Unexpected non-string PDO column name.'
                );
            }

            $result[$key] = $value;
        }

        return $result;
    }

    /**
     * Fetches all rows from a PDO statement as associative arrays.
     *
     * @param PDOStatement $stmt Executed PDO statement.
     *
     * @return list<array<string, mixed>>
     *
     * @throws RuntimeException If PDO returns an unexpected row structure.
     */
    private function fetchAllAssoc(PDOStatement $stmt): array
    {
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $result = [];

        foreach ($rows as $row) {
            if (!is_array($row)) {
                throw new RuntimeException(
                    'Unexpected PDO row type.'
                );
            }

            $assocRow = [];

            foreach ($row as $key => $value) {
                if (!is_string($key)) {
                    throw new RuntimeException(
                        'Unexpected non-string PDO column name.'
                    );
                }

                $assocRow[$key] = $value;
            }

            $result[] = $assocRow;
        }

        return $result;
    }

    /**
     * Reads a required string value from a database row.
     *
     * @param array<string, mixed> $row Database row.
     * @param string $key Column name.
     *
     * @return string
     *
     * @throws RuntimeException If the column is missing or is not a string.
     */
    private function requireString(
        array $row,
        string $key
    ): string {
        if (!array_key_exists($key, $row)) {
            throw new RuntimeException(
                "Missing required database column '{$key}'."
            );
        }

        $value = $row[$key];

        if (!is_string($value)) {
            throw new RuntimeException(
                "Database column '{$key}' must be a string."
            );
        }

        return $value;
    }

    /**
     * Reads a required integer value from a database row.
     *
     * PDO may return integer database columns as numeric strings.
     *
     * @param array<string, mixed> $row Database row.
     * @param string $key Column name.
     *
     * @return int
     *
     * @throws RuntimeException If the column is missing or cannot
     *                          be interpreted as an integer.
     */
    private function requireInt(
        array $row,
        string $key
    ): int {
        if (!array_key_exists($key, $row)) {
            throw new RuntimeException(
                "Missing required database column '{$key}'."
            );
        }

        $value = $row[$key];

        if (is_int($value)) {
            return $value;
        }

        if (
            is_string($value)
            && preg_match('/^-?\d+$/D', $value) === 1
        ) {
            return (int) $value;
        }

        throw new RuntimeException(
            "Database column '{$key}' must be an integer."
        );
    }

    /**
     * Maps a database row to a Bank entity.
     *
     * @param array<string, mixed> $row Database row.
     *
     * @return Bank
     */
    private function mapBank(array $row): Bank
    {
        $bank = new Bank();

        $bank->id = $this->requireInt(
            $row,
            'id'
        );

        $bank->country = $this->requireString(
            $row,
            'country'
        );

        $bank->nombre = $this->requireString(
            $row,
            'nombre'
        );

        return $bank;
    }

    /**
     * Maps a database row to a BankCode entity.
     *
     * The SQL queries supplying this mapper use COALESCE(bic, ''),
     * therefore bic is always expected to be a string.
     *
     * @param array<string, mixed> $row Database row.
     *
     * @return BankCode
     */
    private function mapBankCode(array $row): BankCode
    {
        $bankCode = new BankCode();

        $bankCode->country = $this->requireString(
            $row,
            'country'
        );

        $bankCode->codigo = $this->requireString(
            $row,
            'codigo'
        );

        $bankCode->banco_id = $this->requireInt(
            $row,
            'banco_id'
        );

        $bankCode->bic = $this->requireString(
            $row,
            'bic'
        );

        $bankCode->nombre = $this->requireString(
            $row,
            'nombre'
        );

        return $bankCode;
    }

    /**
     * Maps multiple database rows to Bank entities.
     *
     * @param list<array<string, mixed>> $rows Database rows.
     *
     * @return list<Bank>
     */
    private function mapBanks(array $rows): array
    {
        $result = [];

        foreach ($rows as $row) {
            $result[] = $this->mapBank($row);
        }

        return $result;
    }

    /**
     * Maps multiple database rows to BankCode entities.
     *
     * @param list<array<string, mixed>> $rows Database rows.
     *
     * @return list<BankCode>
     */
    private function mapBankCodes(array $rows): array
    {
        $result = [];

        foreach ($rows as $row) {
            $result[] = $this->mapBankCode($row);
        }

        return $result;
    }
}