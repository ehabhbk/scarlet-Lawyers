<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOneOrMany;
use Illuminate\Support\Facades\DB;

$errors = [];
$checked = 0;
foreach (glob(__DIR__ . '/../app/Models/*.php') as $file) {
    $class = 'App\\Models\\' . basename($file, '.php');
    if (! class_exists($class)) {
        continue;
    }
    $model = new $class();
    foreach (get_class_methods($model) as $method) {
        $ref = new ReflectionMethod($model, $method);
        if ($ref->getNumberOfParameters() > 0 || $ref->isStatic() || $ref->getDeclaringClass()->getName() !== get_class($model)) {
            continue;
        }
        try {
            $relation = $model->{$method}();
        } catch (Throwable $e) {
            continue;
        }
        if ($relation instanceof BelongsToMany) {
            $checked++;
            $table = $relation->getTable();
            foreach ([$relation->getForeignPivotKeyName(), $relation->getRelatedPivotKeyName()] as $column) {
                if (! DB::getSchemaBuilder()->hasColumn($table, $column)) {
                    $errors[] = get_class($model) . '::' . $method . " -> {$table}.{$column} MISSING";
                }
            }
            continue;
        }
        if (! $relation instanceof BelongsTo && ! $relation instanceof HasOneOrMany) {
            continue;
        }
        $checked++;
        [$table, $column] = explode('.', $relation->getQualifiedForeignKeyName());
        if (! DB::getSchemaBuilder()->hasColumn($table, $column)) {
            $errors[] = get_class($model) . '::' . $method . " -> {$table}.{$column} MISSING";
        }
    }
}

echo "Checked {$checked} relations.\n";
foreach ($errors as $error) {
    echo "ERROR: {$error}\n";
}
exit($errors ? 1 : 0);
