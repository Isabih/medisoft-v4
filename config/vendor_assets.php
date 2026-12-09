<?php
/**
 * config/vendor_assets.php - the third-party libraries Medisoft pages use, served from this server (8 Dec 2026).
 *
 * Pages loaded Bootstrap, jQuery, SweetAlert2 and Tom Select from internet CDNs (cdn.jsdelivr.net, code.jquery.com).
 * A computer opening Medisoft over the facility network then waited on the internet before the page could work, and
 * with a slow or cut connection the page sometimes did not open at all. The same versions are kept in assets/vendor/
 * and every page asks this helper for the address, so it is right whatever folder the page is in:
 *
 *     <script src="<?= ms_vendor('jquery') ?>"></script>
 *
 * The address carries the version (?v=...), so browsers keep the file (see the "static cache" block of .htaccess).
 * To update a library: put the new file in assets/vendor/<name>/<version>/ and change its line below.
 */
require_once __DIR__ . '/app_paths.php';

if (!function_exists('ms_vendor')) {
    function ms_vendor(string $name): string
    {
        static $files = [
            'bootstrap-js'   => ['bootstrap/5.3.3/bootstrap.bundle.min.js', '5.3.3'],
            'jquery'         => ['jquery/3.6.0/jquery.min.js', '3.6.0'],
            'sweetalert2'    => ['sweetalert2/11.26.26/sweetalert2.all.min.js', '11.26.26'],
            'tom-select-css' => ['tom-select/2.7.0/tom-select.css', '2.7.0'],
        ];
        if (!isset($files[$name])) return '';
        [$path, $ver] = $files[$name];
        $base = function_exists('app_href') ? app_href('') : '/';
        return htmlspecialchars($base . 'assets/vendor/' . $path . '?v=' . $ver, ENT_QUOTES);
    }
}
