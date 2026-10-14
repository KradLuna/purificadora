<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RecordType extends Model
{
    use HasFactory;

    public const TYPES = [
        'Inicio de turno', //id_1
        'Corte de caja',
        'Purga',
        'Fin de turno',
        'Cloro',
        'PH',
        'Corte Bolsas 3kg',
        'Corte Bolsas 5kg',
        'Corte Bolsas 1kg'
    ];



    /**
     * retorna todos los tipos de eventos activos para poder realizar registros
     */
    public static function getActiveTypes()
    {
        return RecordType::where('is_active', true)->get();
    }

    /**
     * atributo que valida si ya el nombre corresponde a fin de turno
     */
    public function isEndWorkShift(): Attribute
    {
        return Attribute::make(
            get: fn() => $this->name == self::TYPES[3] ? true : false,
        );
    }

    /**
     * atributo que valida si ya el nombre corresponde a bolsa3kg
     */
    public function isThreeKgBag(): Attribute
    {
        return Attribute::make(
            get: fn() => $this->name == self::TYPES[6] ? true : false,
        );
    }

    /**
     * atributo que valida si ya el nombre corresponde a bolsa3kg
     */
    public function isFiveKgBag(): Attribute
    {
        return Attribute::make(
            get: fn() => $this->name == self::TYPES[7] ? true : false,
        );
    }

    /**
     * atributo que valida si ya el nombre corresponde a bolsa1kg
     */
    public function isOneKgBag(): Attribute
    {
        return Attribute::make(
            get: fn() => $this->name == self::TYPES[8] ? true : false,
        );
    }

    /**
     * Get all of the Records for the RecordType
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function Records(): HasMany
    {
        return $this->hasMany(Record::class);
    }
}
