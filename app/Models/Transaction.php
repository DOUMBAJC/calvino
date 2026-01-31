<?php

namespace App\Models;

use App\Core\Model;
use App\Traits\LogsActivity;

/**
 * Modèle Transaction
 * Représente une transaction financière liée à une vente
 */
class Transaction extends Model
{
    use LogsActivity;
    
    /**
     * Table associée au modèle
     *
     * @var string
     */
    protected string $table = 'transactions';
    
    /**
     * Clé primaire
     *
     * @var string
     */
    protected string $primaryKey = 'id';
    
    /**
     * Champs remplissables
     *
     * @var array
     */
    protected array $fillable = [
        'sale_id',
        'amount',
        'type',
        'payment_method',
        'status',
        'reference',
        'created_by',
        'note'
    ];
    
    /**
     * Attributs à journaliser dans les logs d'activité
     *
     * @var array
     */
    protected array $logAttributes = [
        'sale_id',
        'amount',
        'type',
        'payment_method',
        'status',
        'reference'
    ];
    
    /**
     * Nom du module pour les logs d'activité
     *
     * @var string
     */
    protected string $logModule = 'transactions';
    
    /**
     * Nom de l'élément pour les logs d'activité
     *
     * @var string
     */
    protected string $logName = 'Transaction';
    
    /**
     * Relations
     */
    
    /**
     * Récupère la vente associée à cette transaction
     *
     * @return Sale|null
     */
    public function sale()
    {
        return $this->belongsTo(Sale::class);
    }
    
    /**
     * Récupère l'utilisateur qui a créé cette transaction
     *
     * @return User|null
     */
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
    
    /**
     * Méthodes spécifiques
     */
    
    /**
     * Retourne si la transaction est complétée
     *
     * @return bool
     */
    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }
    
    /**
     * Retourne si la transaction est en attente
     *
     * @return bool
     */
    public function isPending(): bool
    {
        return $this->status === 'pending';
    }
    
    /**
     * Retourne si la transaction a échoué
     *
     * @return bool
     */
    public function hasFailed(): bool
    {
        return $this->status === 'failed';
    }
    
    /**
     * Retourne si la transaction est annulée
     *
     * @return bool
     */
    public function isCancelled(): bool
    {
        return $this->status === 'cancelled';
    }
    
    /**
     * Retourne si la transaction est un paiement
     *
     * @return bool
     */
    public function isPayment(): bool
    {
        return $this->type === 'payment';
    }
    
    /**
     * Retourne si la transaction est un remboursement
     *
     * @return bool
     */
    public function isRefund(): bool
    {
        return $this->type === 'refund';
    }
    
    /**
     * Retourne si la transaction est un ajustement
     *
     * @return bool
     */
    public function isAdjustment(): bool
    {
        return $this->type === 'adjustment';
    }
    
    /**
     * Crée une transaction de paiement
     *
     * @param Sale $sale
     * @param float $amount
     * @param string $paymentMethod
     * @param int $createdBy
     * @param string|null $reference
     * @param string|null $note
     * @return Transaction
     */
    public static function createPayment(Sale $sale, float $amount, string $paymentMethod, int $createdBy, ?string $reference = null, ?string $note = null): Transaction
    {
        return self::create([
            'sale_id' => $sale->id,
            'amount' => $amount,
            'type' => 'payment',
            'payment_method' => $paymentMethod,
            'status' => 'completed',
            'reference' => $reference,
            'created_by' => $createdBy,
            'note' => $note
        ]);
    }
    
    /**
     * Crée une transaction de remboursement
     *
     * @param Sale $sale
     * @param float $amount
     * @param string $paymentMethod
     * @param int $createdBy
     * @param string|null $reference
     * @param string|null $note
     * @return Transaction
     */
    public static function createRefund(Sale $sale, float $amount, string $paymentMethod, int $createdBy, ?string $reference = null, ?string $note = null): Transaction
    {
        return self::create([
            'sale_id' => $sale->id,
            'amount' => $amount,
            'type' => 'refund',
            'payment_method' => $paymentMethod,
            'status' => 'completed',
            'reference' => $reference,
            'created_by' => $createdBy,
            'note' => $note
        ]);
    }
} 