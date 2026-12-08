<?php
declare(strict_types=1);

/**
 * Accept only local absolute paths. In particular, reject protocol-relative
 * URLs (//host/path), which browsers interpret as external redirects.
 */
function form_valid_return_to(string $path): bool {
    return str_starts_with($path, '/') &&
        !str_starts_with($path, '//') &&
        (bool)preg_match('~^/[A-Za-z0-9/_-]*(?:\?[A-Za-z0-9=&._%-]*)?$~D', $path);
}
