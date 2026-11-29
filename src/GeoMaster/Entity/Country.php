<?php
declare(strict_types=1);

namespace GeoMaster\Entity;

/**
 * Representa un país en el sistema GeoMaster.
 * 
 * Esta entidad contiene toda la información relacionada con un país,
 * incluyendo códigos de identificación, nombres, capital, idioma,
 * moneda y otros atributos geográficos y administrativos.
 * 
 * @package GeoMaster\Entity
 * @author dc
 * @date 02.04.5226
 * @version 1.0.0
 * 
 * @property string $PaisCod2Alfa Código de país de 2 letras (ISO 3166-1 alfa-2)
 * @property string|null $PaisCod3Num Código numérico de país (ISO 3166-1 numérico)
 * @property string|null $PaisCod3Alfa Código de país de 3 letras (ISO 3166-1 alfa-3)
 * @property string|null $PaisNombre Nombre oficial del país
 * @property string|null $BelongsTo Entidad superior a la que pertenece (ej: unión, territorio)
 * @property string|null $PaisCapital Nombre de la capital del país
 * @property string|null $idContinente Identificador del continente al que pertenece
 * @property string|null $PaisIdioma Idioma oficial o principal del país
 * @property string|null $idMoneda Identificador de la moneda oficial
 * @property string|null $PaisIndTelefono Prefijo telefónico internacional del país
 * @property string|null $ibanSize Longitud del IBAN bancario del país
 * @property string|null $nombre_propio Nombre propio del país (variante local/nativo)
 * @property bool $retirado Indica si el país ha sido retirado del sistema
 */
class Country
{
    /**
     * Código de país de 2 letras (ISO 3166-1 alfa-2).
     * 
     * Ejemplos: 'US', 'ES', 'FR', 'JP'
     * Este campo es obligatorio y debe ser único.
     * 
     * @var string
     */
    public string $PaisCod2Alfa;

    /**
     * Código numérico de país (ISO 3166-1 numérico).
     * 
     * Código numérico de 3 dígitos asignado por ISO.
     * Ejemplos: '840' (EE.UU.), '724' (España), '250' (Francia)
     * 
     * @var string|null
     */
    public ?string $PaisCod3Num = null;

    /**
     * Código de país de 3 letras (ISO 3166-1 alfa-3).
     * 
     * Ejemplos: 'USA', 'ESP', 'FRA', 'JPN'
     * 
     * @var string|null
     */
    public ?string $PaisCod3Alfa = null;

    /**
     * Nombre oficial del país.
     * 
     * Ejemplos: 'United States of America', 'Spain', 'France'
     * 
     * @var string|null
     */
    public ?string $PaisNombre = null;

    /**
     * Entidad superior a la que pertenece el país.
     * 
     * Indica si el país pertenece a alguna unión, federación,
     * territorio dependiente u otra entidad administrativa.
     * Ejemplos: 'EU' (Unión Europea), 'UK' (Reino Unido)
     * 
     * @var string|null
     */
    public ?string $BelongsTo = null;

    /**
     * Nombre de la capital del país.
     * 
     * Ejemplos: 'Washington D.C.', 'Madrid', 'Paris', 'Tokyo'
     * 
     * @var string|null
     */
    public ?string $PaisCapital = null;

    /**
     * Identificador del continente al que pertenece.
     * 
     * Referencia al código o ID del continente en el sistema.
     * Ejemplos: 'NA' (Norteamérica), 'EU' (Europa), 'AS' (Asia)
     * 
     * @var string|null
     */
    public ?string $idContinente = null;

    /**
     * Idioma oficial o principal del país.
     * 
     * Puede ser el código del idioma o el nombre.
     * Ejemplos: 'en', 'es', 'fr', 'ja'
     * 
     * @var string|null
     */
    public ?string $PaisIdioma = null;

    /**
     * Identificador de la moneda oficial.
     * 
     * Referencia al código o ID de la moneda en el sistema.
     * Ejemplos: 'USD', 'EUR', 'JPY', 'GBP'
     * 
     * @var string|null
     */
    public ?string $idMoneda = null;

    /**
     * Prefijo telefónico internacional del país.
     * 
     * Código para marcar internacionalmente.
     * Ejemplos: '+1', '+34', '+33', '+81'
     * 
     * @var string|null
     */
    public ?string $PaisIndTelefono = null;

    /**
     * Longitud del IBAN bancario del país.
     * 
     * Número de caracteres que tiene el IBAN en este país.
     * Ejemplos: '24' (España), '27' (Francia), '22' (Alemania)
     * 
     * @var string|null
     */
    public ?string $ibanSize = null;

    /**
     * Nombre propio del país en su idioma nativo.
     * 
     * Variante local del nombre del país.
     * Ejemplos: 'España' (para Spain), 'Deutschland' (para Germany),
     * 'Nippon' (para Japan)
     * 
     * @var string|null
     */
    public ?string $nombre_propio = null;

    /**
     * Indica si el país ha sido retirado del sistema.
     * 
     * Cuando es true, el país ya no está activo y debe ser
     * considerado como histórico o no disponible.
     * 
     * @var bool
     */
    public bool $retirado = false;
}
