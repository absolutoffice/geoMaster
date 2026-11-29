<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/environment.php';

use GeoMaster\Repository\BankRepository;
use GeoMaster\Repository\ContinentRepository;
use GeoMaster\Repository\CountryRepository;
use GeoMaster\Repository\CurrencyRepository;
use GeoMaster\Repository\LanguageRepository;
use GeoMaster\Repository\PostalCodeRepository;

$error = null;
$country = null;

$languages = [];
$currencies = [];
$continents = [];
$postalCodes = [];

$postalCodesByNeighborhood = [];
$postalCodesByCity = [];
$postalCodesByState = [];

$countries = [];

$bankByCode = null;
$bankById = null;
$bankCodesByBank = [];
$bankByBic = null;
$banksByCountry = [];
$bankCodesByCountry = [];
$banksSearch = [];
$bankCodeExists = false;
$bankCodeDoesNotExist = false;
$bankCompleteByCode = null;

try {
    $countryRepo = new CountryRepository();
    $languageRepo = new LanguageRepository();
    $currencyRepo = new CurrencyRepository();
    $continentRepo = new ContinentRepository();
    $postalCodeRepo = new PostalCodeRepository();
    $bankRepo = new BankRepository();

    $country = $countryRepo->findById('ES');

    $languages = $languageRepo->findAll(10, 0);
    $currencies = $currencyRepo->findAll(10, 0);
    $continents = $continentRepo->findAll(10, 0);

    $postalCodes = $postalCodeRepo->findByCountryCode(
        'PT',
        10,
        0
    );

    $countries = $countryRepo->findAll();

    $postalCodesByNeighborhood = $postalCodeRepo->findByNeighborhood(
        'PT',
        'Cedofeita',
        10,
        0
    );

    $postalCodesByCity = $postalCodeRepo->findByCity(
        'PT',
        'Porto',
        10,
        0
    );

    $postalCodesByState = $postalCodeRepo->findByState(
        'PT',
        'Porto',
        10,
        0
    );

    /*
     * BankRepository tests.
     */
    $bankByCode = $bankRepo->getBancoByCodigo(
        'ES',
        '0030'
    );

    $bankById = $bankByCode !== null
        ? $bankRepo->getBancoById($bankByCode->id)
        : null;

    $bankCodesByBank = $bankByCode !== null
        ? $bankRepo->getCodigosByBanco($bankByCode->id)
        : [];

    $bankByBic = $bankRepo->getBancoByBic(
        'BSCHESMMXXX'
    );

    $banksByCountry = $bankRepo->getBancosByCountry(
        'ES',
        10,
        0
    );

    $bankCodesByCountry = $bankRepo->getCodigosByCountry(
        'ES',
        20,
        0
    );

    $banksSearch = $bankRepo->searchBancos(
        'ES',
        'Santander',
        20,
        0
    );

    $bankCodeExists = $bankRepo->existsCodigo(
        'ES',
        '0030'
    );

    $bankCodeDoesNotExist = $bankRepo->existsCodigo(
        'ES',
        '9999'
    );

    $bankCompleteByCode = $bankRepo->getBancoCompletoByCodigo(
        'ES',
        '0030'
    );
} catch (\Throwable $e) {
    $error = $e->getMessage();
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>GeoMaster - Pruebas</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 30px;
            line-height: 1.5;
            color: #222;
            background: #fff;
        }

        h1,
        h2 {
            color: #1f3b5b;
        }

        h1 {
            margin-bottom: 10px;
        }

        .box {
            border: 1px solid #ccc;
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 6px;
            background: #fafafa;
            scroll-margin-top: 20px;
        }

        pre {
            background: #f4f4f4;
            padding: 12px;
            overflow-x: auto;
            border-radius: 4px;
        }

        code {
            background: #f1f1f1;
            padding: 2px 5px;
            border-radius: 3px;
        }

        .error {
            color: #a40000;
            font-weight: bold;
        }

        .test-grid {
            display: grid;
            grid-template-columns: 220px 1fr;
            gap: 10px 16px;
            max-width: 900px;
            align-items: center;
        }

        .inline-fields {
            display: flex;
            gap: 10px;
        }

        .inline-fields input {
            flex: 1;
        }

        input,
        select,
        button {
            box-sizing: border-box;
            padding: 8px 10px;
            border: 1px solid #bbb;
            border-radius: 4px;
            font: inherit;
        }

        input,
        select {
            background: #fff;
        }

        input[readonly] {
            background: #f4f4f4;
        }

        button {
            cursor: pointer;
            background: #1f3b5b;
            color: #fff;
            border-color: #1f3b5b;
        }

        button:hover {
            background: #294d74;
        }

        button:disabled {
            cursor: default;
            opacity: 0.6;
        }

        .test-status {
            min-height: 24px;
            font-weight: bold;
            color: #1f3b5b;
        }

        /*
         * Índice de pruebas.
         */
        .test-index {
            margin: 0;
            padding: 0;
            list-style: none;
            display: grid;
            grid-template-columns:
                repeat(
                    auto-fit,
                    minmax(320px, 1fr)
                );
            gap: 10px;
        }

        .test-index li {
            margin: 0;
        }

        .test-index a {
            display: block;
            padding: 10px 14px;
            border: 1px solid #d6d6d6;
            border-radius: 5px;
            background: #fff;
            color: #1f3b5b;
            text-decoration: none;
            transition:
                background-color 0.15s ease,
                border-color 0.15s ease,
                transform 0.15s ease;
        }

        .test-index a:hover {
            background: #f4f4f4;
            border-color: #aaa;
            transform: translateY(-1px);
        }

        .test-index-number {
            display: inline-block;
            min-width: 82px;
            font-weight: bold;
        }

        @media (max-width: 700px) {
            body {
                margin: 15px;
            }

            .test-grid {
                grid-template-columns: 1fr;
            }

            .test-index {
                grid-template-columns: 1fr;
            }

            .inline-fields {
                flex-direction: column;
            }
        }
    </style>
</head>

<body>

<h1>GeoMaster</h1>

<p>
    Entorno simple de prueba para validar la conexión PDO,
    el autoload de Composer y los repositorios y servicios
    de acceso a la base de datos GeoMaster.
</p>

<div class="box">
    <h2>Qué hace este proyecto</h2>

    <p>
        Este proyecto organiza el acceso a la base de datos
        GeoMaster usando:
    </p>

    <ul>
        <li>
            <strong>GeoMasterConnection</strong>:
            conexión central PDO.
        </li>

        <li>
            <strong>Entidades</strong>:
            representan tablas y datos como
            <code>Country</code>,
            <code>Language</code>,
            <code>Currency</code>,
            <code>PostalCode</code>, etc.
        </li>

        <li>
            <strong>Repositorios</strong>:
            encapsulan las consultas SQL de cada entidad.
        </li>

        <li>
            <strong>Servicios</strong>:
            coordinan reglas de negocio como la búsqueda
            de códigos postales según el país.
        </li>
    </ul>
</div>

<?php if ($error !== null): ?>

    <div class="box">
        <h2>Error</h2>

        <p class="error">
            <?= htmlspecialchars(
                $error,
                ENT_QUOTES,
                'UTF-8'
            ) ?>
        </p>
    </div>

<?php else: ?>

    <!-- ========================================================= -->
    <!-- ÍNDICE DE PRUEBAS                                         -->
    <!-- ========================================================= -->

    <div class="box">
        <h2>Índice de pruebas</h2>

        <p>
            Selecciona una prueba para desplazarte directamente
            a su apartado.
        </p>

        <ul class="test-index">

            <li>
                <a href="#prueba-1">
                    <span class="test-index-number">
                        Prueba 1
                    </span>
                    CountryRepository::findById('ES')
                </a>
            </li>

            <li>
                <a href="#prueba-2">
                    <span class="test-index-number">
                        Prueba 2
                    </span>
                    LanguageRepository::findAll()
                </a>
            </li>

            <li>
                <a href="#prueba-3">
                    <span class="test-index-number">
                        Prueba 3
                    </span>
                    CurrencyRepository::findAll()
                </a>
            </li>

            <li>
                <a href="#prueba-4">
                    <span class="test-index-number">
                        Prueba 4
                    </span>
                    ContinentRepository::findAll()
                </a>
            </li>

            <li>
                <a href="#prueba-5">
                    <span class="test-index-number">
                        Prueba 5
                    </span>
                    PostalCodeRepository::findByCountryCode()
                </a>
            </li>

            <li>
                <a href="#prueba-6">
                    <span class="test-index-number">
                        Prueba 6
                    </span>
                    PostalCodeRepository::findByNeighborhood()
                </a>
            </li>

            <li>
                <a href="#prueba-7">
                    <span class="test-index-number">
                        Prueba 7
                    </span>
                    PostalCodeRepository::findByCity()
                </a>
            </li>

            <li>
                <a href="#prueba-8">
                    <span class="test-index-number">
                        Prueba 8
                    </span>
                    PostalCodeRepository::findByState()
                </a>
            </li>

            <li>
                <a href="#prueba-9">
                    <span class="test-index-number">
                        Prueba 9
                    </span>
                    Búsqueda postal completa
                </a>
            </li>

            <li>
                <a href="#prueba-9a">
                    <span class="test-index-number">
                        Prueba 9A
                    </span>
                    Búsqueda postal optimizada
                </a>
            </li>

            <li>
                <a href="#prueba-10">
                    <span class="test-index-number">
                        Prueba 10
                    </span>
                    BankRepository::getBancoByCodigo()
                </a>
            </li>

            <li>
                <a href="#prueba-11">
                    <span class="test-index-number">
                        Prueba 11
                    </span>
                    BankRepository::getBancoById()
                </a>
            </li>

            <li>
                <a href="#prueba-12">
                    <span class="test-index-number">
                        Prueba 12
                    </span>
                    BankRepository::getCodigosByBanco()
                </a>
            </li>

            <li>
                <a href="#prueba-13">
                    <span class="test-index-number">
                        Prueba 13
                    </span>
                    BankRepository::getBancoByBic()
                </a>
            </li>

            <li>
                <a href="#prueba-14">
                    <span class="test-index-number">
                        Prueba 14
                    </span>
                    BankRepository::getBancosByCountry()
                </a>
            </li>

            <li>
                <a href="#prueba-15">
                    <span class="test-index-number">
                        Prueba 15
                    </span>
                    BankRepository::getCodigosByCountry()
                </a>
            </li>

            <li>
                <a href="#prueba-16">
                    <span class="test-index-number">
                        Prueba 16
                    </span>
                    BankRepository::searchBancos()
                </a>
            </li>

            <li>
                <a href="#prueba-17">
                    <span class="test-index-number">
                        Prueba 17
                    </span>
                    BankRepository::existsCodigo()
                </a>
            </li>

            <li>
                <a href="#prueba-18">
                    <span class="test-index-number">
                        Prueba 18
                    </span>
                    BankRepository::getBancoCompletoByCodigo()
                </a>
            </li>

        </ul>
    </div>

    <!-- ========================================================= -->
    <!-- PRUEBA 1                                                  -->
    <!-- ========================================================= -->

    <div class="box" id="prueba-1">
        <h2>
            Prueba 1:
            CountryRepository::findById('ES')
        </h2>

        <pre><?php var_dump($country); ?></pre>
    </div>

    <!-- ========================================================= -->
    <!-- PRUEBA 2                                                  -->
    <!-- ========================================================= -->

    <div class="box" id="prueba-2">
        <h2>
            Prueba 2:
            LanguageRepository::findAll(10, 0)
        </h2>

        <pre><?php var_dump($languages); ?></pre>
    </div>

    <!-- ========================================================= -->
    <!-- PRUEBA 3                                                  -->
    <!-- ========================================================= -->

    <div class="box" id="prueba-3">
        <h2>
            Prueba 3:
            CurrencyRepository::findAll(10, 0)
        </h2>

        <pre><?php var_dump($currencies); ?></pre>
    </div>

    <!-- ========================================================= -->
    <!-- PRUEBA 4                                                  -->
    <!-- ========================================================= -->

    <div class="box" id="prueba-4">
        <h2>
            Prueba 4:
            ContinentRepository::findAll(10, 0)
        </h2>

        <pre><?php var_dump($continents); ?></pre>
    </div>

    <!-- ========================================================= -->
    <!-- PRUEBA 5                                                  -->
    <!-- ========================================================= -->

    <div class="box" id="prueba-5">
        <h2>
            Prueba 5:
            PostalCodeRepository::findByCountryCode(
            'PT',
            10,
            0
            )
        </h2>

        <p>
            Total encontrados:
            <strong><?= count($postalCodes) ?></strong>
        </p>

        <?php if ($postalCodes === []): ?>

            <p>
                No se encontraron códigos postales.
            </p>

        <?php else: ?>

            <pre><?php var_dump($postalCodes); ?></pre>

        <?php endif; ?>
    </div>

    <!-- ========================================================= -->
    <!-- PRUEBA 6                                                  -->
    <!-- ========================================================= -->

    <div class="box" id="prueba-6">
        <h2>
            Prueba 6:
            PostalCodeRepository::findByNeighborhood(
            'PT',
            'Cedofeita',
            10,
            0
            )
        </h2>

        <p>
            Total encontrados:
            <strong>
                <?= count($postalCodesByNeighborhood) ?>
            </strong>
        </p>

        <?php if ($postalCodesByNeighborhood === []): ?>

            <p>
                No se encontraron códigos postales.
            </p>

        <?php else: ?>

            <pre><?php var_dump($postalCodesByNeighborhood); ?></pre>

        <?php endif; ?>
    </div>

    <!-- ========================================================= -->
    <!-- PRUEBA 7                                                  -->
    <!-- ========================================================= -->

    <div class="box" id="prueba-7">
        <h2>
            Prueba 7:
            PostalCodeRepository::findByCity(
            'PT',
            'Porto',
            10,
            0
            )
        </h2>

        <p>
            Total encontrados:
            <strong>
                <?= count($postalCodesByCity) ?>
            </strong>
        </p>

        <?php if ($postalCodesByCity === []): ?>

            <p>
                No se encontraron códigos postales.
            </p>

        <?php else: ?>

            <pre><?php var_dump($postalCodesByCity); ?></pre>

        <?php endif; ?>
    </div>

    <!-- ========================================================= -->
    <!-- PRUEBA 8                                                  -->
    <!-- ========================================================= -->

    <div class="box" id="prueba-8">
        <h2>
            Prueba 8:
            PostalCodeRepository::findByState(
            'PT',
            'Porto',
            10,
            0
            )
        </h2>

        <p>
            Total encontrados:
            <strong>
                <?= count($postalCodesByState) ?>
            </strong>
        </p>

        <?php if ($postalCodesByState === []): ?>

            <p>
                No se encontraron códigos postales.
            </p>

        <?php else: ?>

            <pre><?php var_dump($postalCodesByState); ?></pre>

        <?php endif; ?>
    </div>

    <!-- ========================================================= -->
    <!-- PRUEBA 9                                                  -->
    <!-- ========================================================= -->

    <div class="box" id="prueba-9">
        <h2>
            Prueba 9:
            Búsqueda por país + código postal con fetch()
        </h2>

        <p>
            Prueba del endpoint postal completo, incluida la
            subdivisión canónica y su Gran Área cuando exista.
        </p>

        <div class="test-grid">

            <label for="test9_country_code">
                <strong>País</strong>
            </label>

            <select id="test9_country_code">

                <?php foreach ($countries as $countryItem): ?>

                    <option
                        value="<?= htmlspecialchars(
                            $countryItem->PaisCod2Alfa,
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>"
                        <?= $countryItem->PaisCod2Alfa === 'PT'
                            ? 'selected'
                            : '' ?>
                    >
                        <?= htmlspecialchars(
                            $countryItem->PaisNombre
                                ?? $countryItem->PaisCod2Alfa,
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>
                    </option>

                <?php endforeach; ?>

            </select>

            <label for="test9_cp">
                <strong>Código Postal</strong>
            </label>

            <div class="inline-fields">

                <input
                    type="text"
                    id="test9_cp"
                    placeholder="Ej. 1200"
                >

                <button
                    type="button"
                    id="test9_search_btn"
                >
                    Buscar
                </button>

            </div>

            <label for="test9_neighborhood">
                <strong>Barrio</strong>
            </label>

            <input
                type="text"
                id="test9_neighborhood"
                readonly
            >

            <label>
                <strong>Ciudad</strong>
            </label>

            <div id="test9_city_container">
                <input
                    type="text"
                    id="test9_city"
                    readonly
                >
            </div>

            <label for="test9_state">
                <strong>Estado</strong>
            </label>

            <input
                type="text"
                id="test9_state"
                readonly
            >

            <label for="test9_subdivision_code">
                <strong>Código Subdivisión</strong>
            </label>

            <input
                type="text"
                id="test9_subdivision_code"
                readonly
            >

            <label for="test9_subdivision_name">
                <strong>Subdivisión</strong>
            </label>

            <input
                type="text"
                id="test9_subdivision_name"
                readonly
            >

            <label for="test9_subdivision_level_type">
                <strong>Tipo Subdivisión</strong>
            </label>

            <input
                type="text"
                id="test9_subdivision_level_type"
                readonly
            >

            <label for="test9_large_area_code">
                <strong>Código Gran Área</strong>
            </label>

            <input
                type="text"
                id="test9_large_area_code"
                readonly
            >

            <label for="test9_large_area_name">
                <strong>Gran Área</strong>
            </label>

            <input
                type="text"
                id="test9_large_area_name"
                readonly
            >

            <label for="test9_large_area_type">
                <strong>Tipo Gran Área</strong>
            </label>

            <input
                type="text"
                id="test9_large_area_type"
                readonly
            >

            <div></div>

            <div
                id="test9_status"
                class="test-status"
            ></div>

        </div>
    </div>

    <!-- ========================================================= -->
    <!-- PRUEBA 9A                                                 -->
    <!-- ========================================================= -->

    <div class="box" id="prueba-9a">
        <h2>
            Prueba 9A:
            Búsqueda postal optimizada
            (DISTINCT Ciudad / Estado)
        </h2>

        <p>
            Utiliza
            <code>PostalCodeService::searchLocations()</code>.
            La consulta devuelve únicamente combinaciones distintas
            de ciudad, estado y datos territoriales canónicos.
        </p>

        <div class="test-grid">

            <label for="test9a_country_code">
                <strong>País</strong>
            </label>

            <select id="test9a_country_code">

                <?php foreach ($countries as $countryItem): ?>

                    <option
                        value="<?= htmlspecialchars(
                            $countryItem->PaisCod2Alfa,
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>"
                        <?= $countryItem->PaisCod2Alfa === 'PT'
                            ? 'selected'
                            : '' ?>
                    >
                        <?= htmlspecialchars(
                            $countryItem->PaisNombre
                                ?? $countryItem->PaisCod2Alfa,
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>
                    </option>

                <?php endforeach; ?>

            </select>

            <label for="test9a_cp">
                <strong>Código Postal</strong>
            </label>

            <div class="inline-fields">

                <input
                    type="text"
                    id="test9a_cp"
                    placeholder="Ej. 1200"
                >

                <button
                    type="button"
                    id="test9a_search_btn"
                >
                    Buscar
                </button>

            </div>

            <label for="test9a_neighborhood">
                <strong>Barrio</strong>
            </label>

            <input
                type="text"
                id="test9a_neighborhood"
                readonly
            >

            <label>
                <strong>Ciudad</strong>
            </label>

            <div id="test9a_city_container">
                <input
                    type="text"
                    id="test9a_city"
                    readonly
                >
            </div>

            <label for="test9a_state">
                <strong>Estado</strong>
            </label>

            <input
                type="text"
                id="test9a_state"
                readonly
            >

            <label for="test9a_subdivision_code">
                <strong>Código Subdivisión</strong>
            </label>

            <input
                type="text"
                id="test9a_subdivision_code"
                readonly
            >

            <label for="test9a_subdivision_name">
                <strong>Subdivisión</strong>
            </label>

            <input
                type="text"
                id="test9a_subdivision_name"
                readonly
            >

            <label for="test9a_subdivision_level_type">
                <strong>Tipo Subdivisión</strong>
            </label>

            <input
                type="text"
                id="test9a_subdivision_level_type"
                readonly
            >

            <label for="test9a_large_area_code">
                <strong>Código Gran Área</strong>
            </label>

            <input
                type="text"
                id="test9a_large_area_code"
                readonly
            >

            <label for="test9a_large_area_name">
                <strong>Gran Área</strong>
            </label>

            <input
                type="text"
                id="test9a_large_area_name"
                readonly
            >

            <label for="test9a_large_area_type">
                <strong>Tipo Gran Área</strong>
            </label>

            <input
                type="text"
                id="test9a_large_area_type"
                readonly
            >

            <div></div>

            <div
                id="test9a_status"
                class="test-status"
            ></div>

        </div>
    </div>

    <!-- ========================================================= -->
    <!-- PRUEBA 10                                                 -->
    <!-- ========================================================= -->

    <div class="box" id="prueba-10">
        <h2>
            Prueba 10:
            BankRepository::getBancoByCodigo('ES', '0030')
        </h2>

        <pre><?php var_dump($bankByCode); ?></pre>
    </div>

    <!-- ========================================================= -->
    <!-- PRUEBA 11                                                 -->
    <!-- ========================================================= -->

    <div class="box" id="prueba-11">
        <h2>
            Prueba 11:
            BankRepository::getBancoById(id de 0030)
        </h2>

        <pre><?php var_dump($bankById); ?></pre>
    </div>

    <!-- ========================================================= -->
    <!-- PRUEBA 12                                                 -->
    <!-- ========================================================= -->

    <div class="box" id="prueba-12">
        <h2>
            Prueba 12:
            BankRepository::getCodigosByBanco(id de 0030)
        </h2>

        <p>
            Total encontrados:
            <strong><?= count($bankCodesByBank) ?></strong>
        </p>

        <pre><?php var_dump($bankCodesByBank); ?></pre>
    </div>

    <!-- ========================================================= -->
    <!-- PRUEBA 13                                                 -->
    <!-- ========================================================= -->

    <div class="box" id="prueba-13">
        <h2>
            Prueba 13:
            BankRepository::getBancoByBic('BSCHESMMXXX')
        </h2>

        <pre><?php var_dump($bankByBic); ?></pre>
    </div>

    <!-- ========================================================= -->
    <!-- PRUEBA 14                                                 -->
    <!-- ========================================================= -->

    <div class="box" id="prueba-14">
        <h2>
            Prueba 14:
            BankRepository::getBancosByCountry('ES', 10, 0)
        </h2>

        <p>
            Total mostrados:
            <strong><?= count($banksByCountry) ?></strong>
        </p>

        <pre><?php var_dump($banksByCountry); ?></pre>
    </div>

    <!-- ========================================================= -->
    <!-- PRUEBA 15                                                 -->
    <!-- ========================================================= -->

    <div class="box" id="prueba-15">
        <h2>
            Prueba 15:
            BankRepository::getCodigosByCountry('ES', 20, 0)
        </h2>

        <p>
            Total mostrados:
            <strong><?= count($bankCodesByCountry) ?></strong>
        </p>

        <pre><?php var_dump($bankCodesByCountry); ?></pre>
    </div>

    <!-- ========================================================= -->
    <!-- PRUEBA 16                                                 -->
    <!-- ========================================================= -->

    <div class="box" id="prueba-16">
        <h2>
            Prueba 16:
            BankRepository::searchBancos('ES', 'Santander')
        </h2>

        <p>
            Equivale a
            <code>nombre LIKE '%Santander%'</code>.
        </p>

        <p>
            Total encontrados:
            <strong><?= count($banksSearch) ?></strong>
        </p>

        <pre><?php var_dump($banksSearch); ?></pre>
    </div>

    <!-- ========================================================= -->
    <!-- PRUEBA 17                                                 -->
    <!-- ========================================================= -->

    <div class="box" id="prueba-17">
        <h2>
            Prueba 17:
            BankRepository::existsCodigo()
        </h2>

        <pre><?php
            var_dump([
                'ES/0030' => $bankCodeExists,
                'ES/9999' => $bankCodeDoesNotExist,
            ]);
        ?></pre>
    </div>

    <!-- ========================================================= -->
    <!-- PRUEBA 18                                                 -->
    <!-- ========================================================= -->

    <div class="box" id="prueba-18">
        <h2>
            Prueba 18:
            BankRepository::getBancoCompletoByCodigo(
            'ES',
            '0030'
            )
        </h2>

        <pre><?php var_dump($bankCompleteByCode); ?></pre>

        <p>
            Contrato BIC:
            si en la base de datos es
            <code>NULL</code>,
            GeoMaster devuelve
            <code>""</code>.
        </p>

        <pre><?php
            var_dump([
                'bic' => $bankCompleteByCode?->bic,
                'es_cadena_vacia' =>
                    $bankCompleteByCode !== null
                    && $bankCompleteByCode->bic === '',
            ]);
        ?></pre>
    </div>

<?php endif; ?>

<!-- ============================================================= -->
<!-- JAVASCRIPT PRUEBA 9                                           -->
<!-- ============================================================= -->

<script>
(function () {
    const countryEl =
        document.getElementById('test9_country_code');

    const cpEl =
        document.getElementById('test9_cp');

    const neighborhoodEl =
        document.getElementById('test9_neighborhood');

    const stateEl =
        document.getElementById('test9_state');

    const subdivisionCodeEl =
        document.getElementById('test9_subdivision_code');

    const subdivisionNameEl =
        document.getElementById('test9_subdivision_name');

    const subdivisionLevelTypeEl =
        document.getElementById('test9_subdivision_level_type');

    const largeAreaCodeEl =
        document.getElementById('test9_large_area_code');

    const largeAreaNameEl =
        document.getElementById('test9_large_area_name');

    const largeAreaTypeEl =
        document.getElementById('test9_large_area_type');

    const cityContainerEl =
        document.getElementById('test9_city_container');

    const searchBtnEl =
        document.getElementById('test9_search_btn');

    const statusEl =
        document.getElementById('test9_status');

    if (
        !countryEl
        || !cpEl
        || !neighborhoodEl
        || !stateEl
        || !subdivisionCodeEl
        || !subdivisionNameEl
        || !subdivisionLevelTypeEl
        || !largeAreaCodeEl
        || !largeAreaNameEl
        || !largeAreaTypeEl
        || !cityContainerEl
        || !searchBtnEl
        || !statusEl
    ) {
        return;
    }

    let currentMatches = [];

    function escapeHtml(value) {
        const div = document.createElement('div');

        div.textContent = value ?? '';

        return div.innerHTML;
    }

    function renderCityInput(value) {
        cityContainerEl.innerHTML =
            '<input'
            + ' type="text"'
            + ' id="test9_city"'
            + ' readonly'
            + ' value="' + escapeHtml(value ?? '') + '"'
            + '>';
    }

    function clearTerritoryFields() {
        subdivisionCodeEl.value = '';
        subdivisionNameEl.value = '';
        subdivisionLevelTypeEl.value = '';
        largeAreaCodeEl.value = '';
        largeAreaNameEl.value = '';
        largeAreaTypeEl.value = '';
    }

    function applyTerritory(match) {
        subdivisionCodeEl.value =
            match.subdivision_code ?? '';

        subdivisionNameEl.value =
            match.subdivision_name ?? '';

        subdivisionLevelTypeEl.value =
            match.subdivision_level_type ?? '';

        largeAreaCodeEl.value =
            match.large_area_code ?? '';

        largeAreaNameEl.value =
            match.large_area_name ?? '';

        largeAreaTypeEl.value =
            match.large_area_type ?? '';
    }

    function clearFields() {
        neighborhoodEl.value = '';
        stateEl.value = '';
        clearTerritoryFields();

        renderCityInput('');
    }

    function clearPostalValues() {
        neighborhoodEl.value = '';
        stateEl.value = '';
        clearTerritoryFields();
    }

    function getRuleHint(data) {
        const parts = [];

        if (
            typeof data.canonical_format === 'string'
            && data.canonical_format !== ''
        ) {
            parts.push(
                'Formato esperado: '
                + data.canonical_format
                + '.'
            );
        }

        if (
            typeof data.example === 'string'
            && data.example !== ''
        ) {
            parts.push(
                'Ejemplo: '
                + data.example
                + '.'
            );
        }

        return parts.length > 0
            ? ' ' + parts.join(' ')
            : '';
    }

    function handleSearchStatus(data) {
        const ruleHint =
            getRuleHint(data);

        if (data.status === 'country_not_available') {
            statusEl.textContent =
                'GeoMaster no dispone de datos postales para este país.'
                + ruleHint;

            return false;
        }

        if (data.status === 'invalid_format') {
            statusEl.textContent =
                'El código postal no tiene un formato válido para el país seleccionado.'
                + ruleHint;

            return false;
        }

        if (data.status === 'not_found') {
            statusEl.textContent =
                'Código postal no encontrado.'
                + ruleHint;

            return false;
        }

        if (data.status !== 'found') {
            statusEl.textContent =
                'Estado de búsqueda desconocido.';

            return false;
        }

        return true;
    }

    function renderCitySelect(matches) {
        let html =
            '<select id="test9_city_select">';

        html +=
            '<option value="">'
            + 'Selecciona Ciudad / Estado'
            + '</option>';

        matches.forEach((match, index) => {
            const city =
                match.city ?? '';

            const state =
                match.state ?? '';

            html +=
                '<option value="' + index + '">'
                + escapeHtml(city)
                + ' / '
                + escapeHtml(state)
                + '</option>';
        });

        html +=
            '<option value="-1">'
            + '(Otro)'
            + '</option>';

        html += '</select>';

        cityContainerEl.innerHTML = html;

        const selectEl =
            document.getElementById(
                'test9_city_select'
            );

        if (!selectEl) {
            return;
        }

        selectEl.addEventListener(
            'change',
            function () {
                const value =
                    this.value;

                clearPostalValues();

                if (value === '') {
                    statusEl.textContent =
                        'Selecciona una Ciudad / Estado.';

                    return;
                }

                if (value === '-1') {
                    statusEl.textContent =
                        'Seleccionado: (Otro)';

                    return;
                }

                const index =
                    parseInt(value, 10);

                const selected =
                    currentMatches[index];

                if (!selected) {
                    return;
                }

                neighborhoodEl.value =
                    selected.neighborhood ?? '';

                stateEl.value =
                    selected.state ?? '';

                applyTerritory(selected);

                statusEl.textContent =
                    'Selección aplicada.';
            }
        );
    }

    async function lookupPostalCode() {
        const countryCode =
            countryEl.value.trim();

        const cp =
            cpEl.value.trim();

        clearFields();

        currentMatches = [];

        statusEl.textContent = '';

        if (
            countryCode === ''
            || cp === ''
        ) {
            return;
        }

        searchBtnEl.disabled = true;

        statusEl.textContent =
            'Buscando...';

        try {
            const url = new URL(
                '../api/postal_code_lookup.php',
                document.baseURI
            );

            url.searchParams.set(
                'country_code',
                countryCode
            );

            url.searchParams.set(
                'cp',
                cp
            );

            const response = await fetch(
                url.toString(),
                {
                    method: 'GET',
                    headers: {
                        'Accept': 'application/json'
                    }
                }
            );

            const data =
                await response.json();

            if (
                !response.ok
                || !data.ok
            ) {
                throw new Error(
                    data.error
                    || 'Error en la búsqueda'
                );
            }

            currentMatches =
                Array.isArray(data.matches)
                    ? data.matches
                    : [];

            if (!handleSearchStatus(data)) {
                return;
            }

            if (currentMatches.length === 0) {
                statusEl.textContent =
                    'Código postal no encontrado.';

                return;
            }

            if (currentMatches.length === 1) {
                const match =
                    currentMatches[0];

                neighborhoodEl.value =
                    match.neighborhood ?? '';

                stateEl.value =
                    match.state ?? '';

                applyTerritory(match);

                renderCityInput(
                    match.city ?? ''
                );

                statusEl.textContent =
                    '1 resultado: campos rellenados.';

                return;
            }

            renderCitySelect(
                currentMatches
            );

            statusEl.textContent =
                currentMatches.length
                + ' coincidencias: '
                + 'selecciona Ciudad / Estado '
                + 'o (Otro).';
        } catch (error) {
            clearFields();

            statusEl.textContent =
                error instanceof Error
                    ? error.message
                    : 'Error inesperado';
        } finally {
            searchBtnEl.disabled = false;
        }
    }

    searchBtnEl.addEventListener(
        'click',
        lookupPostalCode
    );

    cpEl.addEventListener(
        'keydown',
        function (event) {
            if (event.key === 'Enter') {
                event.preventDefault();

                lookupPostalCode();
            }
        }
    );
})();
</script>

<!-- ============================================================= -->
<!-- JAVASCRIPT PRUEBA 9A                                          -->
<!-- ============================================================= -->

<script>
(function () {
    const countryEl =
        document.getElementById('test9a_country_code');

    const cpEl =
        document.getElementById('test9a_cp');

    const neighborhoodEl =
        document.getElementById('test9a_neighborhood');

    const stateEl =
        document.getElementById('test9a_state');

    const subdivisionCodeEl =
        document.getElementById('test9a_subdivision_code');

    const subdivisionNameEl =
        document.getElementById('test9a_subdivision_name');

    const subdivisionLevelTypeEl =
        document.getElementById('test9a_subdivision_level_type');

    const largeAreaCodeEl =
        document.getElementById('test9a_large_area_code');

    const largeAreaNameEl =
        document.getElementById('test9a_large_area_name');

    const largeAreaTypeEl =
        document.getElementById('test9a_large_area_type');

    const cityContainerEl =
        document.getElementById('test9a_city_container');

    const searchBtnEl =
        document.getElementById('test9a_search_btn');

    const statusEl =
        document.getElementById('test9a_status');

    if (
        !countryEl
        || !cpEl
        || !neighborhoodEl
        || !stateEl
        || !subdivisionCodeEl
        || !subdivisionNameEl
        || !subdivisionLevelTypeEl
        || !largeAreaCodeEl
        || !largeAreaNameEl
        || !largeAreaTypeEl
        || !cityContainerEl
        || !searchBtnEl
        || !statusEl
    ) {
        return;
    }

    let currentMatches = [];

    function escapeHtml(value) {
        const div =
            document.createElement('div');

        div.textContent =
            value ?? '';

        return div.innerHTML;
    }

    function renderCityInput(value) {
        cityContainerEl.innerHTML =
            '<input'
            + ' type="text"'
            + ' id="test9a_city"'
            + ' readonly'
            + ' value="' + escapeHtml(value ?? '') + '"'
            + '>';
    }

    function clearTerritoryFields() {
        subdivisionCodeEl.value = '';
        subdivisionNameEl.value = '';
        subdivisionLevelTypeEl.value = '';
        largeAreaCodeEl.value = '';
        largeAreaNameEl.value = '';
        largeAreaTypeEl.value = '';
    }

    function applyTerritory(match) {
        subdivisionCodeEl.value =
            match.subdivision_code ?? '';

        subdivisionNameEl.value =
            match.subdivision_name ?? '';

        subdivisionLevelTypeEl.value =
            match.subdivision_level_type ?? '';

        largeAreaCodeEl.value =
            match.large_area_code ?? '';

        largeAreaNameEl.value =
            match.large_area_name ?? '';

        largeAreaTypeEl.value =
            match.large_area_type ?? '';
    }

    function clearFields() {
        neighborhoodEl.value = '';
        stateEl.value = '';
        clearTerritoryFields();

        renderCityInput('');
    }

    function clearPostalValues() {
        /*
         * Prueba 9A no recupera neighborhood.
         */
        neighborhoodEl.value = '';
        stateEl.value = '';
        clearTerritoryFields();
    }

    function getRuleHint(data) {
        const parts = [];

        if (
            typeof data.canonical_format === 'string'
            && data.canonical_format !== ''
        ) {
            parts.push(
                'Formato esperado: '
                + data.canonical_format
                + '.'
            );
        }

        if (
            typeof data.example === 'string'
            && data.example !== ''
        ) {
            parts.push(
                'Ejemplo: '
                + data.example
                + '.'
            );
        }

        return parts.length > 0
            ? ' ' + parts.join(' ')
            : '';
    }

    function handleSearchStatus(data) {
        const ruleHint =
            getRuleHint(data);

        if (data.status === 'country_not_available') {
            statusEl.textContent =
                'GeoMaster no dispone de datos postales para este país.'
                + ruleHint;

            return false;
        }

        if (data.status === 'invalid_format') {
            statusEl.textContent =
                'El código postal no tiene un formato válido para el país seleccionado.'
                + ruleHint;

            return false;
        }

        if (data.status === 'not_found') {
            statusEl.textContent =
                'Código postal no encontrado.'
                + ruleHint;

            return false;
        }

        if (data.status !== 'found') {
            statusEl.textContent =
                'Estado de búsqueda desconocido.';

            return false;
        }

        return true;
    }

    function renderCitySelect(matches) {
        let html =
            '<select id="test9a_city_select">';

        html +=
            '<option value="">'
            + 'Selecciona Ciudad / Estado'
            + '</option>';

        matches.forEach((match, index) => {
            const city =
                match.city ?? '';

            const state =
                match.state ?? '';

            html +=
                '<option value="' + index + '">'
                + escapeHtml(city)
                + ' / '
                + escapeHtml(state)
                + '</option>';
        });

        html +=
            '<option value="-1">'
            + '(Otro)'
            + '</option>';

        html += '</select>';

        cityContainerEl.innerHTML = html;

        const selectEl =
            document.getElementById(
                'test9a_city_select'
            );

        if (!selectEl) {
            return;
        }

        selectEl.addEventListener(
            'change',
            function () {
                const value =
                    this.value;

                clearPostalValues();

                if (value === '') {
                    statusEl.textContent =
                        'Selecciona una Ciudad / Estado.';

                    return;
                }

                if (value === '-1') {
                    statusEl.textContent =
                        'Seleccionado: (Otro)';

                    return;
                }

                const index =
                    parseInt(value, 10);

                const selected =
                    currentMatches[index];

                if (!selected) {
                    return;
                }

                /*
                 * searchLocations() no recupera barrio.
                 */
                neighborhoodEl.value = '';

                stateEl.value =
                    selected.state ?? '';

                applyTerritory(selected);

                statusEl.textContent =
                    'Selección aplicada.';
            }
        );
    }

    async function lookupPostalLocations() {
        const countryCode =
            countryEl.value.trim();

        const cp =
            cpEl.value.trim();

        clearFields();

        currentMatches = [];

        statusEl.textContent = '';

        if (
            countryCode === ''
            || cp === ''
        ) {
            return;
        }

        searchBtnEl.disabled = true;

        statusEl.textContent =
            'Buscando...';

        try {
            const url = new URL(
                '../api/postal_code_locations_lookup.php',
                document.baseURI
            );

            url.searchParams.set(
                'country_code',
                countryCode
            );

            url.searchParams.set(
                'cp',
                cp
            );

            const response = await fetch(
                url.toString(),
                {
                    method: 'GET',
                    headers: {
                        'Accept': 'application/json'
                    }
                }
            );

            const data =
                await response.json();

            if (
                !response.ok
                || !data.ok
            ) {
                throw new Error(
                    data.error
                    || 'Error en la búsqueda'
                );
            }

            currentMatches =
                Array.isArray(data.matches)
                    ? data.matches
                    : [];

            if (!handleSearchStatus(data)) {
                return;
            }

            if (currentMatches.length === 0) {
                statusEl.textContent =
                    'Código postal no encontrado.';

                return;
            }

            if (currentMatches.length === 1) {
                const match =
                    currentMatches[0];

                /*
                 * La consulta optimizada no recupera barrio.
                 */
                neighborhoodEl.value = '';

                stateEl.value =
                    match.state ?? '';

                applyTerritory(match);

                renderCityInput(
                    match.city ?? ''
                );

                statusEl.textContent =
                    '1 resultado: campos rellenados.';

                return;
            }

            renderCitySelect(
                currentMatches
            );

            statusEl.textContent =
                currentMatches.length
                + ' combinaciones distintas: '
                + 'selecciona Ciudad / Estado '
                + 'o (Otro).';
        } catch (error) {
            clearFields();

            statusEl.textContent =
                error instanceof Error
                    ? error.message
                    : 'Error inesperado';
        } finally {
            searchBtnEl.disabled = false;
        }
    }

    searchBtnEl.addEventListener(
        'click',
        lookupPostalLocations
    );

    cpEl.addEventListener(
        'keydown',
        function (event) {
            if (event.key === 'Enter') {
                event.preventDefault();

                lookupPostalLocations();
            }
        }
    );
})();
</script>

</body>
</html>