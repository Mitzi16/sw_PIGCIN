<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Call;
use Spatie\Permission\Models\Role;
use Inertia\Inertia;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use Carbon\Carbon;

class RecordController extends Controller
{
    public function index(Request $request)
    {
        /** @var \App\Models\User $currentUser */
        $currentUser = Auth::user();
        
        // 👇 VALIDACIÓN CORREGIDA
        $isSuperAdmin = $currentUser->hasRole('SuperAdmin') || $currentUser->hasRole('Super Admin');

        $targetRoles = ['Postulante', 'Revisor', 'Editor', 'Moderador', 'Conferencista', 'Tallerista', 'Staff', 'Asistente', 'Admin-Revista'];

        // 1. Obtener las convocatorias permitidas
        if ($isSuperAdmin) {
            $availableCalls = Call::orderBy('title')->get(['id', 'title']);
        } else {
            $availableCalls = $currentUser->institution_id
                ? Call::where('institution_id', $currentUser->institution_id)->orderBy('title')->get(['id', 'title'])
                : collect();
        }

        // 2. Construir la consulta base
        $query = User::role($targetRoles)
            ->with([
                'institution',
                'roles',
                'calls' => function ($q) {
                    $q->withPivot('created_at');
                }
            ]);

        // 3. Filtrar por institución (Solo si NO es SuperAdmin)
        if (!$isSuperAdmin) {
            if (!$currentUser->institution_id) {
                $query->whereRaw('1 = 0');
            } else {
                $callIds = $availableCalls->pluck('id');
                $query->whereHas('calls', function ($q) use ($callIds) {
                    $q->whereIn('calls.id', $callIds);
                });
            }
        }

        // 4. Filtros de búsqueda
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($request->filled('role')) {
            $query->role($request->input('role'));
        }

        if ($request->filled('call_id')) {
            $query->whereHas('calls', function ($q) use ($request) {
                $q->where('calls.id', $request->input('call_id'));
            });
        }

        // 5. Paginar resultados
        $records = $query->paginate(15)->withQueryString();

        // 6. Roles disponibles para el select
        $roles = Role::whereIn('name', $targetRoles)->get(['name']);

        return Inertia::render('Records/Index', [
            'records' => $records,
            'availableCalls' => $availableCalls,
            'availableRoles' => $roles,
            'filters' => $request->only(['search', 'role', 'call_id'])
        ]);
    }

    public function export(Request $request)
    {
        /** @var \App\Models\User $currentUser */
        $currentUser = Auth::user();
        
        // 👇 VALIDACIÓN CORREGIDA
        $isSuperAdmin = $currentUser->hasRole('SuperAdmin') || $currentUser->hasRole('Super Admin');

        $targetRoles = ['Postulante', 'Revisor', 'Editor', 'Moderador', 'Conferencista', 'Tallerista', 'Staff', 'Asistente', 'Admin-Revista'];

        // 1. Consulta con filtros
        $query = User::role($targetRoles)->with(['institution', 'roles', 'calls' => function($q) {
            $q->withPivot('created_at');
        }]);

        // 👇 Filtro de institución corregido
        if (!$isSuperAdmin && $currentUser->institution_id) {
            $callIds = Call::where('institution_id', $currentUser->institution_id)->pluck('id');
            $query->whereHas('calls', function ($q) use ($callIds) {
                $q->whereIn('calls.id', $callIds);
            });
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%");
            });
        }
        if ($request->filled('role')) {
            $query->role($request->input('role'));
        }
        if ($request->filled('call_id')) {
            $query->whereHas('calls', function ($q) use ($request) {
                $q->where('calls.id', $request->input('call_id'));
            });
        }

        $users = $query->get();

        // 2. Aplanar los datos (un usuario puede tener varias convocatorias)
        $data = [];
        $rowNumber = 1;
        foreach ($users as $user) {
            if ($user->calls->isEmpty()) {
                $data[] = [
                    'index' => $rowNumber++,
                    'fecha' => 'Sin fecha',
                    'nombre' => $user->name,
                    'rol' => $user->roles->pluck('name')->implode(', '),
                    'institucion' => $user->institution->name ?? 'Sin institución',
                    'convocatoria' => 'Ninguna'
                ];
            } else {
                foreach ($user->calls as $call) {
                    $data[] = [
                        'index' => $rowNumber++,
                        'fecha' => Carbon::parse($call->pivot->created_at)->format('d/m/Y H:i'),
                        'nombre' => $user->name,
                        'rol' => $user->roles->pluck('name')->implode(', '),
                        'institucion' => $user->institution->name ?? 'Sin institución',
                        'convocatoria' => $call->title
                    ];
                }
            }
        }

        $totalRegistros = count($data);

        // 3. Crear el Excel con PhpSpreadsheet
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // --- ENCABEZADO INSTITUCIONAL (Filas 1 y 2) ---
        $sheet->mergeCells('A1:F1');
        $sheet->setCellValue('A1', 'TECNOLÓGICO NACIONAL DE MÉXICO - CENIDET');
        $sheet->mergeCells('A2:F2');
        $sheet->setCellValue('A2', 'Reporte de Información Sistema Institucional');

        // Estilos del Encabezado
        $headerStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 14],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '15396F']],
        ];
        $sheet->getStyle('A1:F2')->applyFromArray($headerStyle);
        $sheet->getRowDimension(1)->setRowHeight(30);
        $sheet->getRowDimension(2)->setRowHeight(20);

        // --- METADATOS (Fila 3) ---
        $sheet->mergeCells('A3:F3');
        $fechaExportacion = now()->format('d/m/Y');
        $sheet->setCellValue('A3', "Fecha de exportación: {$fechaExportacion}  |  Total de registros: {$totalRegistros}");
        $sheet->getStyle('A3:F3')->applyFromArray([
            'font' => ['bold' => true, 'size' => 10],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E9ECEF']],
        ]);

        // --- CABECERAS DE LA TABLA (Fila 4) ---
        $headers = ['#', 'Fecha de Registro', 'Nombre', 'Rol', 'Institución', 'Convocatoria'];
        $sheet->fromArray($headers, null, 'A4');

        $tableHeaderStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '15396F']],
            'borders' => ['bottom' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'FFFFFF']]],
        ];
        $sheet->getStyle('A4:F4')->applyFromArray($tableHeaderStyle);

        // --- LLENAR DATOS (Desde la Fila 5) ---
        $row = 5;
        foreach ($data as $item) {
            $sheet->setCellValue('A' . $row, $item['index']);
            $sheet->setCellValue('B' . $row, $item['fecha']);
            $sheet->setCellValue('C' . $row, $item['nombre']);
            $sheet->setCellValue('D' . $row, $item['rol']);
            $sheet->setCellValue('E' . $row, $item['institucion']);
            $sheet->setCellValue('F' . $row, $item['convocatoria']);
            
            if ($row % 2 == 0) {
                $sheet->getStyle('A'.$row.':F'.$row)->applyFromArray([
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F8F9FA']]
                ]);
            }
            $row++;
        }

        // --- ESTILOS GENERALES DE LA TABLA ---
        $lastRow = $row - 1;
        $sheet->getStyle('A4:F' . $lastRow)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('D1D5DB');
        $sheet->getStyle('A5:A' . $lastRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // Auto-ajustar el ancho de las columnas
        foreach (range('A', 'F') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        // 4. Descargar el archivo
        $fileName = 'reporte_registros_' . now()->format('Ymd_His') . '.xlsx';
        
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $fileName . '"');
        header('Cache-Control: max-age=0');

        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }
}