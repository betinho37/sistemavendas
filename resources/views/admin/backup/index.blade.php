
@extends('layouts.app')

@section('content')
<div class="container py-4">

    <div class="mb-4">
        <h3>Backup e restauração</h3>
        <p class="text-muted">
            Proteja os dados do sistema e restaure backups com segurança.
        </p>
    </div>

    @if(session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    @if($errors->has('backup'))
        <div class="alert alert-danger">
            {{ $errors->first('backup') }}
        </div>
    @endif

    {{-- RESULTADO DA RESTAURAÇÃO --}}
    @if(session('backup_resultado'))
        @php
            $resultado = session('backup_resultado');
        @endphp

        <div class="card shadow-sm mb-4">
            <div class="card-body p-4">
                <h5 class="mb-3">Relatório da restauração</h5>

                <div class="row g-3 mb-3">
                    <div class="col-6 col-md-3">
                        <div class="border rounded p-3 h-100">
                            <small class="text-muted">Arquivos importados</small>
                            <h4 class="mb-0 text-success">
                                {{ $resultado['arquivos_importados'] ?? 0 }}
                            </h4>
                        </div>
                    </div>

                    <div class="col-6 col-md-3">
                        <div class="border rounded p-3 h-100">
                            <small class="text-muted">Arquivos ignorados</small>
                            <h4 class="mb-0">
                                {{ $resultado['arquivos_ignorados'] ?? 0 }}
                            </h4>
                        </div>
                    </div>
                </div>

                @foreach([
                    'importados' => ['Importados', 'success'],
                    'duplicados' => ['Duplicados ignorados', 'warning'],
                    'conflitos' => ['Conflitos não importados', 'danger'],
                ] as $chave => $config)
                    <h6 class="mt-3">{{ $config[0] }}</h6>

                    @if(!empty($resultado[$chave]))
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered">
                                <thead>
                                    <tr>
                                        <th>Tabela</th>
                                        <th class="text-end">Quantidade</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($resultado[$chave] as $tabela => $quantidade)
                                        <tr>
                                            <td>{{ $tabela }}</td>
                                            <td class="text-end">
                                                {{ number_format($quantidade, 0, ',', '.') }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <p class="text-muted small">Nenhum registro.</p>
                    @endif
                @endforeach
            </div>
        </div>
    @endif

    {{-- EXPORTAÇÃO --}}
    <div class="card shadow-sm mb-4">
        <div class="card-body p-4">
            <h5>Exportar backup</h5>

            <p class="text-muted">
                Exporta os registros, documentos, fotos e comprovantes.
            </p>

            <a href="{{ route('admin.backup.exportar') }}"
               class="btn btn-primary w-100">
                <i class="bi bi-download"></i>
                Gerar e baixar backup completo
            </a>
        </div>
    </div>

    {{-- ANALISAR BACKUP --}}
    <div class="card shadow-sm mb-4">
        <div class="card-body p-4">
            <h5>Importar backup</h5>

            <p class="text-muted">
                Selecione um backup ZIP para validar antes da restauração.
            </p>

            <form action="{{ route('admin.backup.analisar') }}"
                  method="POST"
                  enctype="multipart/form-data">
                @csrf

                <div class="mb-3">
                    <label for="backup" class="form-label">
                        Arquivo de backup (.zip)
                    </label>

                    <input
                        type="file"
                        name="backup"
                        id="backup"
                        class="form-control"
                        accept=".zip"
                        required
                    >
                </div>

                <button type="submit" class="btn btn-outline-primary w-100">
                    <i class="bi bi-search"></i>
                    Validar e visualizar backup
                </button>
            </form>
        </div>
    </div>

    {{-- PRÉVIA --}}
    @if($preview)
        <div class="card shadow-sm mb-4">
            <div class="card-body p-4">

                <h5 class="mb-3">
                    <i class="bi bi-clipboard-check"></i>
                    Resultado da análise
                </h5>

                <div class="alert alert-success">
                    Backup validado. Nenhum dado foi alterado.
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-6 col-md-4">
                        <div class="border rounded p-3 h-100">
                            <small class="text-muted">Total de registros</small>
                            <h4 class="mb-0">
                                {{ number_format($preview['total_registros'] ?? 0, 0, ',', '.') }}
                            </h4>
                        </div>
                    </div>

                    <div class="col-6 col-md-4">
                        <div class="border rounded p-3 h-100">
                            <small class="text-muted">Arquivos privados</small>
                            <h4 class="mb-0">
                                {{ $preview['arquivos']['privados'] ?? 0 }}
                            </h4>
                        </div>
                    </div>

                    <div class="col-6 col-md-4">
                        <div class="border rounded p-3 h-100">
                            <small class="text-muted">Arquivos públicos</small>
                            <h4 class="mb-0">
                                {{ $preview['arquivos']['publicos'] ?? 0 }}
                            </h4>
                        </div>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-striped table-sm align-middle">
                        <thead>
                            <tr>
                                <th>Tabela</th>
                                <th class="text-end">Registros</th>
                                <th class="text-center">Validação</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($preview['tabelas'] ?? [] as $tabela => $dados)
                                <tr>
                                    <td>{{ $tabela }}</td>
                                    <td class="text-end">
                                        {{ number_format($dados['quantidade'] ?? 0, 0, ',', '.') }}
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-success">OK</span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if(!empty($preview['avisos']))
                    <div class="alert alert-warning">
                        <strong>Avisos:</strong>
                        <ul class="mb-0">
                            @foreach($preview['avisos'] as $aviso)
                                <li>{{ $aviso }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="alert alert-warning">
                    <strong>Atenção:</strong>
                    a restauração mescla os dados do backup com os atuais.
                    Não substitui o banco existente. Um backup de segurança
                    será criado antes da importação.
                </div>

                <form action="{{ route('admin.backup.restaurar') }}"
                      method="POST"
                      onsubmit="return confirm('Confirma a restauração? Um backup de segurança será gerado antes da importação.');">
                    @csrf

                    <div class="form-check mb-3">
                        <input
                            class="form-check-input"
                            type="checkbox"
                            name="confirmar"
                            value="1"
                            id="confirmarRestauracao"
                            required
                        >

                        <label class="form-check-label" for="confirmarRestauracao">
                            Confirmo que desejo mesclar os dados deste backup
                            com os dados atuais.
                        </label>
                    </div>

                    <button type="submit" class="btn btn-danger w-100">
                        <i class="bi bi-arrow-repeat"></i>
                        Confirmar restauração
                    </button>
                </form>
            </div>
        </div>
    @endif

</div>
@endsection
