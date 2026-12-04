<?php

/**
 * -------------------------------------------------------------------------
 * glpimod - GLPI Mod (based on "UI Branding plugin for GLPI" by i-Vertix)
 * -------------------------------------------------------------------------
 *
 * LICENSE
 *
 * This file is part of glpimod, a derivative work of "UI Branding plugin for GLPI".
 *
 * "UI Branding plugin for GLPI" is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 *
 * "UI Branding plugin for GLPI" is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with "UI Branding plugin for GLPI". If not, see <http://www.gnu.org/licenses/>.
 * -------------------------------------------------------------------------
 * @copyright Copyright (C) 2025-2026 by i-Vertix/PGUM (original plugin).
 * @copyright Copyright (C) 2026 by Ramiro España (glpimod modifications).
 * @license   GPLv3 https://www.gnu.org/licenses/gpl-3.0.html
 * @link      https://github.com/respanat/glpimod
 * @link      https://github.com/i-Vertix/glpi-modifications (original)
 * -------------------------------------------------------------------------
 */

/*
 * Serves the custom logos and favicon (since 1.8.0).
 *
 * glpimod no longer copies them over GLPI files (public/pics): every GLPI update put the originals back and
 * the GLPI code must not be writable by the web server. Instead, css/glpimod_logos.css points the GLPI logo
 * CSS variables here and glpimod_favicon.js swaps the favicon link.
 *
 * Public on purpose (also used by the login page): it only serves the logo/favicon files, nothing else.
 * ?r=logo_s|logo_m|logo_l|favicon  &v=black|grey|white (colour variant, falls back to the main logo)
 */

use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;

use GlpiPlugin\Glpimod\BrandManager;

$resource = (string) ($_GET['r'] ?? '');
$variant = (string) ($_GET['v'] ?? '');

$file = BrandManager::getBrandFile($resource, $variant);
if ($file === null || !file_exists($file)) {
    return new Response('Not found', 404);
}

$response = new BinaryFileResponse($file);
$response->headers->set('Content-Type', $resource === 'favicon' ? 'image/x-icon' : 'image/png');

// The URL never changes when a new logo is uploaded: the browser revalidates every time (cheap 304 via ETag)
$response->setPublic();
$response->headers->addCacheControlDirective('no-cache');
$response->setEtag(md5_file($file));
$response->setAutoLastModified();
$response->setContentDisposition(ResponseHeaderBag::DISPOSITION_INLINE);
$response->isNotModified(Request::createFromGlobals());

return $response;
