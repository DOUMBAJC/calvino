<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\User;

/**
 * Service de notification
 * Ce service centralise l'envoi de notifications aux utilisateurs
 */
class NotificationService
{
    /**
     * Modèle de notification
     *
     * @var Notification
     */
    protected Notification $notificationModel;

    /**
     * Constructeur
     */
    public function __construct()
    {
        $this->notificationModel = new Notification();
    }

    /**
     * Envoie une notification à un utilisateur
     *
     * @param int|User $user Utilisateur destinataire (ID ou instance)
     * @param string $title Titre de la notification
     * @param string $message Contenu de la notification
     * @param string $type Type de notification (info, warning, error, success)
     * @param array|null $data Données supplémentaires (optionnel)
     * @return int|bool ID de la notification créée ou false en cas d'échec
     */
    public function send($user, string $title, string $message, string $type = 'info', ?array $data = null)
    {
        $userId = ($user instanceof User) ? $user->id : $user;
        
        return $this->notificationModel->createNotification(
            $userId,
            $title,
            $message,
            $type,
            $data
        );
    }

    /**
     * Envoie une notification à plusieurs utilisateurs
     *
     * @param array $users Liste d'utilisateurs (IDs ou instances)
     * @param string $title Titre de la notification
     * @param string $message Contenu de la notification
     * @param string $type Type de notification (info, warning, error, success)
     * @param array|null $data Données supplémentaires (optionnel)
     * @return array IDs des notifications créées
     */
    public function sendToMany(array $users, string $title, string $message, string $type = 'info', ?array $data = null): array
    {
        $notificationIds = [];
        
        foreach ($users as $user) {
            $notificationId = $this->send($user, $title, $message, $type, $data);
            if ($notificationId) {
                $notificationIds[] = $notificationId;
            }
        }
        
        return $notificationIds;
    }

    /**
     * Envoie une notification à tous les administrateurs
     *
     * @param string $title Titre de la notification
     * @param string $message Contenu de la notification
     * @param string $type Type de notification (info, warning, error, success)
     * @param array|null $data Données supplémentaires (optionnel)
     * @return array IDs des notifications créées
     */
    public function notifyAdmins(string $title, string $message, string $type = 'info', ?array $data = null): array
    {
        // Récupérer tous les utilisateurs qui sont des administrateurs
        $userModel = new User();
        $admins = $userModel->findAdmins();
        
        // Envoyer la notification à tous les administrateurs
        return $this->sendToMany($admins, $title, $message, $type, $data);
    }

    /**
     * Envoie une notification concernant le stock bas d'un produit
     *
     * @param int $productId ID du produit
     * @param string $productName Nom du produit
     * @param int $currentStock Niveau de stock actuel
     * @return array IDs des notifications créées
     */
    public function notifyLowStock(int $productId, string $productName, int $currentStock): array
    {
        $title = 'Alerte stock bas';
        $message = "Le produit '{$productName}' n'a plus que {$currentStock} unités en stock.";
        $data = [
            'product_id' => $productId,
            'current_stock' => $currentStock
        ];
        
        return $this->notifyAdmins($title, $message, 'warning', $data);
    }

    /**
     * Envoie une notification concernant une vente
     *
     * @param int $saleId ID de la vente
     * @param float $total Montant total de la vente
     * @param int $userId ID de l'utilisateur qui a effectué la vente
     * @return int|bool ID de la notification créée ou false en cas d'échec
     */
    public function notifySale(int $saleId, float $total, int $userId)
    {
        $title = 'Nouvelle vente enregistrée';
        $message = "Vente #{$saleId} d'un montant de {$total} FCFA a été enregistrée avec succès.";
        $data = [
            'sale_id' => $saleId,
            'total' => $total
        ];
        
        return $this->send($userId, $title, $message, 'success', $data);
    }

    /**
     * Envoie une notification système à un utilisateur
     *
     * @param int|User $user Utilisateur destinataire (ID ou instance)
     * @param string $message Contenu de la notification
     * @param array|null $data Données supplémentaires (optionnel)
     * @return int|bool ID de la notification créée ou false en cas d'échec
     */
    public function sendSystemNotification($user, string $message, ?array $data = null)
    {
        return $this->send($user, 'Notification système', $message, 'info', $data);
    }
} 