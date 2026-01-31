<?php

namespace App\Services;

use App\Models\ActivityLog;

/**
 * Service d'audit
 * Fournit des méthodes pour journaliser les activités des utilisateurs
 */
class AuditService
{
    /**
     * Journalise une connexion utilisateur
     *
     * @param int $userId
     * @param string $email
     * @return void
     */
    public static function logLogin(int $userId, string $email): void
    {
        ActivityLog::log(
            $userId,
            'login',
            'auth',
            "Connexion de l'utilisateur avec l'email {$email}",
            null,
            ['user_id' => $userId, 'email' => $email]
        );
    }

    /**
     * Journalise une déconnexion utilisateur
     *
     * @param int $userId
     * @param string $email
     * @return void
     */
    public static function logLogout(int $userId, string $email): void
    {
        ActivityLog::log(
            $userId,
            'logout',
            'auth',
            "Déconnexion de l'utilisateur avec l'email {$email}",
            null,
            ['user_id' => $userId, 'email' => $email]
        );
    }

    /**
     * Journalise une opération sur un produit
     *
     * @param int $userId
     * @param string $action
     * @param int $productId
     * @param string $productName
     * @param array|null $oldValues
     * @param array|null $newValues
     * @return void
     */
    public static function logProductOperation(
        int $userId,
        string $action,
        int $productId,
        string $productName,
        ?array $oldValues = null,
        ?array $newValues = null
    ): void {
        $descriptions = [
            'create' => "Création du produit {$productName}",
            'update' => "Mise à jour du produit {$productName}",
            'delete' => "Suppression du produit {$productName}",
        ];

        ActivityLog::log(
            $userId,
            $action,
            'products',
            $descriptions[$action] ?? "Opération {$action} sur le produit {$productName}",
            $oldValues,
            $newValues
        );
    }

    /**
     * Journalise une opération de vente
     *
     * @param int $userId
     * @param string $action
     * @param int $saleId
     * @param float $amount
     * @param array|null $oldValues
     * @param array|null $newValues
     * @return void
     */
    public static function logSaleOperation(
        int $userId,
        string $action,
        int $saleId,
        float $amount,
        ?array $oldValues = null,
        ?array $newValues = null
    ): void {
        $descriptions = [
            'create' => "Nouvelle vente #{$saleId} d'un montant de {$amount}",
            'update' => "Modification de la vente #{$saleId}",
            'delete' => "Annulation de la vente #{$saleId}",
        ];

        ActivityLog::log(
            $userId,
            $action,
            'sales',
            $descriptions[$action] ?? "Opération {$action} sur la vente #{$saleId}",
            $oldValues,
            $newValues
        );
    }

    /**
     * Journalise une opération d'inventaire
     *
     * @param int $userId
     * @param string $action
     * @param string $description
     * @param array|null $oldValues
     * @param array|null $newValues
     * @return void
     */
    public static function logInventoryOperation(
        int $userId,
        string $action,
        string $description,
        ?array $oldValues = null,
        ?array $newValues = null
    ): void {
        ActivityLog::log(
            $userId,
            $action,
            'inventory',
            $description,
            $oldValues,
            $newValues
        );
    }

    /**
     * Journalise une action générique
     *
     * @param int $userId
     * @param string $action
     * @param string $module
     * @param string $description
     * @param array|null $oldValues
     * @param array|null $newValues
     * @return void
     */
    public static function logAction(
        int $userId,
        string $action,
        string $module,
        string $description,
        ?array $oldValues = null,
        ?array $newValues = null
    ): void {
        ActivityLog::log(
            $userId,
            $action,
            $module,
            $description,
            $oldValues,
            $newValues
        );
    }
} 