<?php

namespace App\Modules\Export\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Auth\Support\InteractsWithPortalUser;
use App\Modules\Auth\Support\RoleAuthorizer;
use App\Modules\Export\Services\MethodExportService;
use App\Modules\Search\Support\MethodFilterRequest;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

/**
 * F-11 Export, Baustein 1 (M09, EXPORT_CONTRACT.md Abschnitt 1):
 * Excel-/CSV-Export der Methodenliste. Gleiche Zugriffsschwelle wie die
 * Suche (`RoleAuthorizer::ACCESS_READ`, nicht Verwaltungsrolle) - Export
 * gibt niemandem mehr preis, als die Person über Suche/Methodenübersicht
 * ohnehin sehen könnte (EXPORT_CONTRACT.md: "kein Export über eine Rolle
 * hinaus, die der Anfragenden nicht ohnehin zusteht").
 */
class ExportController extends Controller
{
    use InteractsWithPortalUser;

    public function __construct(private readonly MethodExportService $export) {}

    public function methods(Request $request): Response
    {
        $roles = $this->roles($request);

        if (RoleAuthorizer::contentAccess($roles) === RoleAuthorizer::ACCESS_NONE) {
            abort(403);
        }

        $data = $request->validate([
            'format' => ['required', 'string', Rule::in(['xlsx', 'csv'])],
        ]);

        $filters = MethodFilterRequest::fromRequest($request);
        $filename = 'methodenmatrix-export-'.now()->format('Y-m-d');

        if ($data['format'] === 'csv') {
            return response($this->export->csv($filters), 200, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => "attachment; filename=\"{$filename}.csv\"",
            ]);
        }

        return response($this->export->xlsx($filters), 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=\"{$filename}.xlsx\"",
        ]);
    }
}
