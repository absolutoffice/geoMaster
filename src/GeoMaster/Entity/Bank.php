<?php
declare(strict_types=1);

namespace GeoMaster\Entity;

/**
 * Representa una entidad bancaria actual en GeoMaster.
 *
 * Un banco puede tener uno o varios códigos bancarios asociados. La entidad
 * Bank identifica al banco actual; los códigos y BIC se modelan mediante
 * BankCode.
 *
 * @package GeoMaster\Entity
 * @author dc
 * @version 1.0.0
 */
class Bank
{
    /** Identificador interno del banco. */
    public int $id;

    /** Código ISO 3166-1 alfa-2 del país. */
    public string $country;

    /** Nombre de la entidad bancaria. */
    public string $nombre;
}
