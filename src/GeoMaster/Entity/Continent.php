<?php
declare(strict_types=1);

namespace GeoMaster\Entity;

/**
 * Representa un continente en el sistema GeoMaster.
 * 
 * Esta entidad contiene la información básica de un continente,
 * incluyendo su identificador único y una descripción extendida.
 * 
 * Los continentes son las divisiones geográficas principales del planeta,
 * agrupando países y territorios según su ubicación.
 * 
 * @package GeoMaster\Entity
 * @author dc
 * @version 1.0.0
 * 
 * @property string $id Identificador único del continente (código corto)
 * @property string|null $description Descripción ampliada del continente
 */
class Continent
{
    /**
     * Identificador único del continente.
     * 
     * Código corto que identifica al continente de forma única.
     * Generalmente se utilizan abreviaturas de 2 o 3 caracteres.
     * 
     * Este campo es la clave primaria y es obligatorio.
     * 
     * Ejemplos comunes:
     * - 'AF' (África)
     * - 'AN' (Antártida)
     * - 'AS' (Asia)
     * - 'EU' (Europa)
     * - 'NA' (América del Norte)
     * - 'OC' (Oceanía)
     * - 'SA' (América del Sur)
     * 
     * Otras variantes posibles:
     * - 'AFR' (África)
     * - 'ASI' (Asia)
     * - 'EUR' (Europa)
     * - 'AMN' (América del Norte)
     * - 'AMS' (América del Sur)
     * - 'ANT' (Antártida)
     * - 'OCE' (Oceanía)
     * 
     * @var string
     */
    public string $id;

    /**
     * Descripción ampliada del continente.
     * 
     * Proporciona información adicional sobre el continente,
     * como el nombre completo, características geográficas,
     * o cualquier otro detalle relevante.
     * 
     * Puede contener:
     * - Nombre completo del continente
     * - Breve descripción geográfica
     * - Datos destacados (población, superficie, número de países)
     * - Información cultural o histórica relevante
     * 
     * Ejemplos:
     * - 'Europa: El continente de los 50 países, cuna de la cultura occidental'
     * - 'Asia: El continente más extenso y poblado del planeta'
     * - 'África: Cuna de la humanidad, con 54 países reconocidos'
     * - 'América del Sur: Conocida por el Amazonas y los Andes'
     * 
     * @var string|null
     */
    public ?string $description = null;
}
