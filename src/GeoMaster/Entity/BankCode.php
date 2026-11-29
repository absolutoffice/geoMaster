<?php
declare(strict_types=1);

namespace GeoMaster\Entity;

/**
 * Representa un código bancario y la entidad actual a la que está asociado.
 *
 * La identidad del código es (country, codigo). El BIC pertenece al código,
 * no al banco. Si el BIC almacenado en base de datos es NULL, la entidad lo
 * expone como cadena vacía.
 *
 * @package GeoMaster\Entity
 * @author dc
 * @version 1.0.0
 */
class BankCode
{
    /** Código ISO 3166-1 alfa-2 del país. */
    public string $country;

    /** Código bancario dentro del país. */
    public string $codigo;

    /** Identificador del banco actual asociado al código. */
    public int $banco_id;

    /** BIC/SWIFT específico del código; cadena vacía si no está informado. */
    public string $bic = '';

    /** Nombre del banco actual asociado al código. */
    public string $nombre;
}
