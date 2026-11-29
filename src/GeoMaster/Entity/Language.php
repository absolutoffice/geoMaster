<?php
declare(strict_types=1);

namespace GeoMaster\Entity;

/**
 * Representa un idioma en el sistema GeoMaster.
 * 
 * Esta entidad contiene toda la información relacionada con un idioma,
 * incluyendo códigos ISO, nombres en diferentes idiomas, país representativo
 * y dirección de escritura. Utiliza estándares internacionales ISO 639
 * para la identificación de idiomas.
 * 
 * @package GeoMaster\Entity
 * @author dc
 * @date 02.04.2026
 * @version 1.0.0
 * 
 * @property string $id Código ISO 639-1 del idioma (2 letras)
 * @property string|null $iso_639_2 Código ISO 639-2 del idioma (3 letras)
 * @property string|null $idioma_nombreES Nombre del idioma en español
 * @property string|null $idioma_nombreIdioma Nombre del idioma en su propia lengua
 * @property string|null $pais_representativo País asociado o representativo del idioma
 * @property string|null $text_direction Dirección del texto ('ltr' left-to-right o 'rtl' right-to-left)
 */
class Language
{
    /**
     * Código ISO 639-1 del idioma (2 letras).
     * 
     * Estándar internacional de 2 caracteres para representar idiomas.
     * Este campo es la clave primaria y es obligatorio.
     * 
     * Ejemplos:
     * - 'es' (español)
     * - 'en' (inglés)
     * - 'fr' (francés)
     * - 'de' (alemán)
     * - 'ja' (japonés)
     * - 'ar' (árabe)
     * 
     * @var string
     */
    public string $id; // ISO 639-1

    /**
     * Código ISO 639-2 del idioma (3 letras).
     * 
     * Estándar internacional de 3 caracteres para representar idiomas.
     * Incluye tanto códigos bibliográficos (bibliographic) como
     * terminológicos (terminologic).
     * 
     * Ejemplos:
     * - 'spa' (español)
     * - 'eng' (inglés)
     * - 'fra' (francés)
     * - 'deu' (alemán)
     * - 'jpn' (japonés)
     * - 'ara' (árabe)
     * 
     * @var string|null
     */
    public ?string $iso_639_2 = null;

    /**
     * Nombre del idioma en español.
     * 
     * Representación del nombre del idioma en lengua española.
     * 
     * Ejemplos:
     * - 'Español'
     * - 'Inglés'
     * - 'Francés'
     * - 'Alemán'
     * - 'Japonés'
     * - 'Árabe'
     * 
     * @var string|null
     */
    public ?string $idioma_nombreES = null;

    /**
     * Nombre del idioma en su propia lengua (endónimo).
     * 
     * Representación nativa del nombre del idioma, escrita en su propio
     * sistema de escritura y pronunciación.
     * 
     * Ejemplos:
     * - 'Español' o 'Castellano' (español)
     * - 'English' (inglés)
     * - 'Français' (francés)
     * - 'Deutsch' (alemán)
     * - '日本語' (japonés - Nihongo)
     * - 'العربية' (árabe - Al-'Arabiyyah)
     * 
     * @var string|null
     */
    public ?string $idioma_nombreIdioma = null;

    /**
     * País representativo o asociado al idioma.
     * 
     * Código o nombre del país que se considera representativo de este idioma.
     * Generalmente es el país donde el idioma es oficial o tiene mayor número
     * de hablantes nativos.
     * 
     * Ejemplos:
     * - 'ESP' (español)
     * - 'USA' (inglés)
     * - 'FRA' (francés)
     * - 'DEU' (alemán)
     * - 'JPN' (japonés)
     * 
     * @var string|null
     */
    public ?string $pais_representativo = null;

    /**
     * Dirección de escritura del texto.
     * 
     * Indica la dirección en que se escribe y lee este idioma.
     * 
     * Posibles valores:
     * - 'ltr' (Left-To-Right): escritura de izquierda a derecha
     *   (español, inglés, francés, alemán, etc.)
     * - 'rtl' (Right-To-Left): escritura de derecha a izquierda
     *   (árabe, hebreo, persa, urdu, etc.)
     * 
     * Por defecto, la mayoría de idiomas occidentales usan 'ltr'.
     * 
     * @var string|null
     */
    public ?string $text_direction = null; // ltr / rtl
}
