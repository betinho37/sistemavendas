<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\Parcela;
use App\Models\SolicitacaoPagamento;
use Illuminate\Http\Request;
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

    public function store(Request $request, string $token)
    {
        $cliente = Cliente::where('portal_token', $token)
            ->where('portal_ativo', true)
            ->firstOrFail();

        $dados = $request->validate([
            'parcela_id' => ['required', 'integer'],
            'qtd_parcelas' => ['required', 'integer', 'min:1'],
            'data_pagamento' => ['required', 'date'],
            'comprovante' => [
                'required',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'max:5120',
            ],
            'observacao' => ['nullable', 'string', 'max:1000'],
        ]);

        $parcela = Parcela::whereKey($dados['parcela_id'])
            ->whereHas('contrato', function ($query) use ($cliente) {
                $query->where('cliente_id', $cliente->id);
            })
            ->with('contrato.parcelas.pagamentos')
            ->firstOrFail();

        $contrato = $parcela->contrato;

        // Ordena as parcelas e calcula o saldo de cada uma.
        $parcelasAbertas = $contrato->parcelas
            ->sortBy('numero')
            ->filter(function ($item) {
                $pago = (float) $item->pagamentos->sum('valor');
                $saldo = max(0, (float) $item->valor - $pago);

                return $saldo > 0.009;
            })
            ->values();

        if ($parcelasAbertas->isEmpty()) {
            throw ValidationException::withMessages([
                'qtd_parcelas' => 'Este contrato já está totalmente quitado.',
            ]);
        }

        // O pagamento começa sempre pela parcela aberta mais antiga.
        if ((int) $parcelasAbertas->first()->id !== (int) $parcela->id) {
            throw ValidationException::withMessages([
                'parcela_id' => 'Atualize a página para enviar o pagamento.',
            ]);
        }

        $quantidade = (int) $dados['qtd_parcelas'];

        if ($quantidade > $parcelasAbertas->count()) {
            throw ValidationException::withMessages([
                'qtd_parcelas' => 'A quantidade escolhida ultrapassa as parcelas restantes.',
            ]);
        }

        // Soma o saldo das parcelas escolhidas.
        $parcelasSelecionadas = $parcelasAbertas->take($quantidade);

        $valorSolicitado = 0;

        foreach ($parcelasSelecionadas as $item) {
            $pago = (float) $item->pagamentos->sum('valor');

            $valorSolicitado += max(
                0,
                (float) $item->valor - $pago
            );
        }

        $valorSolicitado = round($valorSolicitado, 2);

        if ($valorSolicitado <= 0) {
            throw ValidationException::withMessages([
                'qtd_parcelas' => 'Não foi possível calcular o valor das parcelas.',
            ]);
        }

        $caminho = $request->file('comprovante')
            ->store('solicitacoes-pagamento', 'local');

        if (!$caminho) {
            return back()->with(
                'error',
                'Não foi possível salvar o comprovante.'
            );
        }

        SolicitacaoPagamento::create([
            'parcela_id' => $parcela->id,
            'valor' => $valorSolicitado,
            'data_pagamento' => $dados['data_pagamento'],
            'comprovante' => $caminho,
            'observacao' => $dados['observacao'] ?? null,
            'status' => 'pendente',
        ]);

        return back()->with(
            'success',
            'Comprovante enviado! Valor de R$ '
                . number_format($valorSolicitado, 2, ',', '.')
                . ' referente a '
                . $quantidade
                . ' parcela(s). Aguarde a confirmação.'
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
        $saldoRestante = max(0, (float) $parcela->valor - $totalRecebido);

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
