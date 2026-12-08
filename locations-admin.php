<?php
declare(strict_types=1);

// The legacy member-area editor wrote to the JSON file directly. Destination
// management now lives in the permission-protected SQL administration module.
header('Location: /admin/locations.php', true, 303);
exit;
