<?php

namespace App\Models;

use Carbon\Carbon;
use Exception;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class Record extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'record_type_id',
        'value',
        'created_at'
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'updated_at',
        'deleted_at',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'value' => 'decimal:2',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * @param $data 
     * record_type_id
     * value
     * evidence
     */

    public static function logicalStore(array $data)
    {
        return DB::transaction(function () use ($data) {
            $user = auth()->user();
            $rule = self::rules($data['record_type_id'], $user);
            if ($rule == "ok") {
                $data['created_at'] = now();
                $record = new Record($data);
                $record->user_id = $user->id;
                if (isset($data['evidence'])) {
                    $record->evidence_path = $data['evidence']->store('evidences', 'public');
                }
                $record->save();
                $user->load('records');
                if ($record->record_type->is_end_work_shift) { // cierre de turno
                    $allowed_range = config('constants.liters.allowed_range');
                    $counter = $user->getCurrentLitersCounter();
                    $max_counter = $counter + $allowed_range;
                    $min_counter = $counter - $allowed_range;
                    if (abs($record->value - $counter) > $allowed_range) {
                        logger("El empleado: $user->full_name, quiere cerrar turno con: $record->value, pero no entra en el rango de [$min_counter y $max_counter].");
                        throw new Exception("El valor debería estar entre [$min_counter y $max_counter], verifica las ventas registradas.");
                    }
                }
                if ($record->record_type->is_five_kg_bag) {
                    $getCurrent5KgBag = Product::getCurrent5KgBag();
                    if ($getCurrent5KgBag != (int)$record->value) {
                        logger("El empleado: $user->full_name, quiere cerrar corte de bolsas de 5kg con: $record->value, pero debería ser: " . $getCurrent5KgBag);
                        throw new Exception("Falta registrar venta y/o armado de bolsas, Contacta al administrador");
                    }
                }
                if ($record->record_type->is_three_kg_bag) {
                    $getCurrent3KgBag = Product::getCurrent3KgBag();
                    if ($getCurrent3KgBag != (int)$record->value) {
                        logger("El empleado: $user->full_name, quiere cerrar corte de bolsas de 3kg con: $record->value, pero debería ser: " . $getCurrent3KgBag);
                        throw new Exception("Falta registrar venta y/o armado de bolsas, Contacta al administrador");
                    }
                }
                if ($record->record_type->is_one_kg_bag) {
                    $getCurrent1KgBag = Product::getCurrent1KgBag();
                    if ($getCurrent1KgBag != (int)$record->value) {
                        logger("El empleado: $user->full_name, quiere cerrar corte de bolsas de 1kg con: $record->value, pero debería ser: " . $getCurrent1KgBag);
                        throw new Exception("Falta registrar venta y/o armado de bolsas, Contacta al administrador");
                    }
                }
                return [
                    'success' => true,
                    'sale' => $record
                ];
            } else {
                return [
                    'success' => false,
                    'message' => $rule
                ];
            }
        });
    }

    public function logicalUpdate(array $data)
    {
        DB::transaction(function () use ($data) {
            // Si se sube un nuevo archivo
            if (isset($data['evidence'])) {
                // Eliminar evidencia anterior si existe
                $this->deleteFile();
                $this->evidence_path = $data['evidence']->store('evidences', 'public');
                $this->save();
            }
            $this->update($data);
        });
    }

    public function logicalDelete(): void
    {
        // Eliminar evidencia si existe
        $this->deleteFile();
        $this->delete();
    }

    protected function deleteFile(): void
    {
        if ($this->evidence_path && Storage::disk('public')->exists($this->evidence_path)) {
            Storage::disk('public')->delete($this->evidence_path);
        }
    }

    public static function getCounterOfEmployeeID(int $employee_id): float
    {
        return Record::where('user_id', $employee_id)
            ->whereDate('created_at', today())
            ->whereHas('record_type', function ($q) {
                $q->where('name', RecordType::TYPES[0]);
            })
            ->orderByDesc('id')
            ->value('value'); //obtiene el valor de la columna value del primer registro que cumpla con las condiciones,
    }


    protected static function rulesUnified(String $actual_action, User $user): String
    {
        /*array{
        0: 'Inicio de turno', 
        1: 'Corte de caja', 
        2: 'Purga', 
        3: 'Fin de turno', 
        4: 'Cloro', 
        5: 'PH'
        }*/
        $requiredName = RecordType::find($actual_action)->name;

        // Buscar ultimo registro del día actual
        $lastStart = Record::join('record_types', 'records.record_type_id', '=', 'record_types.id')
            ->where('records.user_id', $user->id)
            ->whereDate('records.created_at', today())
            ->where('record_types.name', RecordType::TYPES[0]) // Inicio de turno
            ->latest('records.created_at')
            ->first();

        $hasOpenTurn = false;
        if ($lastStart) {
            $hasEnd = Record::join('record_types', 'records.record_type_id', '=', 'record_types.id')
                ->where('records.user_id', $user->id)
                ->where('records.created_at', '>', $lastStart->created_at)
                ->where('record_types.name', RecordType::TYPES[3]) // Fin de turno
                ->exists();
            $hasOpenTurn = !$hasEnd;
        }

        if ($requiredName == RecordType::TYPES[0] && $hasOpenTurn) {
            return "Ya existe un turno iniciado.";
        }

        $currentTurnRecords = collect();

        if ($lastStart) {
            $currentTurnRecords = Record::join('record_types', 'records.record_type_id', '=', 'record_types.id')
                ->where('records.user_id', $user->id)
                ->where('records.created_at', '>=', $lastStart->created_at)
                ->whereDate('records.created_at', today())
                ->selectRaw('record_types.name, COUNT(*) as total')
                ->groupBy('record_types.name')
                ->pluck('total', 'record_types.name');
        }

        if (!in_array($requiredName, [
            RecordType::TYPES[0], //inicio
            RecordType::TYPES[3] //fin
        ])) {
            if (($currentTurnRecords[$requiredName] ?? 0) >= 2) {
                return "El registro $requiredName ya alcanzó el máximo permitido.";
            }
        }

        /**
         * Si el requisito es ['A','B'] → ambos deben existir.
         * Si el requisito es [['A','B']] → basta con que exista uno.
         */
        $requirements = [
            RecordType::TYPES[1] => [RecordType::TYPES[0]],
            RecordType::TYPES[2] => [RecordType::TYPES[0]],
            RecordType::TYPES[3] => [RecordType::TYPES[0], RecordType::TYPES[6], RecordType::TYPES[7], RecordType::TYPES[8]], //necesarios para cerrar turno
            RecordType::TYPES[4] => [RecordType::TYPES[0]],
            RecordType::TYPES[5] => [RecordType::TYPES[0]],
            RecordType::TYPES[6] => [RecordType::TYPES[0]],
            RecordType::TYPES[7] => [RecordType::TYPES[0]],
            RecordType::TYPES[8] => [RecordType::TYPES[0]],
        ];
        if (isset($requirements[$requiredName])) {
            foreach ($requirements[$requiredName] as $requiredType) {

                if (is_array($requiredType)) {
                    // OR → al menos uno debe existir
                    $ok = false;

                    foreach ($requiredType as $type) {
                        if (($currentTurnRecords[$type] ?? 0) > 0) {
                            $ok = true;
                            break;
                        }
                    }

                    if (!$ok) {
                        return "Debes realizar primero uno de: " . implode(" o ", $requiredType);
                    }
                } else {
                    // AND → debe existir
                    if (($currentTurnRecords[$requiredType] ?? 0) == 0) {
                        return "Debes realizar primero: $requiredType";
                    }
                }
            }
        }

        return "ok";
    }

    public static function rules(String $actual_action, User $user): String
    {
        $requiredName = RecordType::find($actual_action)->name;
        //dump($requiredName);
        $lastStart = self::getLastStart($user); //obtenemos el ultimo inicio de turno de hoy
        //dump($lastStart);
        if ($requiredName == RecordType::TYPES[0] && self::hasOpenTurn($user, $lastStart)) {
            return "Ya existe un turno iniciado.";
        }
        $currentTurnRecords = self::getCurrentTurnRecords($user, $lastStart);
        //dd($currentTurnRecords);
        $message = self::validateMaxRecords($requiredName, $currentTurnRecords);
        if ($message !== null) {
            return $message;
        }

        $message = self::validateRequirements($requiredName, $currentTurnRecords);
        if ($message !== null) {
            return $message;
        }

        return "ok";
    }

    public static function getLastStart(User $user)
    {
        return Record::join('record_types', 'records.record_type_id', '=', 'record_types.id')
            ->where('records.user_id', $user->id)
            ->whereDate('records.created_at', today())
            ->whereNull('records.deleted_at')
            ->where('record_types.name', RecordType::TYPES[0])
            ->latest('records.created_at')
            ->select('records.*')
            ->first();
    }

    private static function hasOpenTurn(User $user, $lastStart): bool
    {
        if (!$lastStart) {
            return false;
        }

        $hasEnd = Record::join('record_types', 'records.record_type_id', '=', 'record_types.id')
            ->where('records.user_id', $user->id)
            ->whereDate('records.created_at', today())
            ->whereNull('records.deleted_at')
            ->where('records.created_at', '>', $lastStart->created_at)
            ->where('record_types.name', RecordType::TYPES[3])
            ->exists();

        return !$hasEnd;
    }

    private static function getCurrentTurnRecords(User $user, $lastStart)
    {
        //dump($lastStart);
        if (!$lastStart) {
            return collect();
        }

        return Record::join('record_types', 'records.record_type_id', '=', 'record_types.id')
            ->where('records.user_id', $user->id)
            ->whereDate('records.created_at', today())
            ->whereNull('records.deleted_at')
            ->where('records.created_at', '>=', $lastStart->created_at)
            ->selectRaw('record_types.name, COUNT(*) as total')
            ->groupBy('record_types.name')
            ->pluck('total', 'record_types.name');
    }


    private static function validateMaxRecords(string $requiredName, $records): ?string
    {
        if (in_array($requiredName, [
            RecordType::TYPES[0],
            RecordType::TYPES[3]
        ])) {
            return null;
        }

        if (($records[$requiredName] ?? 0) >= 2) {
            return "El registro $requiredName ya alcanzó el máximo permitido.";
        }

        return null;
    }

    private static function validateRequirements(string $requiredName, $records): ?string
    {
        $requirements = [
            RecordType::TYPES[1] => [RecordType::TYPES[0]],
            RecordType::TYPES[2] => [RecordType::TYPES[0]],
            RecordType::TYPES[3] => [
                RecordType::TYPES[0],
                RecordType::TYPES[6],
                RecordType::TYPES[7],
                RecordType::TYPES[8]
            ],
            RecordType::TYPES[4] => [RecordType::TYPES[0]],
            RecordType::TYPES[5] => [RecordType::TYPES[0]],
            RecordType::TYPES[6] => [RecordType::TYPES[0]],
            RecordType::TYPES[7] => [RecordType::TYPES[0]],
            RecordType::TYPES[8] => [RecordType::TYPES[0]]
        ];

        if (!isset($requirements[$requiredName])) {
            return null;
        }

        foreach ($requirements[$requiredName] as $requiredType) {

            if (is_array($requiredType)) {

                $ok = false;

                foreach ($requiredType as $type) {
                    if (($records[$type] ?? 0) > 0) {
                        $ok = true;
                        break;
                    }
                }

                if (!$ok) {
                    return "Debes realizar primero uno de: " . implode(" o ", $requiredType);
                }
            } else {

                if (($records[$requiredType] ?? 0) == 0) {
                    return "Debes realizar primero: $requiredType";
                }
            }
        }

        return null;
    }
    /**
     * deprecated, solo sirve para 1 registro y si son 2 aun marca detalles
     */
    protected static function rulesDEPRECATED(String $actual_action, User $user): String
    {
        /*array{
        0: 'Inicio de turno', 
        1: 'Corte de caja', 
        2: 'Purga', 
        3: 'Fin de turno', 
        4: 'Cloro', 
        5: 'PH'
        }*/
        $requiredName = RecordType::find($actual_action)->name;
        // Buscar registros del día actual
        $todayRecords = Record::join('record_types', 'records.record_type_id', '=', 'record_types.id')
            ->where('records.user_id', $user->id)
            ->whereDate('records.created_at', today())
            ->selectRaw('record_types.name, COUNT(*) as total')
            ->groupBy('record_types.name')
            ->pluck('total', 'record_types.name');

        /**
         * ahora permite contabilizar 2 registros
         */
        if (($todayRecords[$requiredName] ?? 0) >= 2) {
            return "El registro $requiredName ya alcanzó el máximo de 2 registros el día de hoy.";
        }
        /**
         * Si el requisito es ['A','B'] → ambos deben existir.
         * Si el requisito es [['A','B']] → basta con que exista uno.
         */
        $requirements = [
            RecordType::TYPES[1] => [RecordType::TYPES[0]],
            RecordType::TYPES[2] => [RecordType::TYPES[0]],
            RecordType::TYPES[3] => [RecordType::TYPES[0], RecordType::TYPES[6], RecordType::TYPES[7]], //necesarios para cerrar turno
            RecordType::TYPES[4] => [RecordType::TYPES[0]],
            RecordType::TYPES[5] => [RecordType::TYPES[0]],
            RecordType::TYPES[6] => [RecordType::TYPES[0]],
            RecordType::TYPES[7] => [RecordType::TYPES[0]],
        ];
        if (isset($requirements[$requiredName])) {
            foreach ($requirements[$requiredName] as $requiredType) {

                if (is_array($requiredType)) {
                    // OR → al menos uno debe existir
                    $ok = false;

                    foreach ($requiredType as $type) {
                        if (($todayRecords[$type] ?? 0) > 0) {
                            $ok = true;
                            break;
                        }
                    }

                    if (!$ok) {
                        return "Debes realizar primero uno de: " . implode(" o ", $requiredType);
                    }
                } else {
                    // AND → debe existir
                    if (($todayRecords[$requiredType] ?? 0) == 0) {
                        return "Debes realizar primero: $requiredType";
                    }
                }
            }
        }

        return "ok";
    }
    /**
     * ATTRIBUTES
     */

    /**
     * Se ajusta en fragmentos, menores de 10, entre 1' y 40 y 
     * Se dispara automáticamente cada vez que asignes created_at.
     * Usa Carbon para analizar la hora y ajustarla según tus reglas.
     * Guarda el valor ya redondeado en la BD.
     * 
     * SI QUEREMOS VOLVER A ACTIVARLO QUITAMOS 'InactiveForNow' Y SOLO DEJAMOS
     * LO DE SET
     */
    public function InactiveForNowsetCreatedAtAttribute($value)
    {
        $t = Carbon::parse($value);
        $minute = $t->minute;

        if ($minute <= 10) {
            // Redondear a la hora exacta
            $t = $t->startOfHour();
        } elseif ($minute <= 40) {
            // Redondear a la media
            $t = $t->startOfHour()->addMinutes(30);
        } else {
            // Redondear a la siguiente hora
            $t = $t->addHour()->startOfHour();
        }

        $this->attributes['created_at'] = $t;
    }
    /**
     * RELATIONSHIPS
     */
    /**
     * Get the user that owns the Record
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the record_type that owns the Record
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function record_type(): BelongsTo
    {
        return $this->belongsTo(RecordType::class);
    }
}
