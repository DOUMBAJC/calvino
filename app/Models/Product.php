<?php

namespace App\Models;

use App\Core\Model;
use App\Traits\LogsActivity;

/**
 * Modèle Product
 * Représente un produit pharmaceutique
 */
class Product extends Model
{
    use LogsActivity;
    
    /**
     * Table associée au modèle
     *
     * @var string
     */
    protected string $table = 'products';
    
    /**
     * Clé primaire
     *
     * @var string
     */
    protected string $primaryKey = 'id';
    
    /**
     * Propriété pivot pour les relations many-to-many
     *
     * @var object|null
     */
    public $pivot = null;
    
    /**
     * Champs remplissables
     *
     * @var array
     */
    protected array $fillable = [
        'category_id',
        'manufacturer_id',
        'name',
        'reference',
        'barcode',
        'description',
        'price',
        'discount_price',
        'stock',
        'stock_alert',
        'storage_location',
        'dosage',
        'requires_prescription',
        'is_eco_friendly',
        'usage_instructions',
        'expiry_date',
        'image',
        'is_active'
    ];
    
    /**
     * Attributs à journaliser dans les logs d'activité
     *
     * @var array
     */
    protected array $logAttributes = [
        'name',
        'reference',
        'price',
        'discount_price',
        'stock',
        'stock_alert',
        'category_id',
        'manufacturer_id',
        'expiry_date',
        'is_active'
    ];
    
    /**
     * Nom du module pour les logs d'activité
     *
     * @var string
     */
    protected string $logModule = 'products';
    
    /**
     * Nom de l'élément pour les logs d'activité
     *
     * @var string
     */
    protected string $logName = 'Produit';
    
    /**
     * Spécifie les données à sérialiser en JSON
     *
     * @return array
     */
    public function jsonSerialize(): array
    {
        $data = parent::jsonSerialize();
        
        if ($this->pivot !== null) {
            $data['pivot'] = $this->pivot;
        }
        
        return $data;
    }
    
    /**
     * Relations
     */
    
    /**
     * Récupère la catégorie du produit
     *
     * @return Category|null
     */
    public function category()
    {
        return $this->belongsTo(Category::class);
    }
    
    /**
     * Récupère le fabricant du produit
     *
     * @return Manufacturer|null
     */
    public function manufacturer()
    {
        return $this->belongsTo(Manufacturer::class);
    }
    
    /**
     * Récupère les détails des ventes du produit
     *
     * @return array
     */
    public function salesDetails()
    {
        return $this->hasMany(SaleDetail::class);
    }
    
    /**
     * Méthodes spécifiques
     */
    
    /**
     * Vérifie si le produit est en stock
     *
     * @return bool
     */
    public function isInStock(): bool
    {
        return $this->stock > 0;
    }
    
    /**
     * Vérifie si le produit est expiré
     *
     * @return bool
     */
    public function isExpired(): bool
    {
        if (!$this->expiry_date) {
            return false;
        }
        
        return strtotime($this->expiry_date) < time();
    }
    
    /**
     * Calcule le montant total en stock
     *
     * @return float
     */
    public function totalStockValue(): float
    {
        return $this->price * $this->stock;
    }
    
    /**
     * Met à jour le stock
     *
     * @param int $quantity
     * @return bool
     */
    public function updateStock(int $quantity): bool
    {
        $this->stock += $quantity;
        return $this->save();
    }
} 