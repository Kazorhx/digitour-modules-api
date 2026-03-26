<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class MakeEntity extends Command
{
    // comando ejecutable: php artisan make:entity Region

    protected $signature = 'make:entity {name}';


    protected $description = 'Comando para generar archivos y configuracion basica de una nueva entidad';

    public function handle(): int
    {
        $entity = Str::studly($this->argument('name'));
        $table = Str::plural(Str::snake($entity));
        $entityVar = Str::camel($entity);

        $modelPath = app_path("Models/{$entity}.php");
        $controllerPath = app_path("Http/Controllers/{$entity}Controller.php");
        $storeRequestPath = app_path("Http/Requests/Store{$entity}Request.php");
        $updateRequestPath = app_path("Http/Requests/Update{$entity}Request.php");
        $seederPath = database_path("seeders/{$entity}Seeder.php");
        $migrationPath = database_path('migrations/' . date('Y_m_d_His') . "_create_{$table}_table.php");
        $apiRoutesPath = base_path('routes/api.php');

        $createdAny = false;

        if (!File::exists($modelPath)) {
            File::put($modelPath, $this->getModelStub($entity, $table));
            $this->info("Model created: {$modelPath}");
            $createdAny = true;
        } else {
            $this->warn("Model already exists: {$modelPath}");
        }

        if (!File::exists($controllerPath)) {
            File::put($controllerPath, $this->getControllerStub($entity, $entityVar));
            $this->info("Controller created: {$controllerPath}");
            $createdAny = true;
        } else {
            $this->warn("Controller already exists: {$controllerPath}");
        }

        if (!File::exists($storeRequestPath)) {
            File::put($storeRequestPath, $this->getStoreRequestStub($entity));
            $this->info("Store request created: {$storeRequestPath}");
            $createdAny = true;
        } else {
            $this->warn("Store request already exists: {$storeRequestPath}");
        }

        if (!File::exists($updateRequestPath)) {
            File::put($updateRequestPath, $this->getUpdateRequestStub($entity));
            $this->info("Update request created: {$updateRequestPath}");
            $createdAny = true;
        } else {
            $this->warn("Update request already exists: {$updateRequestPath}");
        }

        if (!$this->migrationExists($table)) {
            File::put($migrationPath, $this->getMigrationStub($table));
            $this->info("Migration created: {$migrationPath}");
            $createdAny = true;
        } else {
            $this->warn("Migration for table '{$table}' already exists.");
        }

        if (!File::exists($seederPath)) {
            File::put($seederPath, $this->getSeederStub($entity));
            $this->info("Seeder created: {$seederPath}");
            $createdAny = true;
        } else {
            $this->warn("Seeder already exists: {$seederPath}");
        }

        if (!File::exists($apiRoutesPath)) {
            $this->error('routes/api.php not found.');
            return self::FAILURE;
        }

        $this->appendControllerImport($apiRoutesPath, $entity);
        $this->appendRoutesToApiGroup($apiRoutesPath, $entity, $table, $entityVar);

        if (!$createdAny) {
            $this->warn('No new files were created.');
        }

        $this->newLine();
        $this->info("Entity {$entity} scaffold completed.");

        return self::SUCCESS;
    }

    protected function migrationExists(string $table): bool
    {
        $files = File::files(database_path('migrations'));

        foreach ($files as $file) {
            if (Str::contains($file->getFilename(), "create_{$table}_table")) {
                return true;
            }
        }

        return false;
    }

    protected function appendControllerImport(string $apiRoutesPath, string $entity): void
    {
        $content = File::get($apiRoutesPath);
        $import = "use App\\Http\\Controllers\\{$entity}Controller;";

        if (Str::contains($content, $import)) {
            $this->line("Controller import already exists in routes/api.php");
            return;
        }

        if (preg_match('/^<\?php\s*/', $content)) {
            $content = preg_replace(
                '/^<\?php\s*/',
                "<?php\n\n{$import}\n",
                $content,
                1
            );
        } else {
            $content = "<?php\n\n{$import}\n\n" . $content;
        }

        File::put($apiRoutesPath, $content);
        $this->info('Controller import appended to routes/api.php');
    }

    protected function appendRoutesToApiGroup(string $apiRoutesPath, string $entity, string $table, string $entityVar): void
    {
        $content = File::get($apiRoutesPath);

        $routeCheck = "Route::get('{$table}'";
        if (Str::contains($content, $routeCheck)) {
            $this->line("REST routes for {$entity} already exist in routes/api.php");
            return;
        }

        $routesBlock = "\n    //REST PARA " . Str::upper($entity) . "\n"
            . "    Route::get('{$table}', [{$entity}Controller::class, 'index']);\n"
            . "    Route::post('{$table}', [{$entity}Controller::class, 'store']);\n"
            . "    Route::get('{$table}/{{$entityVar}}', [{$entity}Controller::class, 'show']);\n"
            . "    Route::put('{$table}/{{$entityVar}}', [{$entity}Controller::class, 'update']);\n"
            . "    Route::patch('{$table}/{{$entityVar}}', [{$entity}Controller::class, 'update']);\n"
            . "    Route::delete('{$table}/{{$entityVar}}', [{$entity}Controller::class, 'destroy']);\n";

        $pattern = "/Route::prefix\(config\('api\.version'\)\)->group\(function\s*\(\)\s*\{/";
        if (!preg_match($pattern, $content, $matches, PREG_OFFSET_CAPTURE)) {
            $this->error("Could not find Route::prefix(config('api.version'))->group(function () { ... }) in routes/api.php");
            return;
        }

        $groupStartPos = $matches[0][1];
        $groupOpenBracePos = strpos($content, '{', $groupStartPos);

        if ($groupOpenBracePos === false) {
            $this->error('Could not locate opening brace for api version group.');
            return;
        }

        $groupCloseBracePos = $this->findMatchingBracePosition($content, $groupOpenBracePos);

        if ($groupCloseBracePos === null) {
            $this->error('Could not locate closing brace for api version group.');
            return;
        }

        $updated = substr($content, 0, $groupCloseBracePos)
            . $routesBlock
            . substr($content, $groupCloseBracePos);

        File::put($apiRoutesPath, $updated);
        $this->info('REST routes appended inside api version group');
    }

    protected function findMatchingBracePosition(string $content, int $openBracePos): ?int
    {
        $length = strlen($content);
        $depth = 0;

        for ($i = $openBracePos; $i < $length; $i++) {
            if ($content[$i] === '{') {
                $depth++;
            } elseif ($content[$i] === '}') {
                $depth--;

                if ($depth === 0) {
                    return $i;
                }
            }
        }

        return null;
    }

    protected function getModelStub(string $entity, string $table): string
    {
        return <<<PHP
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class {$entity} extends Model
{
    protected \$connection = 'digitour_db';

    protected \$table = '{$table}';

    protected \$fillable = [
        //
    ];
}

PHP;
    }

    protected function getControllerStub(string $entity, string $entityVar): string
    {
        return <<<PHP
<?php

namespace App\Http\Controllers;

use App\Http\Requests\Store{$entity}Request;
use App\Http\Requests\Update{$entity}Request;
use App\Models\\{$entity};

class {$entity}Controller extends BaseApiController
{
    public function index()
    {
        return \$this->success([], '{$entity} list retrieved successfully.');
    }

    public function store(Store{$entity}Request \$request)
    {
        return \$this->success(null, '{$entity} created successfully.', 201);
    }

    public function show({$entity} \${$entityVar})
    {
        return \$this->success(\${$entityVar}, '{$entity} retrieved successfully.');
    }

    public function update(Update{$entity}Request \$request, {$entity} \${$entityVar})
    {
        return \$this->success(\${$entityVar}, '{$entity} updated successfully.');
    }

    public function destroy({$entity} \${$entityVar})
    {
        return \$this->success(null, '{$entity} deleted successfully.');
    }
}

PHP;
    }

    protected function getStoreRequestStub(string $entity): string
    {
        return <<<PHP
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class Store{$entity}Request extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            //
        ];
    }
}

PHP;
    }

    protected function getUpdateRequestStub(string $entity): string
    {
        return <<<PHP
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class Update{$entity}Request extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            //
        ];
    }
}

PHP;
    }

    protected function getMigrationStub(string $table): string
    {
        return <<<PHP
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::connection('digitour_db')->create('{$table}', function (Blueprint \$table) {
            \$table->id();

            // Entity fields

            \$table->boolean('softdeleted')->default(false);
            \$table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::connection('digitour_db')->dropIfExists('{$table}');
    }
};

PHP;
    }

    protected function getSeederStub(string $entity): string
    {
        return <<<PHP
<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class {$entity}Seeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        //
    }
}

PHP;
    }
}