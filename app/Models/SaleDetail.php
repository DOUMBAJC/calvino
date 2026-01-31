<?php

namespace App\Models;

use App\Core\Model;

/**
 * Modèle SaleDetail
 * Représente un détail de vente
 */
class SaleDetail extends Model
{
    /**
     * Table associée au modèle
     *
     * @var string
     */
    protected string $table = 'sale_details';
    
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
        'product_id',
        'quantity',
        'unit_price',
        'discount',
        'total_price'
    ];
    
    /**
     * Relations
     */
    
    /**
     * Récupère la vente associée
     *
     * @return Sale|null
     */
    public function sale()
    {
        return $this->belongsTo(Sale::class);
    }
    
    /**
     * Récupère le produit associé
     *
     * @return Product|null
     */
    public function product()
    {
        return $this->belongsTo(Product::class);
    }
    
    /**
     * Calcule le prix total
     *
     * @return float
     */
    public function calculateTotalPrice(): float
    {
        $total = $this->quantity * $this->unit_price;
        
        if ($this->discount > 0) {
            $total -= floatval($total * $this->discount / 100);
        }
        
        return $total;
    }
} 