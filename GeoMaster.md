# GeoMaster

Biblioteca PHP para normalización, consulta y reutilización de información geográfica y postal.

**Estado de esta documentación:** 07/10/2026  
**Ámbito:** estado del proyecto confirmado durante el desarrollo e integración con THSet.

---

## 1. Objetivo

GeoMaster centraliza la información geográfica utilizada por otras aplicaciones, evitando que cada proyecto mantenga su propia lógica de países, subdivisiones, grandes áreas y códigos postales.

La biblioteca está diseñada para poder utilizarse como dependencia desde aplicaciones externas, como THSet, sin interferir con la configuración de base de datos de la aplicación anfitriona.

Principios del proyecto:

- catálogo geográfico reutilizable;
- jerarquía geográfica canónica;
- datos con trazabilidad de fuente;
- separación entre la base de datos de GeoMaster y la aplicación consumidora;
- API PHP independiente del esquema SQL interno;
- compatibilidad con ISO 3166 y fuentes oficiales cuando existen;
- validación mediante tests automatizados;
- análisis estático estricto;
- evitar inferencias geográficas cuando existe una fuente oficial.

---

## 2. Componentes principales

GeoMaster trabaja, como mínimo, con cuatro conceptos:

1. **País**
2. **Gran área**
3. **Subdivisión**
4. **Código postal**

La relación conceptual es:

```text
País
 └── Gran área
      └── Subdivisión
           └── Código postal
```

La jerarquía real puede variar según el país. GeoMaster utiliza una representación canónica para poder ofrecer una interfaz homogénea.

---

## 3. Estructura geográfica

### 3.1 País

Los países se identifican mediante código **ISO 3166-1 alfa-2**.

Ejemplos:

```text
ES  España
PT  Portugal
AD  Andorra
```

El código de país debe almacenarse y tratarse en mayúsculas.

---

### 3.2 Grandes áreas

Las grandes áreas permiten agrupar subdivisiones dentro de un país.

Tabla confirmada:

```sql
grandes_areas
```

Esquema confirmado:

```sql
CREATE TABLE `grandes_areas` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `country_code` char(2) NOT NULL,
  `large_area_code` varchar(10) NOT NULL,
  `name` varchar(80) NOT NULL,
  `area_type` varchar(20) NOT NULL DEFAULT 'GeoMaster',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_large_area_country_code` (`country_code`,`large_area_code`),
  UNIQUE KEY `uq_large_area_country_name` (`country_code`,`name`),
  KEY `idx_large_area_country` (`country_code`)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_general_ci;
```

Características:

- `country_code` identifica el país.
- `large_area_code` identifica la gran área dentro del país.
- `name` contiene el nombre canónico.
- `area_type` permite indicar el tipo de agrupación.
- `is_active` permite desactivar registros sin eliminarlos.
- código y nombre son únicos dentro del país.

---

### 3.3 Subdivisiones

Las subdivisiones representan la unidad administrativa utilizada por GeoMaster como nivel geográfico canónico inmediatamente anterior al código postal.

Ejemplos confirmados:

#### Portugal

```text
country_code:           PT
subdivision_code:       16
subdivision_name:       Porto
subdivision_level_type: District
large_area_code:        N
large_area_name:        Norte
large_area_type:        GeoMaster
```

#### España

```text
country_code:           ES
subdivision_code:       28
subdivision_name:       Madrid
subdivision_level_type: Province
large_area_code:        13
```

#### Andorra

GeoMaster utiliza las parroquias como subdivisión canónica.

Códigos confirmados:

```text
02  Canillo
03  Encamp
04  La Massana
05  Ordino
06  Sant Julià de Lòria
07  Andorra la Vella
08  Escaldes-Engordany
```

El campo `subdivision_code` guarda el sufijo de ISO 3166-2, sin el prefijo del país.

Ejemplo:

```text
ISO 3166-2:       AD-02
GeoMaster guarda: 02
```

Para Andorra se verificaron los datos contra ISO 3166-2 / UNECE UN/LOCODE y fuentes oficiales del Govern d'Andorra.

---

## 4. Geografía postal canónica

GeoMaster mantiene una separación entre:

- texto postal recibido de una fuente;
- entidad geográfica canónica;
- relaciones normalizadas con grandes áreas y subdivisiones.

El objetivo es evitar depender exclusivamente de campos de texto como:

```text
state
city
neighborhood
```

cuando existe una entidad geográfica normalizada.

Los registros postales pueden relacionarse con una subdivisión mediante su identificador interno.

La consulta geográfica puede, por tanto, utilizar relaciones estructuradas en lugar de reconstruir continuamente la jerarquía desde cadenas de texto.

---

## 5. Base de datos

Base de datos utilizada durante el desarrollo:

```text
geomaster
```

Entre las tablas conocidas se encuentran:

```text
grandes_areas
subdivisiones / tabla equivalente de subdivisiones
postal_codes
bancos
```

> El nombre y esquema exactos de las tablas no reproducidos en este documento deben obtenerse del `geomaster.sql` de la versión instalada. No deben deducirse a partir de esta documentación.

---

## 6. Índices de códigos postales

Se han añadido índices destinados a las consultas geográficas y postales.

Índices observados en `postal_codes`:

```text
idx_postal_country_cp_neighborhood
idx_postal_country_city_cp_neighborhood
idx_postal_country_state_cp_neighborhood
```

En consultas que relacionan códigos postales, subdivisiones y grandes áreas, MariaDB puede resolver las relaciones de subdivisión y gran área mediante sus claves primarias utilizando accesos `eq_ref`.

Ejemplo de plan observado:

```text
postal_codes        range
subdivision         eq_ref
grandes_areas       eq_ref
```

Una consulta puede seguir utilizando:

```text
Using temporary
Using filesort
```

si existe ordenación o agrupación no cubierta completamente por el índice.

La existencia de `Using filesort` no implica por sí misma un problema: debe evaluarse junto con cardinalidad, número de filas examinadas y tiempo real de ejecución.

---

## 7. Configuración de conexión

### 7.1 Regla fundamental

GeoMaster **no debe utilizar variables de entorno genéricas `DB_*`**.

La biblioteca puede ejecutarse dentro de otra aplicación que ya utilice esas variables para su propia base de datos.

GeoMaster utiliza exclusivamente el namespace:

```text
GEOMASTER_DB_*
```

Variables confirmadas:

```text
GEOMASTER_DB_HOST
GEOMASTER_DB_NAME
GEOMASTER_DB_USER
GEOMASTER_DB_PASS
GEOMASTER_DB_PORT
GEOMASTER_DB_PDO_CHARSET
GEOMASTER_DB_PDO_DSN_PREFIX
GEOMASTER_DB_PERSISTENT
GEOMASTER_DB_TIMEOUT
GEOMASTER_DB_TIMEZONE
```

### 7.2 Motivo

THSet utiliza sus propias variables:

```text
DB_*
```

Por tanto:

```text
THSet DB_*             -> base de datos de THSet
GeoMaster GEOMASTER_*  -> base de datos de GeoMaster
```

Nunca deben mezclarse.

Una regresión anterior sustituyó `GEOMASTER_DB_*` por `DB_*`. Ese comportamiento debe considerarse incorrecto.

---

## 8. `GeoMasterConnection`

Clase confirmada:

```php
GeoMaster\GeoMasterConnection
```

Responsabilidad:

- construir la conexión PDO;
- leer exclusivamente las variables `GEOMASTER_DB_*`;
- encapsular la configuración específica de la base de datos GeoMaster;
- evitar colisiones de configuración con la aplicación anfitriona.

Un fallo de configuración puede manifestarse como:

```text
SQLSTATE[HY000] [1045] Access denied for user ''@'localhost'
(using password: NO)
```

Si ocurre, comprobar primero:

```text
GEOMASTER_DB_HOST
GEOMASTER_DB_NAME
GEOMASTER_DB_USER
GEOMASTER_DB_PASS
```

y verificar que el proceso PHP recibe realmente las variables de entorno.

---

## 9. Entidades PHP

### 9.1 `Subdivision`

Clase confirmada:

```php
GeoMaster\Entity\Subdivision
```

Propiedades observadas:

```text
country_code
subdivision_code
subdivision_name
subdivision_level_type
large_area_code
large_area_name
large_area_type
```

Ejemplo:

```php
object(GeoMaster\Entity\Subdivision) {
    ["country_code"]           => "PT"
    ["subdivision_code"]       => "16"
    ["subdivision_name"]       => "Porto"
    ["subdivision_level_type"] => "District"
    ["large_area_code"]        => "N"
    ["large_area_name"]        => "Norte"
    ["large_area_type"]        => "GeoMaster"
}
```

La entidad expone una representación normalizada de la subdivisión junto con su gran área.

---

## 10. Catálogos

Clases o componentes confirmados mediante los tests:

```text
LargeAreaCatalog
SubdivisionCatalog
```

Responsabilidades conceptuales:

### `LargeAreaCatalog`

Mantener y resolver la relación entre:

```text
país -> gran área
```

### `SubdivisionCatalog`

Mantener y resolver:

```text
país -> subdivisión -> gran área
```

La lógica de catálogo debe mantenerse separada de la lógica SQL específica siempre que sea posible.

---

## 11. Repositorios

Clase confirmada:

```php
GeoMaster\Repository\PostalCodeRepository
```

Responsabilidad:

- consultar información postal;
- utilizar `GeoMasterConnection`;
- resolver geografía postal;
- trabajar con las relaciones canónicas de subdivisión cuando corresponda.

No debe asumir las credenciales de la aplicación que consume GeoMaster.

---

## 12. Conversión de código de país a bandera

GeoMaster dispone del método:

```php
public function countryCodeToFlag(string $countryCode): string
```

Implementación:

```php
/**
 * Converts an ISO 3166-1 alpha-2 country code to its Unicode flag.
 *
 * The country code is normalized by trimming surrounding whitespace and
 * converting it to uppercase. The method validates that the resulting value
 * contains exactly two ASCII letters before converting each letter to its
 * corresponding Unicode Regional Indicator Symbol.
 *
 * Unicode regional indicator symbols start at U+1F1E6 for the letter "A".
 * Since ASCII "A" is 65, the Unicode code point for each character can be
 * calculated by adding its alphabetical offset to U+1F1E6.
 *
 * @param string $countryCode ISO 3166-1 alpha-2 country code.
 *
 * @return string Unicode flag corresponding to the supplied country code.
 *
 * @throws InvalidArgumentException If the country code does not contain
 *                                  exactly two ASCII letters.
 */
public function countryCodeToFlag(string $countryCode): string
{
    $countryCode = strtoupper(trim($countryCode));

    if (!preg_match('/^[A-Z]{2}$/', $countryCode)) {
        throw new InvalidArgumentException(
            'Invalid ISO 3166-1 alpha-2 code'
        );
    }

    $base = 0x1F1E6;

    return mb_chr(
        $base + ord($countryCode[0]) - 65,
        'UTF-8'
    ) . mb_chr(
        $base + ord($countryCode[1]) - 65,
        'UTF-8'
    );
}
```

Ejemplos:

```php
countryCodeToFlag('ES');   // 🇪🇸
countryCodeToFlag('pt');   // 🇵🇹
countryCodeToFlag(' AD '); // 🇦🇩
```

Entradas inválidas:

```php
countryCodeToFlag('');
countryCodeToFlag('E');
countryCodeToFlag('ESP');
countryCodeToFlag('E1');
```

### Importante

La expresión regular:

```regex
^[A-Z]{2}$
```

valida el **formato** de un código ISO 3166-1 alfa-2, pero no comprueba que ese código esté realmente asignado por ISO.

La existencia del país debe validarse contra el catálogo de GeoMaster cuando sea necesario.

El método requiere:

```text
ext-mbstring
```

por el uso de `mb_chr()`.

---

## 13. Normalización de datos

GeoMaster incluye trabajo de normalización de fuentes postales históricas.

Ejemplo realizado para España:

Se detectaron valores de `state` que comenzaban con:

```text
[carácter][espacio][carácter]
```

y requerían normalización a:

```text
[carácter][carácter]
```

También se corrigió específicamente:

```text
Coruna (la)
```

a:

```text
Coruna (La)
```

cuando ese era el único valor afectado.

### Regla de mantenimiento

Cuando una anomalía afecta a un único registro o valor conocido, debe preferirse una actualización específica frente a un `REPLACE()` global innecesariamente amplio.

---

## 14. Fuentes y trazabilidad

Los datos geográficos deben poder asociarse a:

- fuente;
- URL;
- fecha de verificación;
- estado de verificación;
- observaciones.

Ejemplo confirmado en subdivisiones de Andorra:

```text
source:
ISO 3166-2 / UNECE UN/LOCODE + Govern d'Andorra

verification_status:
VERIFIED
```

Principio de mantenimiento:

> Si un dato no está confirmado, no debe presentarse como oficial ni rellenarse por intuición.

Prioridad recomendada de fuentes:

1. organismo oficial del país;
2. ISO;
3. UNECE / UN/LOCODE;
4. Eurostat u organismo supranacional competente;
5. fuente postal oficial;
6. fuentes secundarias únicamente como apoyo.

---

## 15. Importación SQL

El proyecto dispone de un volcado SQL:

```text
docs/db/geomaster.sql
```

Ejemplo de importación:

```bash
mysql -u root -p geomaster < docs/db/geomaster.sql
```

La ruta puede variar en función del directorio de trabajo.

Antes de importar en producción:

- comprobar versión de MariaDB/MySQL;
- realizar copia de seguridad;
- revisar `ALTER TABLE`;
- comprobar claves foráneas;
- comprobar charset y collation;
- validar índices;
- ejecutar los tests de base de datos tras la importación.

---

## 16. Desarrollo

Ruta utilizada durante el desarrollo:

```text
/home/Apache24/html/geoMaster
```

Esta ruta es local al entorno de desarrollo y no forma parte del contrato público de la biblioteca.

---

## 17. Calidad de código

Antes de considerar un cambio terminado deben ejecutarse, como mínimo:

### Sintaxis PHP

```bash
php -l <archivo.php>
```

Para cambios múltiples puede ejecutarse sobre todos los archivos PHP mediante el mecanismo utilizado por el proyecto.

### PHPStan

Nivel requerido:

```text
10
```

El código nuevo no debe reducir el nivel de análisis estático.

### Tests

Suite general:

```bash
composer test
```

Suite dependiente de base de datos:

```bash
composer test:db
```

---

## 18. Tests confirmados

Tests observados:

```text
LargeAreaCatalogTest
SubdivisionCatalogTest
PostalCanonicalGeographyTest
CanonicalGeographyDatabaseTest
```

Resultados correctos observados:

```text
LargeAreaCatalogTest: OK
SubdivisionCatalogTest: OK
CanonicalGeographyDatabaseTest: OK
```

### Tests que requieren base de datos

Los tests que instancian `PostalCodeRepository` pueden necesitar una conexión real.

Si las variables `GEOMASTER_DB_*` no están configuradas, el test puede fallar antes de ejecutar sus aserciones.

Por esta razón se mantiene una separación entre:

```bash
composer test
```

y:

```bash
composer test:db
```

cuando corresponde a la configuración vigente del proyecto.

---

## 19. Integración con THSet

GeoMaster se utiliza como biblioteca dentro de THSet.

La separación de responsabilidades debe ser estricta.

### THSet

Gestiona:

- su propia aplicación;
- su propia conexión a base de datos;
- sus variables `DB_*`.

### GeoMaster

Gestiona:

- catálogo geográfico;
- consultas postales;
- subdivisiones;
- grandes áreas;
- su propia conexión a base de datos;
- sus variables `GEOMASTER_DB_*`.

### Regla de integración

THSet no debe tener que cambiar sus variables `DB_*` para utilizar GeoMaster.

GeoMaster tampoco debe leerlas como fallback implícito.

Configuración conceptual:

```text
┌────────────────────┐
│       THSet        │
│                    │
│ DB_HOST            │
│ DB_NAME            │
│ DB_USER            │
│ DB_PASS            │
└─────────┬──────────┘
          │ utiliza
          ▼
┌────────────────────┐
│     GeoMaster      │
│                    │
│ GEOMASTER_DB_HOST  │
│ GEOMASTER_DB_NAME  │
│ GEOMASTER_DB_USER  │
│ GEOMASTER_DB_PASS  │
└────────────────────┘
```

---

## 20. Compatibilidad con MariaDB

Durante el desarrollo se ha utilizado MariaDB.

Para inspeccionar consultas deben utilizarse herramientas como:

```sql
EXPLAIN
SELECT ...
```

Hay que evitar copiar al cliente SQL los prompts interactivos de MariaDB.

Incorrecto:

```text
SELECT DISTINCT state
    ->     -> FROM geomaster.postal_codes
    ->     -> WHERE country_code = 'ES'
```

Correcto:

```sql
SELECT DISTINCT state
FROM geomaster.postal_codes
WHERE country_code = 'ES'
ORDER BY state;
```

Los caracteres:

```text
->
```

son el prompt de continuación del cliente de MariaDB y no forman parte del SQL.

---

## 21. Convenciones de datos

### Código de país

```text
ISO 3166-1 alpha-2
CHAR(2)
mayúsculas
```

### Código de subdivisión

Guardar el código propio de la subdivisión sin repetir el prefijo del país cuando ese sea el criterio adoptado por el catálogo.

Ejemplo:

```text
AD-02 -> 02
```

### Nombres

Mantener el nombre canónico definido por la fuente seleccionada.

No normalizar nombres oficiales de manera destructiva solo para simplificar búsquedas.

### Estado activo

Siempre que exista un campo como:

```text
is_active
```

es preferible desactivar un elemento antes que borrarlo si puede seguir siendo necesario para datos históricos.

---

## 22. Seguridad

Las credenciales de base de datos:

- no deben almacenarse en el repositorio;
- no deben incluirse en `geomaster.sql`;
- no deben aparecer en logs;
- no deben incluirse en excepciones personalizadas;
- deben inyectarse mediante entorno o mecanismo equivalente.

No versionar archivos que contengan secretos.

Ejemplo de valores que nunca deben subirse:

```text
GEOMASTER_DB_PASS=contraseña-real
```

---

## 23. Política de cambios de esquema

Para modificar el esquema:

1. inspeccionar el esquema actual;
2. comparar contra el esquema deseado;
3. preparar `ALTER TABLE`;
4. comprobar duplicados antes de añadir restricciones `UNIQUE`;
5. comprobar valores huérfanos antes de añadir claves foráneas;
6. realizar copia de seguridad;
7. aplicar el cambio;
8. ejecutar `EXPLAIN` sobre consultas críticas;
9. ejecutar `composer test`;
10. ejecutar `composer test:db`;
11. ejecutar PHPStan nivel 10.

No debe asumirse que un `ALTER` es seguro únicamente porque sea sintácticamente válido.

---

## 24. Criterio para nuevos países

Al incorporar un país nuevo:

1. confirmar ISO 3166-1;
2. determinar la subdivisión administrativa relevante;
3. localizar su codificación oficial;
4. decidir la gran área utilizada por GeoMaster;
5. localizar la fuente postal oficial;
6. cargar los datos;
7. conservar fuente y fecha;
8. marcar el estado de verificación;
9. comprobar duplicados;
10. ejecutar los tests de catálogo;
11. ejecutar los tests de geografía canónica;
12. comprobar consultas postales reales.

Si existe conflicto entre una fuente histórica y una oficial actual, debe conservarse trazabilidad suficiente para explicar la decisión.

---

## 25. Checklist de una nueva subdivisión

Antes de darla por válida:

```text
[ ] country_code correcto
[ ] subdivision_code correcto
[ ] nombre oficial
[ ] tipo administrativo correcto
[ ] gran área asignada
[ ] código de gran área correcto
[ ] fuente registrada
[ ] URL registrada
[ ] fecha de verificación
[ ] estado de verificación
[ ] ausencia de duplicados
[ ] catálogo actualizado
[ ] tests actualizados
[ ] test de base de datos correcto
```

---

## 26. Checklist de release

```text
[ ] No se utilizan variables DB_* dentro de GeoMaster
[ ] GEOMASTER_DB_* funciona de forma independiente
[ ] php -l sin errores
[ ] PHPStan nivel 10 sin errores
[ ] composer test correcto
[ ] composer test:db correcto
[ ] esquema SQL actualizado
[ ] índices revisados
[ ] datos nuevos con fuente
[ ] datos nuevos con fecha de verificación
[ ] integración con THSet comprobada
[ ] no hay credenciales en el repositorio
```

---

## 27. Principios de mantenimiento

### No inventar geografía

Una similitud de nombres no demuestra que dos divisiones administrativas sean equivalentes.

### Mantener trazabilidad

Todo dato introducido manualmente debe poder justificarse.

### Evitar lógica geográfica dispersa

La interpretación de divisiones territoriales debe residir en GeoMaster, no repetirse en cada aplicación.

### Mantener compatibilidad de integración

Los cambios internos no deben contaminar la configuración de la aplicación anfitriona.

### Optimizar después de medir

Los índices deben responder a consultas reales y verificarse mediante `EXPLAIN`.

---

## 28. Diagnóstico rápido

### Error de conexión

```text
Access denied for user ''@'localhost'
```

Revisar:

```text
GEOMASTER_DB_HOST
GEOMASTER_DB_NAME
GEOMASTER_DB_USER
GEOMASTER_DB_PASS
```

---

### GeoMaster conecta a la base de datos equivocada

Buscar regresiones:

```bash
grep -R "DB_HOST\|DB_NAME\|DB_USER\|DB_PASS" src
```

La clase de conexión debe usar:

```text
GEOMASTER_DB_*
```

---

### Código postal devuelve geografía incorrecta

Comprobar:

1. registro de `postal_codes`;
2. `subdivision_id`;
3. subdivisión asociada;
4. `large_area_id`;
5. catálogo del país;
6. fuente y fecha de los datos.

---

### Consulta lenta

Ejecutar:

```sql
EXPLAIN
SELECT ...;
```

Revisar:

```text
type
possible_keys
key
rows
Extra
```

No crear índices redundantes sin comparar primero con los existentes.

---

## 29. Documentación que manda sobre este archivo

Este documento describe el estado confirmado del proyecto, pero el código y el esquema instalados son la referencia definitiva para:

- firmas exactas de métodos;
- namespace de clases no citadas aquí;
- esquema completo de todas las tablas;
- dependencias de Composer;
- versiones mínimas de PHP;
- scripts exactos definidos en `composer.json`.

Cuando exista discrepancia entre este documento y el repositorio, debe investigarse antes de modificar el código: puede tratarse de una regresión o de documentación desactualizada.

---

## 30. Resumen de arquitectura

```text
                    ┌───────────────────────┐
                    │      Aplicación       │
                    │       THSet           │
                    └───────────┬───────────┘
                                │
                                │ API PHP
                                ▼
                    ┌───────────────────────┐
                    │      GeoMaster        │
                    │                       │
                    │ Catalogs              │
                    │ Entities              │
                    │ Repositories          │
                    │ GeoMasterConnection   │
                    └───────────┬───────────┘
                                │
                                │ PDO
                                ▼
          ┌─────────────────────────────────────────┐
          │             MariaDB / GeoMaster         │
          │                                         │
          │ grandes_areas                           │
          │ subdivisiones                           │
          │ postal_codes                            │
          │ demás catálogos                         │
          └─────────────────────────────────────────┘
```

GeoMaster debe seguir siendo una biblioteca geográfica independiente, con sus propios datos y configuración, consumible desde THSet u otras aplicaciones sin acoplamiento a la base de datos de estas.

---

## 31. Regla principal del proyecto

> **Si no sabemos un dato geográfico, no lo inventamos: se verifica en una fuente adecuada antes de incorporarlo a GeoMaster.**
