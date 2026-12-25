<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Http\Controllers\Api\ResourceRegistry;

$errors = [];
foreach (ResourceRegistry::all() as $resource => $spec) {
    foreach ($spec['with'] ?? [] as $relationPath) {
        $model = new $spec['model']();
        foreach (explode('.', $relationPath) as $segment) {
            if (! method_exists($model, $segment)) {
                $errors[] = "{$resource}: {$relationPath} -> " . get_class($model) . "::{$segment} MISSING";
                break;
            }
            try {
                $rel = $model->{$segment}();
            } catch (Throwable $e) {
                $errors[] = "{$resource}: {$relationPath} -> " . $e->getMessage();
                break;
            }
            if ($rel instanceof Illuminate\Database\Eloquent\Relations\Relation) {
                $model = $rel->getRelated();
            } else {
                break;
            }
        }
    }
}
echo "Checked with-relations.\n";
foreach ($errors as $e) {
    echo "ERROR: {$e}\n";
}
exit($errors ? 1 : 0);
