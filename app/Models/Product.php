<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $table = 'products';

    protected $fillable = [
        'categorie', 'poids', 'prix_achat', 'prix_unitaire',
        'stock_minimum', 'actif', 'sku', 'image',
    ];

    protected function casts(): array
    {
        return [
            'prix_achat' => 'decimal:2',
            'prix_unitaire' => 'decimal:2',
            'stock_minimum' => 'integer',
            'actif' => 'boolean',
        ];
    }

    public function mecheExtension()
    {
        return $this->hasOne(Meche_Extension::class, 'product_id');
    }

    public function produitCapillaire()
    {
        return $this->hasOne(Produit_Capillaire::class, 'product_id');
    }

    public function stock()
    {
        return $this->hasMany(Stock::class);
    }

    public function commandeItems()
    {
        return $this->hasMany(CommandeItem::class);
    }

    public function stockMovements()
    {
        return $this->hasMany(StockMovement::class);
    }

    public function stockQuantity(): int
    {
        return (int) $this->stockMovements()->sum('quantity');
    }
}
