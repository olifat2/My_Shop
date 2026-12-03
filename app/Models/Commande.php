<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Commande extends Model
{
    protected $table = 'commandes';

    protected $fillable = [
        'reference', 'client_id', 'statut_id', 'total',
        'stock_released', 'stock_state_version',
    ];

    protected function casts(): array
    {
        return [
            'stock_released' => 'boolean',
            'stock_state_version' => 'integer',
        ];
    }

    public function client()
    {
        return $this->belongsTo(Client::class, 'client_id');
    }

    public function statut()
    {
        return $this->belongsTo(StatutCommande::class, 'statut_id');
    }

    public function items()
    {
        return $this->hasMany(CommandeItem::class);
    }
}
