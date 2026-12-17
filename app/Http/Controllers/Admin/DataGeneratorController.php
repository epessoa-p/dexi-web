<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Support\DataGenerator;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Generador de datos de prueba (solo el superadmin): elige la clínica, el
 * rango de fechas y cuántos registros de cada tipo.
 */
class DataGeneratorController extends Controller
{
    public function index()
    {
        return view('admin.data-generator.index', [
            'companies' => Company::orderBy('name')->get(['id', 'name', 'ruc']),
            'types' => DataGenerator::TYPES,
            'max' => DataGenerator::MAX_PER_TYPE,
        ]);
    }

    public function store(Request $request)
    {
        $types = array_keys(DataGenerator::TYPES);
        $data = $request->validate([
            'company_id' => ['required', Rule::exists('companies', 'id')],
            'from' => ['required', 'date'],
            'to' => ['required', 'date', 'after_or_equal:from', 'before_or_equal:' . now()->addYear()->toDateString()],
            'types' => ['required', 'array', 'min:1'],
            'types.*' => [Rule::in($types)],
            'quantity' => ['array'],
            'quantity.*' => ['nullable', 'integer', 'min:1', 'max:' . DataGenerator::MAX_PER_TYPE],
        ], [
            'types.required' => 'Marca al menos un tipo de dato para generar.',
            'to.after_or_equal' => 'La fecha final no puede ser anterior a la inicial.',
            'to.before_or_equal' => 'La fecha final puede ser, como mucho, dentro de un año.',
        ], ['company_id' => 'clínica', 'from' => 'desde', 'to' => 'hasta', 'quantity.*' => 'cantidad']);

        $quantities = [];
        foreach ($data['types'] as $type) {
            $quantities[$type] = (int) ($data['quantity'][$type] ?? 0) ?: 10;
        }

        @set_time_limit(600);
        $company = Company::findOrFail($data['company_id']);
        $results = DataGenerator::run($company, $data['from'], $data['to'], $quantities);
        $created = array_sum(array_column($results, 'created'));

        return redirect()->route('data-generator.index')
            ->withInput()
            ->with('generated', ['company' => $company->name, 'results' => $results])
            ->with($created > 0 ? 'success' : 'error', $created > 0
                ? "Se generaron {$created} registros en {$company->name}."
                : 'No se generó ningún registro: revisa los avisos.');
    }
}
