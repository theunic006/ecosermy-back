<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\RoleController;
use App\Http\Controllers\Api\EmpleadoController;
use App\Http\Controllers\Api\AreaController;
use App\Http\Controllers\Api\CargoController;
use App\Http\Controllers\Api\TurnoController;
use App\Http\Controllers\Api\TareoController;
use App\Http\Controllers\Api\PlanillaController;
use App\Http\Controllers\Api\ConceptoController;
use App\Http\Controllers\Api\PeriodoController;
use App\Http\Controllers\Api\ReporteController;
use App\Http\Controllers\Api\ConfiguracionController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\SistemaPensionController;
use App\Http\Controllers\Api\QuintaCategoriaController;
use App\Http\Controllers\Api\GratificacionController;
use App\Http\Controllers\Api\ContratoHistorialController;
use App\Http\Controllers\Api\AdelantoController;
use App\Http\Controllers\Api\DescuentoJudicialController;
use App\Http\Controllers\Api\FormatoController;
use App\Http\Controllers\Api\LiquidacionController;
use App\Http\Controllers\Api\VacacionesController;
use App\Http\Controllers\Api\HistorialLaboralController;
use App\Http\Controllers\Api\BoletaController;
use App\Http\Controllers\Api\VacacionesCobroController;
use App\Http\Controllers\Api\ActividadLogController;
use App\Http\Controllers\Api\ContratoDocumentoController;
use App\Http\Controllers\Api\EmpleadoDocumentoController;
use App\Http\Controllers\Api\ConceptoEmpleadoController;
use App\Http\Controllers\Api\AmonestacionController;
use App\Http\Controllers\Api\ContratoUnidadController;
use App\Http\Controllers\Api\BackupController;
use App\Http\Controllers\Api\FichaPersonalController;
use App\Http\Controllers\Api\SueldosPeriodoController;

// Rutas públicas
Route::post('/login', [AuthController::class, 'login']);
Route::get('/directorio-empleados', [EmpleadoController::class, 'directorio']);

// Rutas públicas con rate limit (10 intentos / 5 minutos por IP) — Opción 1
Route::middleware('throttle:10,5')->group(function () {
    Route::get('/boleta-publica', [BoletaController::class, 'boletaPublica']);
    Route::get('/visitante/meses', [BoletaController::class, 'visitanteMeses']);
});

// PDF con autenticación por token en query string (window.open no envía headers)
Route::get('/liquidaciones/{id}/pdf', [LiquidacionController::class, 'generarPDF']);

// Rutas protegidas
Route::middleware('auth:sanctum')->group(function () {

    // Auth (acceso para todos los autenticados)
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::middleware('permission:usuarios.editar')->post('/logout-all', [AuthController::class, 'logoutAll']);
    Route::get('/me', [AuthController::class, 'me']);
    Route::put('/change-password', [AuthController::class, 'changePassword']);

    // Catálogos de referencia (lectura sin permisos, para selects/dropdowns)
    Route::prefix('catalogos')->group(function () {
        Route::get('/areas', [AreaController::class, 'index']);
        Route::get('/cargos', [CargoController::class, 'index']);
        Route::get('/turnos', [TurnoController::class, 'index']);
        Route::get('/afps', [ConfiguracionController::class, 'afps']);
        Route::get('/sistemas-pensiones', [SistemaPensionController::class, 'index']);
    });

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index']);
    Route::get('/dashboard/ranking-leyendas', [DashboardController::class, 'rankingLeyendas']);
    Route::get('/dashboard/por-unidad', [DashboardController::class, 'porUnidad']);
    Route::get('/dashboard/estadisticas', [DashboardController::class, 'estadisticas']);
    Route::get('/dashboard/ranking-amonestaciones', [DashboardController::class, 'rankingAmonestaciones']);

    // Gestión de Usuarios (requiere permiso usuarios.*)
    Route::middleware('permission:usuarios.ver')->group(function () {
        Route::get('/users', [UserController::class, 'index']);
        Route::get('/users/{user}', [UserController::class, 'show']);
    });
    Route::middleware('permission:usuarios.crear')->post('/users', [UserController::class, 'store']);
    Route::middleware('permission:usuarios.editar')->group(function () {
        Route::put('/users/{user}', [UserController::class, 'update']);
        Route::patch('/users/{user}/toggle-status', [UserController::class, 'toggleStatus']);
        Route::post('/users/{user}/logout', [UserController::class, 'logoutUser']);
    });
    Route::middleware('permission:usuarios.eliminar')->delete('/users/{user}', [UserController::class, 'destroy']);

    // Roles y Permisos
    Route::middleware('permission:roles.ver')->group(function () {
        Route::get('/roles', [RoleController::class, 'index']);
        Route::get('/roles/{role}', [RoleController::class, 'show']);
        Route::get('/permissions', [RoleController::class, 'permissions']);
    });
    Route::middleware('permission:roles.crear')->post('/roles', [RoleController::class, 'store']);
    Route::middleware('permission:roles.editar')->put('/roles/{role}', [RoleController::class, 'update']);
    Route::middleware('permission:roles.eliminar')->delete('/roles/{role}', [RoleController::class, 'destroy']);

    // Catálogos (requiere permiso del módulo correspondiente)
    Route::middleware('permission:areas.ver')->get('/areas', [AreaController::class, 'index']);
    Route::middleware('permission:areas.crear')->post('/areas', [AreaController::class, 'store']);
    Route::middleware('permission:areas.editar')->put('/areas/{area}', [AreaController::class, 'update']);
    Route::middleware('permission:areas.eliminar')->delete('/areas/{area}', [AreaController::class, 'destroy']);

    Route::middleware('permission:cargos.ver')->get('/cargos', [CargoController::class, 'index']);
    Route::middleware('permission:cargos.crear')->post('/cargos', [CargoController::class, 'store']);
    Route::middleware('permission:cargos.editar')->put('/cargos/{cargo}', [CargoController::class, 'update']);
    Route::middleware('permission:cargos.eliminar')->delete('/cargos/{cargo}', [CargoController::class, 'destroy']);

    Route::apiResource('turnos', TurnoController::class);
    Route::apiResource('conceptos', ConceptoController::class);

    // Conceptos de empleado (lista dinámica para el campo concepto)
    Route::get('/conceptos-empleado', [ConceptoEmpleadoController::class, 'index']);
    Route::post('/conceptos-empleado', [ConceptoEmpleadoController::class, 'store']);
    Route::delete('/conceptos-empleado', [ConceptoEmpleadoController::class, 'destroy']);

    // Empleados
    Route::middleware('permission:empleados.ver')->group(function () {
        Route::get('/empleados/plantilla/descargar', [EmpleadoController::class, 'descargarPlantilla']);
        Route::get('/empleados', [EmpleadoController::class, 'index']);
        Route::get('/empleados/{empleado}', [EmpleadoController::class, 'show']);
        Route::get('/empleados-vigentes', [EmpleadoController::class, 'vigentes']);
        Route::get('/empleados-cesados', [EmpleadoController::class, 'cesados']);
        Route::get('/empleados-cesados-por-mes', [EmpleadoController::class, 'cesadosPorMes']);
        Route::get('/empleados-sctr', [EmpleadoController::class, 'vigentesSctr']);
        Route::get('/empleados/buscar/{termino}', [EmpleadoController::class, 'buscar']);
    });
    Route::middleware('permission:empleados.crear')->post('/empleados', [EmpleadoController::class, 'store']);
    Route::middleware('permission:empleados.crear')->post('/empleados/importar', [EmpleadoController::class, 'importar']);
    Route::middleware('permission:empleados.editar')->group(function () {
        Route::put('/empleados/{empleado}', [EmpleadoController::class, 'update']);
        Route::patch('/empleados/{empleado}/concepto', [EmpleadoController::class, 'updateConcepto']);
        Route::patch('/empleados/{empleado}/contrato-unidad', [EmpleadoController::class, 'updateContratoUnidad']);
    });
    Route::middleware('permission:empleados.editar|tareo.registrar_cese')->put('/empleados/{empleado}/cesar', [EmpleadoController::class, 'cesar']);
    Route::middleware('permission:empleados.ver')->get('/empleados/{empleado}/historial-ceses', [EmpleadoController::class, 'historialCeses']);
    Route::middleware('permission:empleados.eliminar')->delete('/empleados/{empleado}', [EmpleadoController::class, 'destroy']);
    Route::middleware('permission:empleados.eliminar')->patch('/empleados/{empleado}/reactivar', [EmpleadoController::class, 'reactivar']);
    Route::middleware('permission:empleados.ver')->get('/empleados-inactivos', [EmpleadoController::class, 'inactivos']);

    // Amonestaciones
    Route::middleware('permission:empleados.ver')->group(function () {
        Route::get('/amonestaciones', [AmonestacionController::class, 'index']);
        Route::get('/amonestaciones/{amonestacion}', [AmonestacionController::class, 'show']);
    });
    Route::middleware('permission:empleados.editar|tareo.registrar_cese')->group(function () {
        Route::post('/amonestaciones', [AmonestacionController::class, 'store']);
        Route::put('/amonestaciones/{amonestacion}', [AmonestacionController::class, 'update']);
        Route::delete('/amonestaciones/{amonestacion}', [AmonestacionController::class, 'destroy']);
    });

    // Contratos por Unidad
    Route::middleware('permission:cargos.ver|contratos.ver')->get('/contratos-unidad', [ContratoUnidadController::class, 'index']);
    Route::middleware('permission:cargos.crear')->post('/contratos-unidad', [ContratoUnidadController::class, 'store']);
    Route::middleware('permission:cargos.editar')->put('/contratos-unidad/{contratoUnidad}', [ContratoUnidadController::class, 'update']);
    Route::middleware('permission:cargos.eliminar')->delete('/contratos-unidad/{contratoUnidad}', [ContratoUnidadController::class, 'destroy']);

    // Contratos Historial
    Route::middleware('permission:contratos.ver')->prefix('contratos-historial')->group(function () {
        Route::get('/', [ContratoHistorialController::class, 'index']);
        Route::get('/empleado/{empleadoId}', [ContratoHistorialController::class, 'porEmpleado']);
        Route::get('/firmado/{contratoId}/descargar', [ContratoHistorialController::class, 'descargarContratoFirmado']);
    });
    Route::middleware('permission:contratos.editar')->prefix('contratos-historial')->group(function () {
        Route::post('/', [ContratoHistorialController::class, 'store']);
        Route::put('/{id}', [ContratoHistorialController::class, 'update']);
        Route::put('/actualizar-renovacion/{contratoId}', [ContratoHistorialController::class, 'actualizarRenovacion']);
        Route::delete('/{id}', [ContratoHistorialController::class, 'destroy']);
        Route::post('/recontratar', [ContratoHistorialController::class, 'recontratar']);
        Route::post('/generar-existente', [ContratoHistorialController::class, 'generarHistorialExistente']);
        Route::post('/no-renovar/{empleadoId}', [ContratoHistorialController::class, 'noRenovar']);
        Route::post('/reactivar/{contratoId}', [ContratoHistorialController::class, 'reactivar']);
        Route::post('/subir-firmado/{contratoId}', [ContratoHistorialController::class, 'subirContratoFirmado']);
    });

    // Tareo / Asistencia
    Route::middleware('permission:tareo.ver')->prefix('tareo')->group(function () {
        Route::get('/{mes}/{anio}', [TareoController::class, 'obtenerMes']);
        Route::get('/{mes}/{anio}/area/{area_id}', [TareoController::class, 'obtenerMesPorArea']);
        Route::get('/resumen/{mes}/{anio}', [TareoController::class, 'resumenMensual']);
        Route::get('/empleado/{empleado_id}/{mes}/{anio}', [TareoController::class, 'tareoEmpleado']);
    });
    Route::middleware('permission:tareo.editar')->prefix('tareo')->group(function () {
        Route::post('/registrar', [TareoController::class, 'registrarAsistencia']);
        Route::post('/registrar-masivo', [TareoController::class, 'registrarMasivo']);
        Route::post('/eliminar-masivo', [TareoController::class, 'eliminarMasivo']);
        Route::put('/actualizar/{id}', [TareoController::class, 'actualizar']);
        Route::post('/extras', [TareoController::class, 'guardarExtras']);
        Route::post('/horas-extra-detalles', [TareoController::class, 'guardarHorasExtraDetalles']);
        Route::post('/adelanto-detalles', [TareoController::class, 'guardarAdelantoDetalles']);
        Route::post('/actualizar-totales', [TareoController::class, 'actualizarTotales']);
        Route::post('/acumular-dias', [TareoController::class, 'acumularDias']);
        Route::post('/usar-dias-acumulados', [TareoController::class, 'usarDiasAcumulados']);
    });

    // Períodos
    Route::apiResource('periodos', PeriodoController::class);
    Route::put('/periodos/{periodo}/cerrar', [PeriodoController::class, 'cerrar']);
    Route::put('/periodos/{periodo}/abrir', [PeriodoController::class, 'abrir']);

    // Planilla
    Route::middleware('permission:planilla.ver')->prefix('planilla')->group(function () {
        Route::get('/', [PlanillaController::class, 'index']);
        Route::get('/detalle/{planilla_id}', [PlanillaController::class, 'detalle']);
        Route::get('/boleta/{detalle_id}', [PlanillaController::class, 'generarBoleta']);
        Route::get('/{mes}/{anio}', [PlanillaController::class, 'obtener']);
    });
    Route::middleware('permission:planilla.editar')->prefix('planilla')->group(function () {
        Route::post('/calcular', [PlanillaController::class, 'calcular']);
        Route::put('/ajustar/{detalle_id}', [PlanillaController::class, 'ajustarDetalle']);
        Route::post('/aprobar', [PlanillaController::class, 'aprobar']);
    });

    // Reportes
    Route::middleware('permission:reportes.ver')->prefix('reportes')->group(function () {
        Route::get('/excel/tareo/{mes}/{anio}', [ReporteController::class, 'exportarTareo']);
        Route::get('/excel/planilla/{mes}/{anio}', [ReporteController::class, 'exportarPlanilla']);
        Route::get('/pdf/boleta/{empleado_id}/{mes}/{anio}', [ReporteController::class, 'boletaPDF']);
        Route::get('/pdf/planilla/{mes}/{anio}', [ReporteController::class, 'planillaPDF']);
        Route::get('/cesados/{mes}/{anio}', [ReporteController::class, 'reporteCesados']);
        Route::get('/plame/{mes}/{anio}', [ReporteController::class, 'exportarPLAME']);
    });

    // Configuración
    Route::middleware('permission:configuracion.ver')->prefix('configuracion')->group(function () {
        Route::get('/', [ConfiguracionController::class, 'index']);
        Route::get('/tipos-jornada', [ConfiguracionController::class, 'tiposJornada']);
        Route::get('/tipos-incidencia', [ConfiguracionController::class, 'tiposIncidencia']);
        Route::get('/afps', [ConfiguracionController::class, 'afps']);
    });
    Route::middleware('permission:configuracion.editar')->prefix('configuracion')->group(function () {
        Route::put('/', [ConfiguracionController::class, 'update']);
        Route::put('/afps/{id}', [ConfiguracionController::class, 'updateAfp']);
    });

    // Historial de Actividad
    Route::middleware('permission:historial.ver')->prefix('historial')->group(function () {
        Route::get('/usuarios', [ActividadLogController::class, 'usuarios']);
        Route::get('/sistema', [ActividadLogController::class, 'sistema']);
        Route::get('/modulos', [ActividadLogController::class, 'modulos']);
        Route::get('/estadisticas', [ActividadLogController::class, 'estadisticas']);
        Route::get('/{log}', [ActividadLogController::class, 'show']);
    });

    // Sistemas de Pensiones
    Route::middleware('permission:pensiones.ver')->get('/sistemas-pensiones', [SistemaPensionController::class, 'index']);
    Route::middleware('permission:pensiones.editar')->group(function () {
        Route::post('/sistemas-pensiones', [SistemaPensionController::class, 'store']);
        Route::put('/sistemas-pensiones/{sistema}', [SistemaPensionController::class, 'update']);
        Route::delete('/sistemas-pensiones/{sistema}', [SistemaPensionController::class, 'destroy']);
    });

    // UIT
    Route::middleware('permission:uit.ver')->get('/uit', [QuintaCategoriaController::class, 'indexUit']);
    Route::middleware('permission:uit.editar')->prefix('uit')->group(function () {
        Route::post('/', [QuintaCategoriaController::class, 'storeUit']);
        Route::put('/{id}', [QuintaCategoriaController::class, 'updateUit']);
        Route::delete('/{id}', [QuintaCategoriaController::class, 'destroyUit']);
    });

    // Quinta Categoría / Simulador
    Route::middleware('permission:simulaciones.ver')->prefix('quinta-categoria')->group(function () {
        Route::post('/simular', [QuintaCategoriaController::class, 'simular']);
        Route::get('/', [QuintaCategoriaController::class, 'index']);
        Route::post('/', [QuintaCategoriaController::class, 'store']);
        Route::get('/{anio}', [QuintaCategoriaController::class, 'show']);
    });

    // Gratificaciones
    Route::prefix('gratificaciones')->group(function () {
        Route::get('/', [GratificacionController::class, 'index']);
        Route::post('/calcular', [GratificacionController::class, 'calcular']);
        Route::put('/{id}/pagar', [GratificacionController::class, 'marcarPagada']);
        Route::get('/empleado/{empleadoId}/{anio}', [GratificacionController::class, 'porEmpleado']);
    });

    // Descuentos Judiciales
    Route::prefix('descuentos-judiciales')->group(function () {
        Route::get('/empleado/{empleadoId}', [DescuentoJudicialController::class, 'porEmpleado']);
        Route::post('/', [DescuentoJudicialController::class, 'store']);
        Route::put('/{id}', [DescuentoJudicialController::class, 'update']);
        Route::delete('/{id}', [DescuentoJudicialController::class, 'destroy']);
    });

    // Adelantos
    Route::prefix('adelantos')->group(function () {
        Route::get('/empleado/{empleadoId}', [AdelantoController::class, 'porEmpleado']);
        Route::post('/', [AdelantoController::class, 'store']);
        Route::put('/{id}', [AdelantoController::class, 'update']);
        Route::get('/pagos/{empleadoId}/{mes}/{anio}', [AdelantoController::class, 'pagosPorPeriodo']);
        Route::delete('/{id}', [AdelantoController::class, 'destroy']);
    });

    // Formato AFP Net
    Route::middleware('permission:formato.ver')->get('/formato/{mes}/{anio}', [FormatoController::class, 'afpnet']);

    // Liquidaciones
    Route::middleware('permission:liquidaciones.ver')->prefix('liquidaciones')->group(function () {
        Route::get('/', [LiquidacionController::class, 'index']);
        Route::get('/{id}', [LiquidacionController::class, 'show']);
    });
    Route::middleware('permission:liquidaciones.editar')->prefix('liquidaciones')->group(function () {
        Route::post('/calcular', [LiquidacionController::class, 'calcular']);
        Route::put('/{id}', [LiquidacionController::class, 'update']);
        Route::put('/{id}/aprobar', [LiquidacionController::class, 'aprobar']);
        Route::put('/{id}/pagar', [LiquidacionController::class, 'pagar']);
    });
    Route::middleware('permission:liquidaciones.eliminar')->delete('/liquidaciones/{id}', [LiquidacionController::class, 'destroy']);

    // Vacaciones
    Route::middleware('permission:vacaciones.ver')->prefix('vacaciones')->group(function () {
        Route::get('/resumen', [VacacionesController::class, 'resumen']);
        Route::get('/empleado/{empleadoId}', [VacacionesController::class, 'detalleEmpleado']);
        Route::get('/registros-todos', [VacacionesController::class, 'registrosTodos']);
        Route::get('/registros-empleado/{empleadoId}', [VacacionesController::class, 'registrosEmpleado']);
    });
    Route::middleware('permission:vacaciones.editar')->prefix('vacaciones')->group(function () {
        Route::post('/registros', [VacacionesController::class, 'storeRegistro']);
        Route::put('/registros/{id}', [VacacionesController::class, 'updateRegistro']);
        Route::delete('/registros/{id}', [VacacionesController::class, 'destroyRegistro']);
    });

    // Boletas (gestión admin)
    Route::middleware('permission:boletas.ver')->prefix('boletas')->group(function () {
        Route::get('/listar/{mes}/{anio}', [BoletaController::class, 'listar']);
        Route::get('/empleado/{empleado_id}/{mes}/{anio}', [BoletaController::class, 'obtener']);
        Route::get('/masivo/{mes}/{anio}', [BoletaController::class, 'masivo']);
    });

    // Historial Laboral Previo
    Route::prefix('historial-laboral')->group(function () {
        Route::get('/{empleadoId}', [HistorialLaboralController::class, 'indexHistorial']);
        Route::post('/{empleadoId}', [HistorialLaboralController::class, 'storeHistorial']);
        Route::put('/registro/{id}', [HistorialLaboralController::class, 'updateHistorial']);
        Route::delete('/registro/{id}', [HistorialLaboralController::class, 'destroyHistorial']);
    });

    // Vacaciones Control
    Route::prefix('vacaciones-control')->group(function () {
        Route::get('/{empleadoId}', [HistorialLaboralController::class, 'indexVacaciones']);
        Route::post('/{empleadoId}/generar', [HistorialLaboralController::class, 'generarPeriodos']);
        Route::put('/{id}', [HistorialLaboralController::class, 'updateVacaciones']);
        Route::delete('/{id}', [HistorialLaboralController::class, 'destroyVacaciones']);
    });

    // Vacaciones Cobro (registro de cobro de vacaciones en tareo)
    Route::prefix('vacaciones-cobro')->group(function () {
        Route::get('/{empleadoId}/{mes}/{anio}', [VacacionesCobroController::class, 'porPeriodo']);
        Route::post('/', [VacacionesCobroController::class, 'store']);
        Route::delete('/{empleadoId}/{mes}/{anio}', [VacacionesCobroController::class, 'destroy']);
    });

    // Resumen completo del empleado (antigüedad + vacaciones + beneficios)
    Route::get('/empleado-resumen/{empleadoId}', [HistorialLaboralController::class, 'resumenEmpleado']);

    // Generar Contrato Documento
    Route::middleware('permission:contratos.ver')->prefix('contrato-documento')->group(function () {
        Route::get('/datos/{empleadoId}', [ContratoDocumentoController::class, 'datosContrato']);
        Route::get('/buscar', [ContratoDocumentoController::class, 'buscarParaContrato']);
        Route::get('/proximos-vencer', [ContratoDocumentoController::class, 'contratosProximosVencer']);
    });

    // Backups de Base de Datos
    Route::middleware('permission:configuracion.ver')->prefix('backups')->group(function () {
        Route::get('/',                      [BackupController::class, 'index']);
        Route::post('/crear',                [BackupController::class, 'crear']);
        Route::get('/{filename}/descargar',  [BackupController::class, 'descargar']);
        Route::delete('/{filename}',         [BackupController::class, 'eliminar']);
    });

    // Cambios de Personal (tracking automático)
    Route::middleware('permission:cambios_personal.ver')->prefix('empleado-cambios')->group(function () {
        Route::get('/', [ContratoDocumentoController::class, 'indexCambios']);
        Route::get('/{empleadoId}', [ContratoDocumentoController::class, 'cambiosEmpleado']);
    });

    // Documentos de Empleados (PDFs: asignación familiar, DNI, CV, etc.)
    Route::middleware('permission:empleados.ver')->group(function () {
        Route::get('/empleados/{empleadoId}/documentos', [EmpleadoDocumentoController::class, 'index']);
        Route::get('/empleados/documentos/{id}/descargar', [EmpleadoDocumentoController::class, 'descargar']);
    });
    Route::middleware('permission:empleados.editar')->group(function () {
        Route::post('/empleados/{empleadoId}/documentos', [EmpleadoDocumentoController::class, 'store']);
        Route::delete('/empleados/documentos/{id}', [EmpleadoDocumentoController::class, 'destroy']);
    });

    // Ficha Personal (detalle completo del empleado)
    Route::middleware('permission:ficha_personal.ver')->get('/ficha-personal/{empleadoId}', [FichaPersonalController::class, 'show']);

    // Sueldos por Periodo (ver y editar sueldos de cada mes)
    Route::middleware('permission:planilla.ver')->get('/sueldos-periodo', [SueldosPeriodoController::class, 'index']);
    Route::middleware('permission:planilla.editar')->put('/sueldos-periodo/{detalleId}', [SueldosPeriodoController::class, 'update']);
    Route::middleware('permission:planilla.editar')->put('/sueldos-periodo-masivo', [SueldosPeriodoController::class, 'updateMasivo']);
});
