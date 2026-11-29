<?php
declare(strict_types=1);

namespace GeoMaster\Entity;

/**
 * Representa una moneda en el sistema GeoMaster.
 * 
 * Esta entidad contiene toda la información relacionada con una moneda,
 * incluyendo códigos ISO 4217, nombre, símbolo, número de decimales
 * y estado de actividad. Utiliza estándares internacionales ISO 4217
 * para la identificación de monedas.
 * 
 * @package GeoMaster\Entity
 * @author dc
 * @date 02.04.2026
 * @version 1.0.0
 * 
 * @property string $id Código ISO 4217 de la moneda (3 letras)
 * @property string|null $numeric_code Código numérico ISO 4217 (3 dígitos)
 * @property string $nombre Nombre oficial de la moneda
 * @property string|null $simbolo Símbolo o signo de la moneda
 * @property int $decimales Número de decimales estándar de la moneda
 * @property bool $retirado Indica si la moneda ha sido retirada del sistema
 */
class Currency
{
    /**
     * Código ISO 4217 de la moneda (3 letras).
     * 
     * Estándar internacional de 3 caracteres alfabéticos para representar monedas.
     * Este campo es la clave primaria y es obligatorio.
     * 
     * Ejemplos:
     * - 'EUR' (Euro)
     * - 'USD' (Dólar estadounidense)
     * - 'JPY' (Yen japonés)
     * - 'GBP' (Libra esterlina)
     * - 'CHF' (Franco suizo)
     * - 'CNY' (Yuan chino)
     * 
     * @var string
     */
    public string $id; // ISO 4217

    /**
     * Código numérico ISO 4217 de la moneda (3 dígitos).
     * 
     * Código numérico de 3 dígitos asignado por ISO como alternativa
     * al código alfabético. Útil para sistemas que requieren códigos numéricos.
     * 
     * Ejemplos:
     * - '978' (Euro)
     * - '840' (Dólar estadounidense)
     * - '392' (Yen japonés)
     * - '826' (Libra esterlina)
     * - '756' (Franco suizo)
     * - '156' (Yuan chino)
     * 
     * @var string|null
     */
    public ?string $numeric_code = null;

    /**
     * Nombre oficial de la moneda.
     * 
     * Nombre completo de la moneda en español.
     * Este campo es obligatorio.
     * 
     * Ejemplos:
     * - 'Euro'
     * - 'Dólar estadounidense'
     * - 'Yen japonés'
     * - 'Libra esterlina'
     * - 'Peso mexicano'
     * - 'Real brasileño'
     * 
     * @var string
     */
    public string $nombre;

    /**
     * Símbolo o signo de la moneda.
     * 
     * Representación gráfica o símbolo utilizado para representar
     * la moneda en formato corto.
     * 
     * Ejemplos:
     * - '€' (Euro)
     * - '$' (Dólar estadounidense, peso mexicano, etc.)
     * - '¥' (Yen japonés, Yuan chino)
     * - '£' (Libra esterlina)
     * - '₿' (Bitcoin)
     * - 'Fr' (Franco suizo)
     * 
     * Nota: Algunas monedas comparten el mismo símbolo (ej: $ para USD, MXN, CAD)
     * por lo que es importante usar el código ISO para identificar correctamente.
     * 
     * @var string|null
     */
    public ?string $simbolo = null;

    /**
     * Número de decimales estándar de la moneda.
     * 
     * Indica cuántos dígitos decimales se utilizan normalmente
     * para representar fracciones de la moneda.
     * 
     * Valores comunes:
     * - 2: Mayoría de monedas (Euros, Dólares, Libras)
     * - 0: Monedas sin decimales (Yen japonés, Won coreano, Peso chileno)
     * - 3: Monedas con 3 decimales (Dinar kuwaití, Dinar bareiní)
     * - 1: Algunas monedas históricas o específicas
     * 
     * Por defecto: 2 (la mayoría de las monedas)
     * 
     * @var int
     */
    public int $decimales = 2;

    /**
     * Indica si la moneda ha sido retirada del sistema.
     * 
     * Cuando es true, la moneda ya no está activa y debe ser
     * considerada como histórica, no disponible para nuevas
     * transacciones o en proceso de reemplazo.
     * 
     * Ejemplos de monedas retiradas:
     * - Monedas anteriores al Euro (ESP - Peseta española, FRF - Franco francés)
     * - Monedas de países que ya no existen
     * - Monedas reemplazadas por nuevas emisiones
     * 
     * @var bool
     */
    public bool $retirado = false;
}
