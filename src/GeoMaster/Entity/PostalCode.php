<?php
declare(strict_types=1);

namespace GeoMaster\Entity;

/**
 * Representa un código postal en el sistema GeoMaster.
 * 
 * Esta entidad contiene toda la información relacionada con un código postal,
 * incluyendo el código en sí, la localidad asociada, ciudad, estado/provincia,
 * y metadatos como fuentes de datos y fechas de creación/actualización.
 * 
 * Los códigos postales son utilizados para geolocalización, direcciones,
 * envíos postales y análisis demográfico.
 * 
 * @package GeoMaster\Entity
 * @author GeoMaster Team
 * @version 1.0.0
 * 
 * @property int $id Identificador único del registro de código postal
 * @property string $country_code Código ISO del país (ej: 'ES', 'US', 'FR')
 * @property string $cp Código postal propiamente dicho
 * @property string $locality Localidad principal asociada al código postal
 * @property string|null $city Ciudad asociada (si difiere de la localidad)
 * @property string|null $state Estado, provincia o región
 * @property string|null $source Fuente de los datos (ej: 'INE', 'USPS', 'LaPoste')
 * @property string|null $source_ref Referencia o identificador en la fuente original
 * @property string|null $normalized_locality Localidad normalizada para búsquedas
 * @property bool $is_active Indica si el código postal está activo
 * @property string|null $created_at Fecha de creación del registro (ISO 8601)
 * @property string|null $updated_at Fecha de última actualización (ISO 8601)
 */
class PostalCode
{
    /**
     * Identificador único del registro de código postal.
     * 
     * Clave primaria autoincremental que identifica de forma única
     * cada registro en la tabla de códigos postales.
     * 
     * @var int
     */
    public int $id;

    /**
     * Código del país asociado al código postal.
     *
     * Puede almacenarse en formato ISO 3166 alfa-2 o alfa-3,
     * según la política de datos adoptada por GeoMaster.
     *
     * Ejemplos:
     * - 'PT'
     * - 'ES'
     * - 'ESP'
     * - 'FRA'
     *
     * @var string
     */
    public string $country_code;

    /**
     * Código postal propiamente dicho.
     * 
     * El código postal en formato nativo del país.
     * Puede ser numérico, alfanumérico o mixto según el país.
     * 
     * Ejemplos:
     * - '28001' (Madrid, España)
     * - '90210' (Beverly Hills, EE.UU.)
     * - 'SW1A 1AA' (Londres, Reino Unido)
     * - '75001' (París, Francia)
     * - 'M5V 2T6' (Toronto, Canadá)
     * - '100-0001' (Tokio, Japón)
     * 
     * @var string
     */
    public string $cp;


    public string $neighborhood;

    /**
     * Ciudad asociada (si difiere de la localidad).
     * 
     * En algunos casos, la ciudad administrativa puede ser diferente
     * de la localidad principal. Este campo permite almacenar esa
     * información adicional.
     * 
     * Ejemplo: Un código postal puede tener localidad 'Getafe' pero
     * ciudad 'Madrid' (provincia/comunidad).
     * 
     * @var string|null
     */
    public ?string $city = null;

    /**
     * Estado, provincia o región.
     * 
     * División administrativa de nivel superior a la localidad,
     * como estado, provincia, departamento o región.
     * 
     * Ejemplos:
     * - 'Madrid' (provincia en España)
     * - 'California' (estado en EE.UU.)
     * - 'Île-de-France' (región en Francia)
     * - 'Ontario' (provincia en Canadá)
     * - 'Baviera' (estado en Alemania)
     * 
     * @var string|null
     */
    public ?string $state = null;

    /** Internal GeoMaster database identifier for the canonical subdivision. */
    public ?int $subdivision_id = null;

    /** Public canonical subdivision code (for example: '28', '16', '01'). */
    public ?string $subdivision_code = null;

    /** Public canonical subdivision name. */
    public ?string $subdivision_name = null;

    /** Canonical subdivision type (for example: Province, District, Parish). */
    public ?string $subdivision_level_type = null;

    /** Public code of the parent large area, when the country uses one. */
    public ?string $large_area_code = null;

    /** Public name of the parent large area, when available. */
    public ?string $large_area_name = null;

    /** Type of the parent large area, when available. */
    public ?string $large_area_type = null;

    /**
     * Localidad normalizada para búsquedas.
     * 
     * Versión normalizada (minúsculas, sin acentos, sin caracteres
     * especiales) del nombre de la localidad para facilitar
     * búsquedas y comparaciones insensibles a acentos.
     * 
     * Ejemplo:
     * - locality: 'Barcelona' → normalized_locality: 'barcelona'
     * - locality: 'São Paulo' → normalized_locality: 'sao paulo'
     * - locality: 'München' → normalized_locality: 'munchen'
     * 
     * @var string|null
     */
    public ?string $normalized_locality = null;

    /**
     * Indica si el código postal está activo.
     * 
     * Los códigos postales pueden ser desactivados si han sido
     * discontinuados, fusionados o son incorrectos.
     * Por defecto es true.
     * 
     * @var bool
     */
    public bool $is_active = true;

    /**
     * Fecha de creación del registro en formato datetime SQL.
     *
     * Ejemplo:
     * - '2026-04-01 00:53:26'
     *
     * @var string|null
     */
    public ?string $created_at = null;

    /**
     * Fecha de última actualización.
     * 
     * Marca de tiempo ISO 8601 cuando el registro fue modificado
     * por última vez. Útil para sistemas de caché y sincronización
     *  en formato datetime SQL.
     *
     * Ejemplo:
     * - '2026-04-01 00:53:26'
     * 
     * @var string|null
     */
    public ?string $updated_at = null;
}
