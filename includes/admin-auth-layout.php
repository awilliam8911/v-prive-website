<?php
declare(strict_types=1);

/**
 * Consistent brand identity for unauthenticated administrator flows.
 * This deliberately has no dashboard navigation or signed-in user controls.
 */
function velora_admin_render_auth_brand(string $context = 'Secure administration'): void
{
    $context = trim($context);
    if ($context === '') {
        $context = 'Secure administration';
    }
    $escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

    echo '<a class="admin-brand admin-auth-brand" href="/" aria-label="Velora Privé public website">';
    echo '<span class="admin-brand-mark" aria-hidden="true">V</span>';
    echo '<span><strong>Velora Privé</strong><small>' . $escape($context) . '</small></span></a>';
}
