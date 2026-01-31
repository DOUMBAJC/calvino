<?php

namespace App\Models;

use App\Core\Model;

/**
 * Modèle Manufacturer
 * Représente un fabricant de produits pharmaceutiques
 */
class Manufacturer extends Model
{
    /**
     * Table associée au modèle
     *
     * @var string
     */
    protected string $table = 'manufacturers';
    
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
        'contact_name',
        'phone',
        'email',
        'address',
        'website',
        'is_active',
    ];
    
    /**
     * Attributs accessibles supplémentaires
     * 
     * @var array
     */
    protected array $appends = ['last_delivery_date'];
    
    /**
     * Relations
     */
    
    /**
     * Récupère tous les produits de ce fabricant
     *
     * @return array
     */
    public function products()
    {
        return $this->hasMany(Product::class);
    }
} 