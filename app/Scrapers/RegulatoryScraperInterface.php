<?php

namespace App\Scrapers;

/**
 * Interfaz base para todos los scrapers regulatorios.
 * Cada scraper debe implementar el método fetch()
 * que devuelve un array de datos listos para guardar
 * en la tabla regulation_updates.
 */
interface RegulatoryScraperInterface
{
    /**
     * Realiza el scraping (o llamada a API) de la fuente configurada
     * y devuelve un array de items. Cada item es un array asociativo
     * con las siguientes claves:
     *
     *   - country_id (int)
     *   - source_id (int)
     *   - title (string)
     *   - link_to_source (string)
     *   - language (string)
     *   - [opcional: summary, content, agency_name, regulation_type,
     *                product_keywords, effective_date, impact_level]
     *
     * @return array<int,array<string,mixed>>
     */
    public function fetch(): array;
}
