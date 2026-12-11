<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\Parcela;
use App\Models\SolicitacaoPagamento;
use App\Services\SaldoParcelasService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class PortalClienteController extends Controller
{
    public function show(string $token)
    {
        $cliente = Cliente::where('portal_token', $token)
            ->where('portal_ativo', true)
            ->with(['contratos.parcelas.pagamentos'])
            ->firstOrFail();

        return view('portal-cliente.show', compact('cliente'));
    }

    public function store(
        Request $request,
        string $token,
        SaldoParcelasService $saldoService
    ) {
        $cliente = Cliente::where('portal_token', $token)
            ->where('portal_ativo', true)
            ->firstOrFail();

        $dados = $request->validate([
            'parcela_id' => ['required', 'integer'],
            'valor' => ['required', 'numeric', 'gt:0', 'decimal:0,2'],
            'data_pagamento' => ['required', 'date'],
            'comprovante' => [
                'required',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'max:5120',
            ],
            'observacao' => ['nullable', 'string', 'max:1000'],
        ]);

        $caminho = null;

        try {
            $solicitacao = DB::transaction(
                function () use (
                    $dados,
                    $cliente,
                    $request,
                    $saldoService,
                    &$caminho
                ) {
                    $parcelaInicial = Parcela::whereKey($dados['parcela_id'])
                        ->whereHas('contrato', function ($query) use ($cliente) {
                            $query->where('cliente_id', $cliente->id);
                        })
                        ->firstOrFail();

                    // Bloqueia o contrato para serializar solicitações
                    // e aprovações referentes ao mesmo contrato.
                    $contrato = \App\Models\Contrato::whereKey(
                        $parcelaInicial->contrato_id
                    )->lockForUpdate()->firstOrFail();

                    $parcelas = Parcela::where('contrato_id', $contrato->id)
                        ->orderBy('data_vencimento')
                        ->orderBy('numero')
                        ->lockForUpdate()
                        ->get()
                        ->values();

                    $indiceOrigem = $parcelas->search(
                        fn ($item) => (int) $item->id === (int) $parcelaInicial->id
                    );

                    if ($indiceOrigem === false) {
                        throw ValidationException::withMessages([
                            'parcela_id' => 'Parcela não encontrada neste contrato.',
                        ]);
                    }

                    // Calcula pagamentos e reservas pendentes
                    // distribuindo cada reserva pelas parcelas seguintes.
                    $saldosDisponiveis = $saldoService->saldosDisponiveis(
                        $parcelas
                    );

                    $parcelasSeguintes = $parcelas->slice($indiceOrigem);

                    $saldoDisponivelCentavos = 0;

                    foreach ($parcelasSeguintes as $item) {
                        $saldoDisponivelCentavos +=
                            $saldosDisponiveis[$item->id] ?? 0;
                    }

                    $valorSolicitadoCentavos = (int) round(
                        (float) $dados['valor'] * 100
                    );

                    if ($saldoDisponivelCentavos <= 0) {
                        throw ValidationException::withMessages([
                            'parcela_id' => 'Não existe saldo disponível a partir desta parcela.',
                        ]);
                    }

                    if ($valorSolicitadoCentavos > $saldoDisponivelCentavos) {
                        throw ValidationException::withMessages([
                            'valor' => 'O valor ultrapassa o saldo disponível, considerando pagamentos e solicitações pendentes: R$ '
                                . number_format(
                                    $saldoDisponivelCentavos / 100,
                                    2,
                                    ',',
                                    '.'
                                ),
                        ]);
                    }

                    $caminho = $request->file('comprovante')
                        ->store('solicitacoes-pagamento', 'local');

                    if (!$caminho) {
                        throw new \RuntimeException(
                            'Não foi possível salvar o comprovante.'
                        );
                    }

                    return SolicitacaoPagamento::create([
                        'parcela_id' => $parcelaInicial->id,
                        'valor' => $valorSolicitadoCentavos / 100,
                        'data_pagamento' => $dados['data_pagamento'],
                        'comprovante' => $caminho,
                        'observacao' => $dados['observacao'] ?? null,
                        'status' => 'pendente',
                    ]);
                }
            );
        } catch (\Throwable $e) {
            if ($caminho) {
                Storage::disk('local')->delete($caminho);
            }

            throw $e;
        }

        return back()->with(
            'success',
            'Comprovante enviado! Valor de R$ '
                . number_format((float) $solicitacao->valor, 2, ',', '.')
                . '. Aguarde a confirmação do administrador.'
        );
    }

    public function recibo(string $token, int $pagamentoId)
    {
        $cliente = Cliente::where('portal_token', $token)
            ->where('portal_ativo', true)
            ->firstOrFail();

        $pagamento = \App\Models\Pagamento::with([
            'parcela.contrato.cliente',
            'parcela.pagamentos',
        ])
            ->whereKey($pagamentoId)
            ->whereHas('parcela.contrato', function ($query) use ($cliente) {
                $query->where('cliente_id', $cliente->id);
            })
            ->firstOrFail();

        $parcela = $pagamento->parcela;
        $contrato = $parcela->contrato;
        $totalRecebido = (float) $parcela->pagamentos->sum('valor');
        $saldoRestante = max(
            0,
            (float) $parcela->valor - $totalRecebido
        );

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView(
            'pagamentos.recibo',
            compact(
                'pagamento',
                'parcela',
                'contrato',
                'cliente',
                'totalRecebido',
                'saldoRestante'
            )
        );

        return $pdf->download("recibo_pagamento_{$pagamento->id}.pdf");
    }
}
