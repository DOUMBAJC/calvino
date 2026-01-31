<?php

namespace App\Models;

use App\Core\Model;
use PDO;

/**
 * Modèle Sale
 * Représente une vente
 */
class Sale extends Model
{
    /**
     * Table associée au modèle
     *
     * @var string
     */
    protected string $table = 'sales';
    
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
        'invoice_number',
        'customer_id',
        'user_id',
        'sale_date',
        'total_amount',
        'discount',
        'payment_method',
        'payment_status',
        'note'
    ];
    
    /**
     * Relations
     */
    
    /**
     * Récupère le client associé
     *
     * @return Customer|null
     */
    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }
    
    /**
     * Récupère l'utilisateur associé
     *
     * @return User|null
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }
    
    /**
     * Récupère les détails de vente
     *
     * @return array
     */
    public function details()
    {
        return $this->hasMany(SaleDetail::class);
    }
    
    /**
     * Récupère les transactions liées à cette vente
     *
     * @return array
     */
    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }
    
    /**
     * Génère un numéro de facture
     *
     * @return string
     */
    public static function generateInvoiceNumber(): string
    {
        $prefix = 'INV';
        $date = date('Ymd');
        
        $lastSale = self::getPdo()->query("SELECT MAX(id) as max_id FROM sales")
            ->fetch(PDO::FETCH_ASSOC);
        
        $nextId = isset($lastSale['max_id']) ? intval($lastSale['max_id']) + 1 : 1;
        
        return $prefix . $date . str_pad($nextId, 5, '0', STR_PAD_LEFT);
    }
    
    /**
     * Calcule le montant total
     *
     * @return float
     */
    public function calculateTotal(): float
    {
        $details = $this->details();
        $total = 0;
        
        foreach ($details as $detail) {
            $total += $detail->total_price;
        }
        
        if ($this->discount > 0) {
            $total -= ($total * $this->discount / 100);
        }
        
        return $total;
    }
    
    /**
     * Calcule le montant total payé via les transactions
     *
     * @return float
     */
    public function getPaidAmount(): float
    {
        $transactions = $this->transactions();
        $total = 0;
        
        foreach ($transactions as $transaction) {
            if ($transaction->isCompleted()) {
                if ($transaction->isPayment()) {
                    $total += $transaction->amount;
                } elseif ($transaction->isRefund()) {
                    $total -= $transaction->amount;
                }
            }
        }
        
        return $total;
    }
    
    /**
     * Calcule le solde restant à payer
     *
     * @return float
     */
    public function getRemainingBalance(): float
    {
        return $this->total_amount - $this->getPaidAmount();
    }
    
    /**
     * Vérifie si la vente est entièrement payée
     *
     * @return bool
     */
    public function isFullyPaid(): bool
    {
        return $this->getRemainingBalance() <= 0;
    }
    
    /**
     * Met à jour le statut de paiement basé sur les transactions
     *
     * @return bool
     */
    public function updatePaymentStatus(): bool
    {
        $oldStatus = $this->payment_status;
        
        if ($this->isFullyPaid()) {
            $this->payment_status = 'paid';
        } else {
            $paidAmount = $this->getPaidAmount();
            
            if ($paidAmount > 0) {
                $this->payment_status = 'partial';
            } else {
                $this->payment_status = 'pending';
            }
        }
        
        // Si le statut a changé, sauvegarder
        if ($oldStatus !== $this->payment_status) {
            return $this->save();
        }
        
        return true;
    }
    
    /**
     * Ajoute une transaction de paiement à cette vente
     *
     * @param float $amount
     * @param string $paymentMethod
     * @param int $userId
     * @param string|null $reference
     * @param string|null $note
     * @return Transaction
     */
    public function addPayment(float $amount, string $paymentMethod, int $userId, ?string $reference = null, ?string $note = null): Transaction
    {
        $transaction = Transaction::createPayment($this, $amount, $paymentMethod, $userId, $reference, $note);
        $this->updatePaymentStatus();
        return $transaction;
    }
    
    /**
     * Ajoute une transaction de remboursement à cette vente
     *
     * @param float $amount
     * @param string $paymentMethod
     * @param int $userId
     * @param string|null $reference
     * @param string|null $note
     * @return Transaction
     */
    public function addRefund(float $amount, string $paymentMethod, int $userId, ?string $reference = null, ?string $note = null): Transaction
    {
        $transaction = Transaction::createRefund($this, $amount, $paymentMethod, $userId, $reference, $note);
        $this->updatePaymentStatus();
        return $transaction;
    }
} 