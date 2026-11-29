
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Portal do Cliente | m1r4ge7</title>
    <meta name="theme-color" content="#101827">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">

    <style>
        * { box-sizing: border-box; }

        body {
            margin: 0;
            background: #101827;
            color: #e8edf5;
            font-family: Arial, sans-serif;
        }

        .portal-header {
            background: #151f30;
            border-bottom: 1px solid #29364a;
            padding: 16px 0;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .brand-icon {
            width: 43px;
            height: 43px;
            border-radius: 12px;
            display: grid;
            place-items: center;
            color: white;
            font-size: 19px;
            background: linear-gradient(135deg, #0879bd, #12b8a6);
        }

        .brand strong { display: block; font-size: 19px; }
        .brand small { color: #94a3b8; font-size: 10px; letter-spacing: 1.5px; }

        .container-portal {
            max-width: 950px;
            margin: auto;
            padding: 28px 15px 50px;
        }

        .welcome { margin-bottom: 22px; }
        .welcome h1 { font-size: 25px; font-weight: 700; margin-bottom: 6px; }
        .welcome p { color: #9ba9ba; margin: 0; font-size: 14px; }

        .card-portal {
            background: #192538;
            border: 1px solid #2b3b52;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 18px;
        }

        .section-title {
            font-size: 17px;
            font-weight: 700;
            margin-bottom: 17px;
        }

        .summary-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 12px;
        }

        .summary-item {
            background: #111d2e;
            border: 1px solid #2b3b52;
            border-radius: 12px;
            padding: 15px;
            min-width: 0;
        }

        .summary-item small {
            color: #9ba9ba;
            display: block;
            font-size: 12px;
            margin-bottom: 7px;
        }

        .summary-item strong {
            display: block;
            font-size: 20px;
            overflow-wrap: anywhere;
        }

        .summary-item.paid strong { color: #42d69b; }
        .summary-item.balance {
            background: #12352f;
            border-color: #246b58;
        }
        .summary-item.balance strong { color: #42d69b; }

        .next-payment {
            border: 1px solid #286b9a;
            background: linear-gradient(135deg, #142e47, #192538);
        }

        .next-payment h2 {
            font-size: 17px;
            margin-bottom: 7px;
            font-weight: 700;
        }

        .next-payment p {
            color: #b8c8d9;
            font-size: 13px;
            margin-bottom: 15px;
        }

        .next-value {
            font-size: 27px;
            font-weight: 700;
            color: #fff;
        }

        .next-date {
            color: #9fc9e9;
            font-size: 13px;
            margin-top: 4px;
        }

        .contract {
            border: 1px solid #2b3b52;
            background: #192538;
            border-radius: 15px;
            padding: 18px;
            margin-bottom: 18px;
        }

        .contract-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 15px;
        }

        .contract-header h2 {
            font-size: 17px;
            font-weight: 700;
            margin: 0;
        }

        .contract-header small {
            color: #94a3b8;
            font-size: 12px;
        }

        .contract-summary {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 8px;
            margin-bottom: 18px;
        }

        .contract-summary div {
            background: #111d2e;
            padding: 11px;
            border-radius: 9px;
        }

        .contract-summary small {
            color: #94a3b8;
            display: block;
            font-size: 11px;
            margin-bottom: 5px;
        }

        .contract-summary strong { font-size: 14px; }

        .installment {
            background: #111d2e;
            border: 1px solid #2b3b52;
            border-radius: 11px;
            padding: 14px;
            margin-top: 10px;
        }

        .installment-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            margin-bottom: 12px;
        }

        .installment-title {
            font-size: 14px;
            font-weight: 700;
        }

        .installment-info {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
        }

        .info-label {
            color: #94a3b8;
            font-size: 11px;
            margin-bottom: 4px;
        }

        .info-value {
            color: #fff;
            font-size: 13px;
            font-weight: 700;
            overflow-wrap: anywhere;
        }

        .info-value.green { color: #42d69b; }
        .info-value.yellow { color: #f5c451; }

        .installment-date {
            color: #94a3b8;
            font-size: 12px;
            margin-top: 11px;
        }

        .receipt-area {
            border-top: 1px solid #2b3b52;
            margin-top: 13px;
            padding-top: 12px;
        }

        .receipt-title {
            color: #b8c8d9;
            font-size: 12px;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .receipt-link {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            background: #173b34;
            border: 1px solid #286b59;
            color: #65dfb1;
            padding: 9px 11px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 12px;
            margin: 3px 4px 3px 0;
        }

        .receipt-link:hover { background: #205044; color: white; }

        .payment-form {
            border-top: 1px solid #2b3b52;
            margin-top: 14px;
            padding-top: 15px;
        }

        .payment-form h3 {
            font-size: 15px;
            font-weight: 700;
            margin-bottom: 10px;
        }

        .payment-explanation {
            background: #172e45;
            border: 1px solid #285477;
            border-radius: 9px;
            color: #b9d8f0;
            padding: 11px;
            font-size: 12px;
            margin-bottom: 14px;
        }

        .form-label {
            color: #cbd5e1;
            font-size: 12px;
        }

        .form-control {
            background: #101827;
            color: white;
            border: 1px solid #3b4b61;
            border-radius: 8px;
            padding: 10px;
        }

        .form-control:focus {
            background: #101827;
            color: white;
            border-color: #1689d4;
            box-shadow: 0 0 0 .2rem rgba(22,137,212,.15);
        }

        .form-control::file-selector-button {
            background: #29384c;
            color: white;
        }

        .btn-send {
            width: 100%;
            background: #0879bd;
            color: white;
            border: 0;
            border-radius: 9px;
            padding: 13px;
            font-weight: 700;
        }

        .btn-send:hover { background: #09669c; color: white; }

        .approval-notice {
            color: #e8c979;
            background: rgba(245,196,81,.08);
            border: 1px solid rgba(245,196,81,.25);
            border-radius: 9px;
            padding: 11px;
            font-size: 12px;
            margin-top: 12px;
        }

        .empty-state {
            text-align: center;
            color: #94a3b8;
            padding: 30px 12px;
        }

        .empty-state i {
            font-size: 32px;
            margin-bottom: 12px;
            color: #64748b;
        }

        .portal-footer {
            border-top: 1px solid #29364a;
            padding: 20px 15px;
            text-align: center;
            color: #77869a;
            font-size: 12px;
        }

        @media(max-width: 600px) {
            .container-portal { padding-top: 22px; }
            .welcome h1 { font-size: 21px; }
            .card-portal, .contract { padding: 14px; }
            .summary-grid { grid-template-columns: 1fr 1fr; }
            .summary-item.balance { grid-column: span 2; }
            .summary-item strong { font-size: 17px; }
            .contract-summary { grid-template-columns: 1fr 1fr; }
            .installment-info { grid-template-columns: 1fr 1fr; }
            .next-value { font-size: 24px; }
        }
    </style>
</head>

<body>

<header class="portal-header">
    <div class="container">
        <div class="brand">
            <div class="brand-icon"><i class="fas fa-bolt"></i></div>
            <div>
                <strong>m1r4ge7</strong>
                <small>PORTAL DO CLIENTE</small>
            </div>
        </div>
    </div>
</header>

<main class="container-portal">

    <section class="welcome">
        <h1>Olá, {{ $cliente->nome }}!</h1>
        <p>Aqui você acompanha seus pagamentos e consulta seus contratos.</p>
    </section>

    @if(session('success'))
        <div class="alert alert-success">
            <i class="fas fa-check-circle me-2"></i>{{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-circle me-2"></i>{{ session('error') }}
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger">
            <strong>Não foi possível enviar. Confira:</strong>
            @foreach($errors->all() as $erro)
                <div>{{ $erro }}</div>
            @endforeach
        </div>
    @endif

    @php
        $totalGeral = 0;
        $pagoGeral = 0;
        $saldoGeral = 0;
        $proximaParcela = null;
        $proximoContrato = null;

        foreach ($cliente->contratos as $contratoResumo) {
            foreach ($contratoResumo->parcelas as $parcelaResumo) {
                $valorResumo = (float) $parcelaResumo->valor;
                $pagoResumo = (float) $parcelaResumo->pagamentos->sum('valor');
                $saldoResumo = max(0, $valorResumo - $pagoResumo);

                $totalGeral += $valorResumo;
                $pagoGeral += min($valorResumo, $pagoResumo);
                $saldoGeral += $saldoResumo;

                if ($saldoResumo > 0.009 && $proximaParcela === null) {
                    $proximaParcela = $parcelaResumo;
                    $proximoContrato = $contratoResumo;
                }
            }
        }
    @endphp

    <section class="card-portal">
        <h2 class="section-title">
            <i class="fas fa-chart-pie me-2"></i>Resumo da sua situação
        </h2>

        <div class="summary-grid">
            <div class="summary-item">
                <small>Valor total</small>
                <strong>R$ {{ number_format($totalGeral, 2, ',', '.') }}</strong>
            </div>

            <div class="summary-item paid">
                <small>Já pago</small>
                <strong>R$ {{ number_format($pagoGeral, 2, ',', '.') }}</strong>
            </div>

            <div class="summary-item balance">
                <small>Falta pagar</small>
                <strong>R$ {{ number_format($saldoGeral, 2, ',', '.') }}</strong>
            </div>
        </div>
    </section>

    @if($proximaParcela)
        @php
            $dataProxima = $proximaParcela->data_vencimento
                ? \Carbon\Carbon::parse($proximaParcela->data_vencimento)
                : null;

            $saldoProxima = max(
                0,
                (float) $proximaParcela->valor -
                (float) $proximaParcela->pagamentos->sum('valor')
            );

            $atrasada = $dataProxima && $dataProxima->lt(now()->startOfDay());
        @endphp

        <section class="card-portal next-payment">
            <h2>
                <i class="fas fa-calendar-check me-2"></i>
                {{ $atrasada ? 'Parcela em atraso' : 'Sua próxima parcela em aberto' }}
            </h2>

            <p>
                Contrato #{{ $proximoContrato->numero ?? $proximoContrato->id }}
                — Parcela {{ $proximaParcela->numero }}
            </p>

            <div class="next-value">
                R$ {{ number_format($saldoProxima, 2, ',', '.') }}
            </div>

            <div class="next-date">
                <i class="far fa-calendar me-1"></i>
                Vencimento:
                {{ $dataProxima ? $dataProxima->format('d/m/Y') : 'Não informado' }}
            </div>
        </section>
    @elseif($totalGeral > 0)
        <section class="card-portal next-payment">
            <h2><i class="fas fa-check-circle me-2"></i>Parabéns!</h2>
            <p class="mb-0">Não existem parcelas em aberto nos seus contratos.</p>
        </section>
    @endif

    <section class="card-portal">
        <h2 class="section-title">
            <i class="fas fa-user-circle me-2"></i>Seus dados
        </h2>

        <div class="row g-3">
            <div class="col-md-6">
                <div class="info-label">Nome</div>
                <div class="info-value">{{ $cliente->nome }}</div>
            </div>

            @if($cliente->fone ?? $cliente->telefone)
                <div class="col-md-6">
                    <div class="info-label">Telefone</div>
                    <div class="info-value">{{ $cliente->fone ?? $cliente->telefone }}</div>
                </div>
            @endif
        </div>
    </section>

    <h2 class="section-title">
        <i class="fas fa-file-invoice-dollar me-2"></i>Detalhamento dos contratos
    </h2>

    @forelse($cliente->contratos as $contrato)

        @php
            $saldoContrato = 0;
            $pagoContrato = 0;
            $totalContrato = 0;
            $primeiraParcelaAbertaId = null;

            foreach ($contrato->parcelas as $item) {
                $valorItem = (float) $item->valor;
                $pagoItem = (float) $item->pagamentos->sum('valor');
                $saldoItem = max(0, $valorItem - $pagoItem);

                $totalContrato += $valorItem;
                $pagoContrato += min($valorItem, $pagoItem);
                $saldoContrato += $saldoItem;

                if ($saldoItem > 0.009 && $primeiraParcelaAbertaId === null) {
                    $primeiraParcelaAbertaId = $item->id;
                }
            }
        @endphp

        <section class="contract">

            <div class="contract-header">
                <div>
                    <h2>Contrato #{{ $contrato->numero ?? $contrato->id }}</h2>
                    <small>
                        Início:
                        {{ $contrato->data_inicio
                            ? \Carbon\Carbon::parse($contrato->data_inicio)->format('d/m/Y')
                            : ($contrato->created_at?->format('d/m/Y') ?? '-') }}
                    </small>
                </div>

                @if($saldoContrato <= 0.009)
                    <span class="badge bg-success">Quitado</span>
                @else
                    <span class="badge bg-primary">Em andamento</span>
                @endif
            </div>

            <div class="contract-summary">
                <div>
                    <small>Valor contratado</small>
                    <strong>R$ {{ number_format($totalContrato, 2, ',', '.') }}</strong>
                </div>
                <div>
                    <small>Total pago</small>
                    <strong class="text-success">R$ {{ number_format($pagoContrato, 2, ',', '.') }}</strong>
                </div>
                <div>
                    <small>Saldo restante</small>
                    <strong class="text-warning">R$ {{ number_format($saldoContrato, 2, ',', '.') }}</strong>
                </div>
            </div>

            <h3 class="section-title mb-2">Parcelas</h3>

            @forelse($contrato->parcelas as $parcela)

                @php
                    $totalPago = (float) $parcela->pagamentos->sum('valor');
                    $valorParcela = (float) $parcela->valor;
                    $saldo = max(0, $valorParcela - $totalPago);
                    $quitada = $saldo <= 0.009;
                    $parcial = !$quitada && $totalPago > 0.009;

                    $vencimento = $parcela->data_vencimento
                        ? \Carbon\Carbon::parse($parcela->data_vencimento)
                        : null;

                    $estaAtrasada = !$quitada
                        && $vencimento
                        && $vencimento->lt(now()->startOfDay());
                @endphp

                <div class="installment">

                    <div class="installment-top">
                        <div class="installment-title">
                            Parcela {{ $parcela->numero }}
                        </div>

                        @if($quitada)
                            <span class="badge bg-success">
                                <i class="fas fa-check me-1"></i> Paga
                            </span>
                        @elseif($estaAtrasada)
                            <span class="badge bg-danger">Atrasada</span>
                        @elseif($parcial)
                            <span class="badge bg-info text-dark">Pagamento parcial</span>
                        @else
                            <span class="badge bg-warning text-dark">Em aberto</span>
                        @endif
                    </div>

                    <div class="installment-info">
                        <div>
                            <div class="info-label">Valor</div>
                            <div class="info-value">
                                R$ {{ number_format($valorParcela, 2, ',', '.') }}
                            </div>
                        </div>

                        <div>
                            <div class="info-label">Pago</div>
                            <div class="info-value green">
                                R$ {{ number_format($totalPago, 2, ',', '.') }}
                            </div>
                        </div>

                        <div>
                            <div class="info-label">Falta pagar</div>
                            <div class="info-value yellow">
                                R$ {{ number_format($saldo, 2, ',', '.') }}
                            </div>
                        </div>
                    </div>

                    <div class="installment-date">
                        <i class="far fa-calendar me-1"></i>
                        Vencimento: {{ $vencimento ? $vencimento->format('d/m/Y') : '-' }}
                    </div>

                    @if($parcela->pagamentos->isNotEmpty())
                        <div class="receipt-area">
                            <div class="receipt-title">
                                <i class="fas fa-receipt me-1"></i>
                                Comprovantes dos pagamentos confirmados
                            </div>

                            @foreach($parcela->pagamentos as $pagamento)
                                <a
                                    href="{{ route('portal.cliente.recibo', [
                                        'token' => $cliente->portal_token,
                                        'pagamento' => $pagamento->id
                                    ]) }}"
                                    class="receipt-link"
                                    target="_blank"
                                >
                                    <i class="fas fa-download"></i>
                                    Recibo de R$ {{ number_format($pagamento->valor, 2, ',', '.') }}
                                    @if($pagamento->data_pagamento)
                                        — {{ \Carbon\Carbon::parse($pagamento->data_pagamento)->format('d/m/Y') }}
                                    @endif
                                </a>
                            @endforeach
                        </div>
                    @endif

                    @if(!$quitada && (int) $parcela->id === (int) $primeiraParcelaAbertaId)

                        <div class="payment-form">
                            <h3>
                                <i class="fas fa-cloud-upload-alt me-2"></i>
                                Enviar comprovante de pagamento
                            </h3>

                            <div class="payment-explanation">
                                Você pode informar um pagamento parcial ou pagar um valor
                                que cubra várias parcelas. O sistema distribuirá o valor
                                começando pelas parcelas mais antigas.
                            </div>

                            <form
                                method="POST"
                                action="{{ route('portal.cliente.solicitacoes.store', $cliente->portal_token) }}"
                                enctype="multipart/form-data"
                            >
                                @csrf

                                <input type="hidden" name="parcela_id" value="{{ $parcela->id }}">

                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Quanto você pagou? (R$)</label>
                                        <input
                                            type="number"
                                            name="valor"
                                            class="form-control"
                                            min="0.01"
                                            max="{{ number_format($saldoContrato, 2, '.', '') }}"
                                            step="0.01"
                                            value="{{ old('parcela_id') == $parcela->id ? old('valor') : '' }}"
                                            placeholder="Ex.: 350,00"
                                            required
                                        >
                                        <small class="text-secondary">
                                            Saldo total em aberto: R$
                                            {{ number_format($saldoContrato, 2, ',', '.') }}
                                        </small>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label">Data em que realizou o pagamento</label>
                                        <input
                                            type="date"
                                            name="data_pagamento"
                                            class="form-control"
                                            value="{{ old('parcela_id') == $parcela->id ? old('data_pagamento') : date('Y-m-d') }}"
                                            required
                                        >
                                    </div>

                                    <div class="col-12">
                                        <label class="form-label">Anexe o comprovante</label>
                                        <input
                                            type="file"
                                            name="comprovante"
                                            class="form-control"
                                            accept=".pdf,.jpg,.jpeg,.png"
                                            required
                                        >
                                        <small class="text-secondary">
                                            Formatos aceitos: PDF, JPG e PNG. Máximo de 5 MB.
                                        </small>
                                    </div>

                                    <div class="col-12">
                                        <label class="form-label">Observação (opcional)</label>
                                        <textarea
                                            name="observacao"
                                            class="form-control"
                                            rows="2"
                                            maxlength="1000"
                                            placeholder="Se desejar, informe algum detalhe..."
                                        >{{ old('parcela_id') == $parcela->id ? old('observacao') : '' }}</textarea>
                                    </div>

                                    <div class="col-12">
                                        <button type="submit" class="btn-send">
                                            <i class="fas fa-paper-plane me-2"></i>
                                            Enviar pagamento para conferência
                                        </button>
                                    </div>
                                </div>
                            </form>

                            <div class="approval-notice">
                                <i class="fas fa-info-circle me-1"></i>
                                Atenção: o envio do comprovante ainda não confirma o pagamento.
                                Aguarde a conferência e aprovação pela administração.
                            </div>
                        </div>

                    @endif

                </div>

            @empty
                <div class="empty-state">
                    <i class="fas fa-calendar-times d-block"></i>
                    Nenhuma parcela cadastrada neste contrato.
                </div>
            @endforelse

        </section>

    @empty
        <div class="card-portal empty-state">
            <i class="fas fa-folder-open d-block"></i>
            <strong>Nenhum contrato encontrado.</strong>
            <p class="mb-0 mt-2">Entre em contato com a administração para obter informações.</p>
        </div>
    @endforelse

</main>

<footer class="portal-footer">
    m1r4ge7 — Portal do Cliente
    <br>
    Acesso privado e individual.
</footer>

</body>
</html>
