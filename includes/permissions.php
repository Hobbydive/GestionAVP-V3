<?php
declare(strict_types=1);

/**
 * Gestion AVP - Système central de permissions
 * Profils fixes : ADMIN, GESTION, USER
 */

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

/**
 * Vérifie que l'utilisateur est connecté.
 */
function avp_is_authenticated(): bool
{
    return !empty($_SESSION['user_id']);
}

/**
 * Retourne le rôle de l'utilisateur connecté.
 */
function avp_get_role(): string
{
    $rolesAutorises = ['ADMIN', 'GESTION', 'USER'];

    $role = $_SESSION['user_role'] ?? 'USER';

    return in_array($role, $rolesAutorises, true)
        ? $role
        : 'USER';
}

/**
 * Vérifie si l'utilisateur possède un des rôles demandés.
 */
function avp_has_role(string|array $roles): bool
{
    if (!avp_is_authenticated()) {
        return false;
    }

    $roles = (array)$roles;

    return in_array(avp_get_role(), $roles, true);
}

/**
 * Bloque l'accès si l'utilisateur n'est pas connecté.
 */
function avp_require_authentication(): void
{
    if (!avp_is_authenticated()) {
        header('Location: /login.php');
        exit;
    }
}

/**
 * Bloque l'accès si le rôle n'est pas autorisé.
 */
function avp_require_role(string|array $roles): void
{
    avp_require_authentication();

    if (!avp_has_role($roles)) {
        http_response_code(403);

        exit('Accès refusé.');
    }
}