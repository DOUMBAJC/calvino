<?php

namespace App\Models;

use App\Core\Model;

/**
 * Modèle Customer
 * Représente un client
 */
class Customer extends Model
{
    /**
     * Table associée au modèle
     *
     * @var string
     */
    protected string $table = 'customers';
    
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
        'name',
        'email',
        'phone',
        'address',
        'is_active'
    ];
    
    /**
     * Relations
     */
    
    /**
     * Récupère les ventes du client
     *
     * @return array
     */
    public function sales()
    {
        return $this->hasMany(Sale::class);
    }
    
    /**
     * Calcule le total des achats du client
     *
     * @return float
     */
    public function totalPurchases(): float
    {
        $sales = $this->sales();
        $total = 0;
        
        foreach ($sales as $sale) {
            $total += $sale->total_amount;
        }
        
        return $total;
    }
    
    /**
     * Vérifie si c'est un client fidèle (plus de 5 achats)
     *
     * @return bool
     */
    public function isLoyal(): bool
    {
        return count($this->sales()) >= 5;
    }
} 