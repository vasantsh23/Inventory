<?php
/**
 * templates/search/verdant_cond/view_results.php — "Verdant-cond" layout: the
 * same page as Verdant (templates/search/verdant/view_results.php), so fixes to
 * Verdant's view results page apply here too. Only Diamond Search differs.
 */
declare(strict_types=1);
if (!function_exists('search_template_view')) { http_response_code(404); exit; } // only via modules/user/*.php
require __DIR__ . '/../verdant/view_results.php';
