<?php

namespace App\Http\Controllers;

use App\Services\InstallationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Throwable;

class InstallController extends Controller
{
    public function __construct(
        private readonly InstallationService $installation,
    ) {}

    public function index(Request $request): View
    {
        abort_if($this->installation->isInstalled(), 404);

        return view('install.index', [
            'requirements' => $this->installation->checkRequirements(),
            'defaults' => [
                'app_name' => config('app.name', 'Turnoges'),
                'app_url' => $request->getSchemeAndHttpHost(),
                'db_connection' => config('database.default', 'mysql'),
                'db_host' => config('database.connections.mysql.host', 'localhost'),
                'db_port' => (string) config('database.connections.mysql.port', '3306'),
                'db_database' => config('database.default') === 'mysql'
                    ? config('database.connections.mysql.database', '')
                    : database_path('database.sqlite'),
                'db_username' => config('database.connections.mysql.username', ''),
            ],
        ]);
    }

    public function testDatabase(Request $request): JsonResponse
    {
        abort_if($this->installation->isInstalled(), 404);

        $validated = $request->validate([
            'db_connection' => ['required', Rule::in(['mysql', 'sqlite'])],
            'db_host' => [
                'nullable',
                'string',
                'max:255',
                'regex:/^[A-Za-z0-9.\-:]+$/',
                Rule::requiredIf($request->input('db_connection') === 'mysql'),
            ],
            'db_port' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'db_database' => [
                'nullable',
                'string',
                'max:255',
                'regex:/^[^\r\n\0]+$/',
                Rule::requiredIf($request->input('db_connection') === 'mysql'),
            ],
            'db_username' => [
                'nullable',
                'string',
                'max:255',
                'regex:/^[^\r\n\0]*$/',
                Rule::requiredIf($request->input('db_connection') === 'mysql'),
            ],
            'db_password' => ['nullable', 'string', 'max:255', 'regex:/^[^\r\n\0]*$/'],
        ]);

        try {
            $this->installation->testDatabaseConnection($validated);

            return response()->json([
                'ok' => true,
                'message' => 'Conexión establecida correctamente con la base de datos.',
            ]);
        } catch (Throwable $exception) {
            Log::warning('Error probando conexión BD durante /instalar', [
                'error' => $exception->getMessage(),
            ]);

            return response()->json([
                'ok' => false,
                'message' => 'No se pudo conectar con la base de datos. Revisa el servidor, puerto, nombre, usuario y contraseña.',
            ], 422);
        }
    }

    public function store(Request $request): RedirectResponse
    {
        abort_if($this->installation->isInstalled(), 404);

        $validated = $request->validate([
            'app_name' => ['required', 'string', 'max:80', 'regex:/^[^\r\n\0]+$/'],
            'app_url' => ['required', 'url:http,https', 'max:255', 'regex:/^[^\r\n\0]+$/'],
            'db_connection' => ['required', Rule::in(['mysql', 'sqlite'])],
            'db_host' => [
                'nullable',
                'string',
                'max:255',
                'regex:/^[A-Za-z0-9.\-:]+$/',
                Rule::requiredIf($request->input('db_connection') === 'mysql'),
            ],
            'db_port' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'db_database' => [
                'nullable',
                'string',
                'max:255',
                'regex:/^[^\r\n\0]+$/',
                Rule::requiredIf($request->input('db_connection') === 'mysql'),
            ],
            'db_username' => [
                'nullable',
                'string',
                'max:255',
                'regex:/^[^\r\n\0]*$/',
                Rule::requiredIf($request->input('db_connection') === 'mysql'),
            ],
            'db_password' => ['nullable', 'string', 'max:255', 'regex:/^[^\r\n\0]*$/'],
            'backup_password' => ['nullable', 'string', 'min:8', 'max:120', 'regex:/^[^\r\n\0]+$/'],
            'admin_name' => ['required', 'string', 'max:120'],
            'admin_email' => ['required', 'string', 'lowercase', 'email', 'max:255'],
            'admin_password' => ['required', 'confirmed', Password::defaults()],
        ]);

        try {
            $writeEnv = ! app()->runningUnitTests();
            $this->installation->install($validated, $writeEnv);

            return redirect()
                ->route('login')
                ->with('status', 'Turnoges se ha instalado correctamente. Ya puedes iniciar sesión con tu cuenta de administrador.');
        } catch (Throwable $exception) {
            Log::error('Error durante la instalación web de Turnoges', [
                'error' => $exception->getMessage(),
            ]);

            return back()
                ->withInput($request->except(['db_password', 'backup_password', 'admin_password', 'admin_password_confirmation']))
                ->withErrors(['install' => 'No se pudo completar la instalación. Revisa los datos de conexión y los permisos de escritura del servidor.']);
        }
    }
}
