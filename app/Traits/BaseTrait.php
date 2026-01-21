<?php

namespace App\Traits;

use App\Exports\GeneralExport;
use App\Repositories\UsersMenuRepository;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;
use Spatie\Permission\Exceptions\PermissionDoesNotExist;
use Yajra\DataTables\Facades\DataTables;

trait BaseTrait
{
    use SupportBaseTrait;
    private $controllerName;
    private $titlePage;
    private $route;
    private $kode_menu;
    private $kode_second_menu = '';
    private $permission_main;
    private $commonData       = [];
    private $check_permission = true;

    public function initialize()
    {
        $usersMenuRepository   = app(UsersMenuRepository::class);
        $this->controllerName  = $this->getControllerName();
        $this->route           = $this->convertToDashSeparated($this->controllerName);
        $this->kode_menu       = strtoupper($this->convertToDashSeparated($this->controllerName));
        $this->permission_main = $this->convertToTitle($this->controllerName);
        $this->titlePage       = @$usersMenuRepository->getCacheByKode($this->kode_menu)->nama ?? $this->convertToTitle($this->controllerName);
        $this->commonData      = [
            'titlePage'        => $this->titlePage,
            'route'            => $this->route,
            'kode_first_menu'  => $this->kode_menu,
            'kode_second_menu' => $this->kode_second_menu,
            'permission_main'  => $this->permission_main,
        ];
    }

    public function index()
    {
        $data = $this->buildViewData();
        $data = $this->repository->customIndex($data);
        return inertia('modules/' . $this->route . '/Index', $data);
    }

    public function create()
    {
        $this->repository->customProperty(__FUNCTION__);
        $data = $this->buildViewData(['item' => null]);
        $data = $this->repository->customCreateEdit($data);
        
        return $this->renderView('Create', $data);
    }

    public function edit($id = '')
    {
        $this->repository->customProperty(__FUNCTION__, ['id' => $id]);
        $item = $this->repository->getById($id);
        $data = $this->buildViewData(['item' => $item]);
        $data = $this->repository->customCreateEdit($data, $item);
        
        return $this->renderView('Edit', $data);
    }

    public function show($id = '')
    {
        $this->repository->customProperty(__FUNCTION__, ['id' => $id]);
        $item = $this->repository->getById($id);
        $data = $this->buildViewData(['item' => $item]);
        $data = $this->repository->customShow($data, $item);
        
        return inertia("modules/{$this->route}/Show", $data);
    }

    public function store(Request $request)
    {
        try {
            $this->request = $request;
            $this->repository->customProperty(__FUNCTION__);
            
            $data = $this->validateAndPrepareData();
            $data = $this->processBeforeCallback($data, 'store');
            
            $model = $this->repository->create($data);
            
            if (!($model instanceof Model)) {
                return $model;
            }
            
            return $this->redirectWithSuccess('success_add');
                
        } catch (ValidationException $e) {
            return $this->handleValidationError($e);
        } catch (\RuntimeException $e) {
            return redirect()->back()
                ->with('error', $e->getMessage())
                ->withInput();
        } catch (\Exception $e) {
            return $this->handleException($e, 'Store', 'menyimpan');
        }
    }

    protected function getValidationRules()
    {
        if (method_exists($this->request, 'rules')) {
            return $this->request->rules();
        }
        return [];
    }

    public function update()
    {
        try {
            $this->repository->customProperty(__FUNCTION__, ['id' => $this->request->id]);
            
            $data = $this->validateAndPrepareData();
            $data = $this->processBeforeCallback($data, 'update');
            
            $model = $this->repository->update($this->request->id, $data);
            
            if (!($model instanceof Model)) {
                return $model;
            }
            
            return $this->redirectWithSuccess('success_update');
                
        } catch (ValidationException $e) {
            return $this->handleValidationError($e);
        } catch (\RuntimeException $e) {
            return redirect()->back()
                ->with('error', $e->getMessage())
                ->withInput();
        } catch (\Exception $e) {
            return $this->handleException($e, 'Update', 'memperbarui', ['id' => $this->request->id ?? null]);
        }
    }

    public function destroy($id)
    {
        try {
            $this->repository->customProperty(__FUNCTION__, ['id' => $id]);
            $model    = $this->repository->delete($id);
            $callback = $this->repository->callbackAfterDelete($model, $id);
            
            if (!($callback instanceof Model)) {
                return $callback;
            }
            
            return $this->redirectWithSuccess('success_delete');
                
        } catch (ModelNotFoundException $e) {
            return redirect()->route($this->route . '.index')
                ->with('error', 'Data tidak ditemukan.');
        } catch (\Exception $e) {
            return $this->handleException($e, 'Delete', 'menghapus', ['id' => $id], false);
        }
    }

    public function destroy_selected(Request $request)
    {
        try {
            $request->validate([
                'ids' => 'required|array|min:1',
                'ids.*' => 'required|integer',
            ]);

            $model = $this->repository->delete_selected($request->ids);
            $callback = $this->repository->callbackAfterDeleteSelected($model, $request->id);
            
            if (!($callback instanceof Model)) {
                return $callback;
            }

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Data berhasil dihapus.',
                ]);
            }

            return $this->redirectWithSuccess('success_delete');
                
        } catch (ValidationException $e) {
            return $this->handleValidationError($e, $request);
        } catch (\Throwable $e) {
            return $this->handleException($e, 'Delete selected', 'menghapus', ['ids' => $request->ids ?? []], false, $request);
        }
    }


    public function table()
    {
        $request = ['orderDefault' => request()->input('order')];
        $permissions = $this->getTablePermissions();
        
        $data = $this->repository->getDataTable($request);
        $table = DataTables::of($data)
            ->addColumn('options', function ($d) use ($permissions) {
                return view($this->route . '.buttons', array_merge(
                    compact('d'),
                    ['route' => $this->route, 'permission_main' => $this->permission_main],
                    $permissions
                ));
            });
        
        $table = $this->repository->customTable($table, ['route' => $this->route], $request);
        
        return $table->make(true);
    }

    public function export()
    {
        return Excel::download(new GeneralExport($this->repository->getInstanceModel(), request()->all()), $this->titlePage . '.xlsx');
    }

    /**
     * Build view data with common data and permissions
     */
    private function buildViewData(array $additional = []): array
    {
        $data = array_merge($this->commonData, $additional);
        
        if ($this->check_permission) {
            $data = array_merge($data, $this->getPermission());
        }
        
        return $data;
    }

    /**
     * Render view with data validation
     */
    private function renderView(string $view, $data)
    {
        if (!is_array($data)) {
            return $data;
        }
        
        return inertia("modules/{$this->route}/{$view}", $data);
    }

    /**
     * Validate and prepare data from request
     */
    private function validateAndPrepareData(): array
    {
        $this->request->validate($this->getValidationRules());
        return $this->request->all();
    }

    /**
     * Process before callback and handle errors
     */
    private function processBeforeCallback(array $data, string $method): array
    {
        $before = $this->repository->callbackBeforeStoreOrUpdate($data, $method);
        
        if ($before['error'] != 0) {
            throw new \RuntimeException($before['message']);
        }
        
        return $before['data'];
    }

    /**
     * Redirect with success message
     */
    private function redirectWithSuccess(string $messageKey)
    {
        return redirect()->route($this->route . '.index')
            ->with('success', trans("message.{$messageKey}"));
    }

    /**
     * Handle validation errors
     */
    private function handleValidationError(ValidationException $e, Request $request = null)
    {
        if ($request && ($request->ajax() || $request->wantsJson())) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal.',
                'errors'  => $e->errors(),
            ], 422);
        }
        
        return redirect()->back()
            ->withErrors($e->errors())
            ->withInput();
    }

    /**
     * Handle exceptions with logging
     */
    private function handleException(\Exception $e, string $action, string $actionId, array $context = [], bool $back = true, Request $request = null)
    {
        \Log::error("{$action} error in " . get_class($this), array_merge([
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString(),
            'route' => $this->route,
        ], $context));

        if ($request && ($request->ajax() || $request->wantsJson())) {
            return response()->json([
                'success' => false,
                'message' => "Gagal {$actionId} data. Silakan coba lagi.",
                'error'   => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }

        $redirect = $back 
            ? redirect()->back()->withInput()
            : redirect()->route($this->route . '.index');
            
        return $redirect->with('error', "Terjadi kesalahan saat {$actionId} data. Silakan coba lagi.");
    }

    /**
     * Get permissions for table actions
     */
    private function getTablePermissions(): array
    {
        $role = getRole(Auth::user()->current_role_id);
        if (!$role) {
            return [
                'permission_create' => false,
                'permission_detail' => false,
                'permission_edit' => false,
                'permission_delete' => false,
            ];
        }

        $permissionMain = $this->permission_main;
        $permissions = ['Add', 'Detail', 'Edit', 'Delete'];
        
        $result = [];
        foreach ($permissions as $permission) {
            $key = 'permission_' . strtolower($permission);
            try {
                $result[$key] = $role->hasPermissionTo("{$permissionMain} {$permission}");
            } catch (PermissionDoesNotExist $e) {
                $result[$key] = false;
            }
        }
        
        return $result;
    }

    /**
     * Get permission data for views
     */
    private function getPermission(): array
    {
        $permissionMain = $this->permission_main;
        $defaultPermissions = [
            'Add' => false,
            'Edit' => false,
            'Delete' => false,
            'Detail' => false,
            'Tabel' => false,
            'View Tabel' => false,
            'Input Uang' => false,
            'Approve' => false,
            'Reject' => false,
            'Rekap' => false,
        ];
        
        if (!Auth::check() || !Auth::user()->current_role_id) {
            return ['can' => $defaultPermissions];
        }
        
        return [
            'can' => [
                'Add'        => checkPermission("{$permissionMain} Add"),
                'Edit'       => checkPermission("{$permissionMain} Edit"),
                'Delete'     => checkPermission("{$permissionMain} Delete"),
                'Detail'     => checkPermission("{$permissionMain} Detail"),
                'Tabel'      => checkPermission("{$permissionMain} Tabel"),
                'View Tabel' => checkPermission("{$permissionMain} View Tabel"),
                'Input Uang' => checkPermission("{$permissionMain} Input Uang"),
                'Approve'    => checkPermission("{$permissionMain} Approve"),
                'Reject'     => checkPermission("{$permissionMain} Reject"),
                'Rekap'      => checkPermission("{$permissionMain} Rekap"),
            ],
        ];
    }
}
