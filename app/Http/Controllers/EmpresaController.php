<?php

namespace App\Http\Controllers;

use App\Http\Requests\EmpresaRequest;
use App\Http\Resources\EmpresaResource;
use App\Models\Empresa;

class EmpresaController extends Controller
{
    public function show(): EmpresaResource
    {
        return new EmpresaResource(Empresa::query()->firstOrFail());
    }

    public function update(EmpresaRequest $request): EmpresaResource
    {
        $empresa = Empresa::query()->firstOrNew();
        $dados = $request->validated();

        // Campo apagado no painel chega como null, e estas colunas são NOT NULL.
        foreach (['telefone', 'whatsapp', 'endereco', 'numero', 'bairro', 'cidade', 'estado', 'cep', 'horario_atendimento'] as $campo) {
            if (array_key_exists($campo, $dados)) {
                $dados[$campo] ??= '';
            }
        }

        $empresa->fill($dados)->save();

        return new EmpresaResource($empresa);
    }
}
