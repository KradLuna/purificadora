<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class Product extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'price',
        'is_active',
        'liters',
        'stock',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'price' => 'decimal:2',
        'liters' => 'decimal:2',
    ];

    /**
     * tenemos que agregar la logica cuando se crean stocks compartidos
     */
    public function updateModel(array $data): void
    {
        $this->update($data);
        if ($this->wasChanged('stock')) { //verificamos que han actualizado el stock
            switch ($this->id) {
                case 6:
                case 12: //garrafon 20l
                    Product::whereIn('id', [6, 12])->update(['stock' => $data['stock']]);
                    break;
                case 7:
                case 13: //garrafon de 11l
                    Product::whereIn('id', [7, 13])->update(['stock' => $data['stock']]);
                    break;
                case 15:
                    //case 16: pendiente en dar de alta
                    //Product::whereIn('id', [15, 16])->decrement('stock');
                    Product::where('id', 15)->update(['stock' => $data['stock']]);
                    break;
                //case 18: //Bolsa hielo 5kg (25)
                case 27: //Bolsa hielo 5kg
                case 32: //Bolsa hielo 5kg [M]
                    Product::whereIn('id', [27, 32])->update(['stock' => $data['stock']]);
                    // logger("Se redujó el producto: " . json_encode($this) . ", en: " . $amount);
                    break;
                //case 19: //Bolsa hielo 3kg (15)
                case 25: //Bolsa hielo 3kg (cupon)
                case 28: //Bolsa hielo 3kg
                case 31: //Bolsa hielo 3kg [M]
                    Product::whereIn('id', [25, 28, 31])->update(['stock' => $data['stock']]);
                    // logger("Se redujó el producto: " . json_encode($this) . ", en: " . $amount);
                    break;
                case 30: //[M] Venta Garrafon 20L[A]
                case 33: //[M] Venta Cupón 20L
                    Product::whereIn('id', [30, 33])->update(['stock' => $data['stock']]);
                    // logger("Se redujó el producto: " . json_encode($this) . ", en: " . $amount);
                    break;
                default:
                    //to do
                    break;
            }
        }
    }

    /**
     * reducimos el stock con cada venta
     * tenemos una situacion, compartimos stock de los mismos garrafones
     * asi que si se vende uno, se reducen en sus 2 presentaciones
     * 
     * v26.07.03 se agrega reduccion de stock al crear bolsas, asi
     * se tiene un corte mas especifico
     */
    public function reduceStock(int $amount): bool
    {
        try {
            DB::transaction(function () use ($amount) {
                $affected = 1;
                if (isset($this->stock)) {
                    switch ($this->id) {
                        case 6: //Venta Garrafón 20L
                        case 12: //Venta Garrafon 20L vacío
                            $affected = Product::whereIn('id', [6, 12])->where('stock', '>=', $amount)->decrement('stock', $amount);
                            //logger("Se redujó el producto: " . json_encode($this) . ", en: " . $amount);
                            break;
                        case 7: //Venta Garrafón 11L
                        case 13: //Venta Garrafon 11L vacío
                            $affected = Product::whereIn('id', [7, 13])->where('stock', '>=', $amount)->decrement('stock', $amount);
                            //logger("Se redujó el producto: " . json_encode($this) . ", en: " . $amount);
                            break;
                        case 15: //Venta Garrafon 20L Chupón
                            //case 16: pendiente en dar de alta
                            //Product::whereIn('id', [15, 16])->where('stock', '>',0)->decrement('stock', $amount);
                            $affected = Product::where('id', 15)->where('stock', '>=', $amount)->decrement('stock', $amount);
                            // logger("Se redujó el producto: " . json_encode($this) . ", en: " . $amount);
                            break;
                        case 20: //Armado Bolsa de Hielo 3kg
                            $affected = Product::where('id', 20)->where('stock', '>=', $amount)->decrement('stock', $amount);
                            // logger("Se redujó el producto: " . json_encode($this) . ", en: " . $amount);
                            break;
                        case 21: //Armado Bolsa de Hielo 5kg
                            $affected = Product::where('id', 21)->where('stock', '>=', $amount)->decrement('stock', $amount);
                            break;
                        //case 18: //Bolsa hielo 5kg (25)
                        case 27: //Bolsa hielo 5kg
                        case 32: //Bolsa hielo 5kg [M]
                            $affected = Product::whereIn('id', [27, 32])->where('stock', '>=', $amount)->decrement('stock', $amount);
                            // logger("Se redujó el producto: " . json_encode($this) . ", en: " . $amount);
                            break;
                        //case 19: //Bolsa hielo 3kg (15)
                        case 25: //Bolsa hielo 3kg (cupon)
                        case 28: //Bolsa hielo 3kg
                        case 31: //Bolsa hielo 3kg [M]
                            $affected = Product::whereIn('id', [25, 28, 31])->where('stock', '>=', $amount)->decrement('stock', $amount);
                            // logger("Se redujó el producto: " . json_encode($this) . ", en: " . $amount);
                            break;
                        case 30: //[M] Venta Garrafon 20L[A]
                        case 33: //[M] Venta Cupón 20L
                            $affected = Product::whereIn('id', [30, 33])->where('stock', '>=', $amount)->decrement('stock', $amount);
                            break;
                        case 34: //Armado Bolsa de Hielo 1kg
                            $affected = Product::where('id', 34)->where('stock', '>=', $amount)->decrement('stock', $amount);
                            break;
                        case 35: //Bolsa hielo 1kg
                            $affected = Product::where('id', 35)->where('stock', '>=', $amount)->decrement('stock', $amount);
                            break;
                        default:
                            break;
                    }
                    if ($affected === 0) {
                        throw new \Exception("Stock insuficiente para el " . $this->name);
                    }
                }
            });
        } catch (\Throwable $e) {
            logger()->error('Error al revertir stock', [
                'product_id' => $this->id,
                'amount' => $amount,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
        return true;
    }
    /**
     * aumentamos el stock con algunas ventas
     * ya que estos activan diferentes stocks para poder llevar un control
     * 
     * debemos controlar los proudctos que se incrementan solos
     * y los que no, ya que van ligados nuestro punto de separacion
     * es el stock, null
     */
    public function increaseStock(int $amount): void
    {
        if (is_null($this->stock)) {
            switch ($this->id) {
                case 22: //Compra de Garrafón 11L
                    Product::whereIn('id', [7, 13])->increment('stock', $amount);
                    // logger("Se aumentó el producto: " . json_encode($this) . ", en: " . $amount);
                    break;
                case 23: //Compro de Garrafón 20L
                    Product::whereIn('id', [6, 12])->increment('stock', $amount);
                    // logger("Se aumentó el producto: " . json_encode($this) . ", en: " . $amount);
                    break;
                case 29: //[M] Llenado Garrafon 20L
                    Product::whereIn('id', [30, 33])->increment('stock', $amount);
                    // logger("Se aumentó el producto: " . json_encode($this) . ", en: " . $amount);
                    break;
                default:
                    break;
            }
        } else {
            switch ($this->id) {
                case 20: //Bolsa hielo 3kg | cupon 20-abr-26 | [M] Venta Hielo 3kg
                    Product::whereIn('id', [25, 28, 31])->increment('stock', $amount);
                    logger("Se aumentó el producto: " . json_encode($this) . ", en: " . $amount);
                    break;
                case 21: //Bolsa hielo 5kg | [M] Venta Hielo 5kg
                    Product::whereIn('id', [27, 32])->increment('stock', $amount);
                    // logger("Se aumentó el producto: " . json_encode($this) . ", en: " . $amount);
                    break;
                case 34: //Armado Bolsa de Hielo 1kg
                    Product::where('id', 35)->increment('stock', $amount);
                    break;
                default:
                    break;
            }
        }
    }

    /**
     * haremos un rollback del producto de la venta eliminada
     * tenemos que pensar que estamos eliminando
     * asi que tenemos que "devolver el stock"
     * entonces toca incrementar, pero debemos
     * tener en cuanta las ventas enlazadas
     */
    public function reverseStock(int $amount): array
    {
        try {
            return DB::transaction(function () use ($amount) {
                $affected = 1;
                switch ($this->id) {
                    case 35: // Bolsa hielo 1kg
                        Product::whereIn('id', [35])->increment('stock', $amount);
                        break;
                    case 34: // Armado 1kg y afecta: Bolsa hielo 1kg
                        Product::whereIn('id', [34])->increment('stock', $amount);
                        $affected = Product::whereIn('id', [35])->where('stock', '>=', $amount)->decrement('stock', $amount);
                        break;
                    case 25: // Bolsa hielo 3kg cupón
                    case 28: // Bolsa hielo 3kg
                        Product::whereIn('id', [25, 28])->increment('stock', $amount);
                        break;
                    case 20: // Armado 3kg y afecta a: Bolsa hielo 3kg y cupon 20-abr-26
                        Product::whereIn('id', [20])->increment('stock', $amount);
                        $affected = Product::whereIn('id', [25, 28])->where('stock', '>=', $amount)->decrement('stock', $amount);
                        break;
                    case 27: // Bolsa hielo 5kg
                        Product::where('id', 27)->increment('stock', $amount);
                        break;
                    case 21: // Bolsa hielo 5kg
                        Product::where('id', 21)->increment('stock', $amount);
                        $affected = Product::where('id', 27)->where('stock', '>=', $amount)->decrement('stock', $amount);
                        break;
                    case 22: // Compra de Garrafón 11L
                        Product::whereIn('id', [22])->increment('stock', $amount);
                        $affected = Product::whereIn('id', [7, 13])->where('stock', '>=', $amount)->decrement('stock', $amount);
                        break;
                    case 23: // Compra de Garrafón 20L
                        Product::whereIn('id', [23])->increment('stock', $amount);
                        $affected = Product::whereIn('id', [6, 12])->where('stock', '>=', $amount)->decrement('stock', $amount);
                        break;
                    case 6: // Venta Garrafón 20L
                    case 12: // Venta Garrafón 20L vacío
                        Product::whereIn('id', [6, 12])->increment('stock', $amount);
                        break;
                    case 7: // Venta Garrafón 11L
                    case 13: // Venta Garrafón 11L vacío
                        Product::whereIn('id', [7, 13])->increment('stock', $amount);
                        break;
                    // case 15: // Venta Garrafón 20L Chupón

                    //     Product::where('id', 15)->increment('stock', $amount);

                    //     logger("Se revirtio el producto: " . json_encode($this) . ", en: " . $amount);
                    //     break;
                    default:
                        break;
                }

                if ($affected === 0) {
                    throw new \Exception("Stock insuficiente para el " . $this->name);
                }
                return [
                    'success' => true,
                    'message' => 'Stock revertido correctamente.'
                ];
            });
        } catch (\Throwable $e) {
            logger()->error('Error al revertir stock', [
                'product_id' => $this->id,
                'amount' => $amount,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'message' => 'No se pudo revertir el stock: ' . $e->getMessage()
            ];
        }
    }

    // app/Models/Product.php
    public static function getGrupoNombre($grupo)
    {
        return match ((string) $grupo) {
            '1' => 'Llenados y Promos',
            '2' => 'Garrafones',
            '3' => 'Hielo',
            '4' => 'Moto',
            default => 'Otros'
        };
    }

    /**
     * retorna todos los productos activos para poder realizar ventas
     */
    public static function getActivedProducts()
    {
        return Product::where('is_active', true)->orderBy('liters', 'desc')->get();
    }

    /**
     * retorna todos los productos activos para poder realizar ventas
     */
    public static function getCurrent1KgBag()
    {
        return Product::where('name', 'Bolsa hielo 1kg')->value('stock');
    }

    /**
     * retorna todos los productos activos para poder realizar ventas
     */
    public static function getCurrent3KgBag()
    {
        return Product::where('name', 'Bolsa hielo 3kg')->value('stock');
    }

    /**
     * retorna todos los productos activos para poder realizar ventas
     */
    public static function getCurrent5KgBag()
    {
        return Product::where('name', 'Bolsa hielo 5kg')->value('stock');
    }
}
