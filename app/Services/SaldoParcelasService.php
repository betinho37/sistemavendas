<?php

namespace App\Services;

use App\Models\Pagamento;
use App\Models\SolicitacaoPagamento;
use Illuminate\Support\Collection;

class SaldoParcelasService
{
    /**
     * Retorna o saldo disponível de cada parcela,
     * descontando pagamentos e solicitações pendentes.
     * Os valores são retornados em centavos.
     */
    public function saldosDisponiveis(
        Collection $parcelas,
        ?int $solicitacaoExcluirId = null
    ): array {
        $parcelas = $parcelas->values();
        $ids = $parcelas->pluck('id');

        $pagamentos = Pagamento::whereIn('parcela_id', $ids)
            ->selectRaw('parcela_id, SUM(valor) as total_pago')
            ->groupBy('parcela_id')
            ->pluck('total_pago', 'parcela_id');

        $disponiveis = [];

        foreach ($parcelas as $parcela) {
            $valor = (int) round((float) $parcela->valor * 100);

            $pago = (int) round(
                (float) ($pagamentos[$parcela->id] ?? 0) * 100
            );

            $disponiveis[$parcela->id] = max(0, $valor - $pago);
        }

        $indices = [];

        foreach ($parcelas as $indice => $parcela) {
            $indices[$parcela->id] = $indice;
        }

        $pendentes = SolicitacaoPagamento::whereIn('parcela_id', $ids)
            ->where('status', 'pendente')
            ->when(
                $solicitacaoExcluirId,
                fn ($query) => $query->where(
                    'id',
                    '!=',
                    $solicitacaoExcluirId
                )
            )
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        foreach ($pendentes as $pendente) {
            $indiceOrigem = $indices[$pendente->parcela_id] ?? null;

            if ($indiceOrigem === null) {
                continue;
            }

            $restante = (int) round(
                (float) $pendente->valor * 100
            );

            for (
                $i = $indiceOrigem;
                $i < $parcelas->count();
                $i++
            ) {
                if ($restante <= 0) {
                    break;
                }

                $id = $parcelas[$i]->id;

                $alocado = min(
                    $restante,
                    $disponiveis[$id]
                );

                $disponiveis[$id] -= $alocado;
                $restante -= $alocado;
            }
        }

        return $disponiveis;
    }
}
