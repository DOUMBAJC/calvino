<?php

namespace App\Models;

use App\Core\Model;

class ActivityLog extends Model
{
    /**
     * Nom de la table associée au modèle
     *
     * @var string
     */
    protected string $table = 'activity_logs';

    /**
     * Les attributs qui peuvent être assignés en masse
     *
     * @var array
     */
    protected array $fillable = [
        'user_id',
        'action',
        'module',
        'description',
        'old_values',
        'new_values',
        'ip_address',
        'user_agent'
    ];

    /**
     * Enregistre une nouvelle activité dans le journal
     *
     * @param int $userId ID de l'utilisateur
     * @param string $action Type d'action (login, logout, create, update, delete)
     * @param string $module Module concerné
     * @param string $description Description de l'action
     * @param array|null $oldValues Anciennes valeurs (pour les mises à jour)
     * @param array|null $newValues Nouvelles valeurs
     * @return ActivityLog
     */
    public static function log(
        int $userId,
        string $action,
        string $module,
        string $description,
        ?array $oldValues = null,
        ?array $newValues = null
    ): ActivityLog {
        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? null;
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? null;
        
        return self::create([
            'user_id' => $userId,
            'action' => $action,
            'module' => $module,
            'description' => $description,
            'old_values' => $oldValues ? json_encode($oldValues) : null,
            'new_values' => $newValues ? json_encode($newValues) : null,
            'ip_address' => $ipAddress,
            'user_agent' => $userAgent
        ]);
    }

    /**
     * Enregistre une activité de connexion
     *
     * @param int $userId ID de l'utilisateur
     * @return ActivityLog
     */
    public static function logLogin(int $userId): ActivityLog
    {
        return self::log(
            $userId,
            'login',
            'auth',
            'Connexion au système'
        );
    }

    /**
     * Enregistre une activité de déconnexion
     *
     * @param int $userId ID de l'utilisateur
     * @return ActivityLog
     */
    public static function logLogout(int $userId): ActivityLog
    {
        return self::log(
            $userId,
            'logout',
            'auth',
            'Déconnexion du système'
        );
    }

    /**
     * Enregistre une activité de création
     *
     * @param int $userId ID de l'utilisateur
     * @param string $module Module concerné
     * @param string $description Description de l'action
     * @param array $newValues Nouvelles valeurs
     * @return ActivityLog
     */
    public static function logCreate(
        int $userId,
        string $module,
        string $description,
        array $newValues
    ): ActivityLog {
        return self::log(
            $userId,
            'create',
            $module,
            $description,
            null,
            $newValues
        );
    }

    /**
     * Enregistre une activité de mise à jour
     *
     * @param int $userId ID de l'utilisateur
     * @param string $module Module concerné
     * @param string $description Description de l'action
     * @param array $oldValues Anciennes valeurs
     * @param array $newValues Nouvelles valeurs
     * @return ActivityLog
     */
    public static function logUpdate(
        int $userId,
        string $module,
        string $description,
        array $oldValues,
        array $newValues
    ): ActivityLog {
        return self::log(
            $userId,
            'update',
            $module,
            $description,
            $oldValues,
            $newValues
        );
    }

    /**
     * Enregistre une activité de suppression
     *
     * @param int $userId ID de l'utilisateur
     * @param string $module Module concerné
     * @param string $description Description de l'action
     * @param array $oldValues Valeurs supprimées
     * @return ActivityLog
     */
    public static function logDelete(
        int $userId,
        string $module,
        string $description,
        array $oldValues
    ): ActivityLog {
        return self::log(
            $userId,
            'delete',
            $module,
            $description,
            $oldValues
        );
    }

    /**
     * Relation avec le modèle User
     *
     * @return \App\Models\User|null
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }
} 