<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;
use Throwable;

class BackupRestoreService
{
    private array $ordem = [
        'users',
        'clientes',
        'contratos',
        'parcelas',
        'cliente_documentos',
        'pagamentos',
        'transacoes',
        'movimentacoes_caixa',
        'notificacoes_enviadas',
        'solicitacoes_pagamento',
        'auditorias',
    ];

    private array $mapas = [];

    private array $arquivosCriados = [];

    private array $resultado = [
        'importados' => [],
        'duplicados' => [],
        'conflitos' => [],
        'arquivos_importados' => 0,
        'arquivos_ignorados' => 0,
    ];

    public function restaurar(
        string $caminho,
        ?string $origemValidada = null
    ): array {
        if (!is_file($caminho)) {
            throw new RuntimeException('Arquivo de backup não encontrado.');
        }

        $this->mapas = [];
        $this->arquivosCriados = [];
        $this->resultado = [
            'importados' => [],
            'duplicados' => [],
            'conflitos' => [],
            'arquivos_importados' => 0,
            'arquivos_ignorados' => 0,
        ];

        $zip = new ZipArchive();

        if ($zip->open($caminho) !== true) {
            throw new RuntimeException('Não foi possível abrir o backup.');
        }

        try {
            $manifestoJson = $zip->getFromName('manifest.json');

            if ($manifestoJson === false) {
                throw new RuntimeException('Manifesto não encontrado no backup.');
            }

            $manifesto = json_decode(
                $manifestoJson,
                true,
                512,
                JSON_THROW_ON_ERROR
            );

            $origem = $origemValidada
                ?: ($manifesto['origem_uuid'] ?? null);

            if (!$origem || !is_string($origem)) {
                throw new RuntimeException(
                    'Identificação de origem ausente. Analise o backup novamente.'
                );
            }

            $dados = [];

            foreach ($this->ordem as $tabela) {
                $conteudo = $zip->getFromName("database/{$tabela}.json");

                if ($conteudo === false) {
                    $dados[$tabela] = [];
                    continue;
                }

                $registros = json_decode(
                    $conteudo,
                    true,
                    512,
                    JSON_THROW_ON_ERROR
                );

                if (!is_array($registros)) {
                    throw new RuntimeException(
                        "Dados inválidos na tabela {$tabela}."
                    );
                }

                $dados[$tabela] = $registros;
            }

            DB::beginTransaction();

            try {
                foreach ($this->ordem as $tabela) {
                    foreach ($dados[$tabela] as $registro) {
                        if (
                            !is_array($registro)
                            || !isset($registro['id'])
                            || !is_numeric($registro['id'])
                        ) {
                            $this->contar('conflitos', $tabela);
                            continue;
                        }

                        $this->importarRegistro(
                            $zip,
                            $tabela,
                            $registro,
                            $origem
                        );
                    }
                }

                DB::commit();
            } catch (Throwable $e) {
                DB::rollBack();
                $this->limparArquivosCriados();
                throw $e;
            }

            return $this->resultado;
        } finally {
            $zip->close();
        }
    }

    private function importarRegistro(
        ZipArchive $zip,
        string $tabela,
        array $registro,
        string $origem
    ): void {
        $idOrigem = (int) $registro['id'];

        $controle = DB::table('backup_registros')
            ->where('origem_uuid', $origem)
            ->where('tabela', $tabela)
            ->where('id_origem', $idOrigem)
            ->first();

        if ($controle) {
            if ($controle->id_destino !== null) {
                $this->mapas[$tabela][$idOrigem] =
                    (int) $controle->id_destino;

                $this->contar('duplicados', $tabela);
            } else {
                $this->contar('conflitos', $tabela);
            }

            return;
        }

        $dados = $this->remapearRelacionamentos(
            $tabela,
            $registro,
            $origem
        );

        if ($dados === null) {
            $this->registrar(
                $origem,
                $tabela,
                $idOrigem,
                null,
                'conflito',
                'Relacionamento não encontrado ou proprietário incompatível.'
            );

            $this->contar('conflitos', $tabela);
            return;
        }

        $duplicidade = $this->localizarDuplicado($tabela, $dados);

        if ($duplicidade['conflito']) {
            $this->registrar(
                $origem,
                $tabela,
                $idOrigem,
                null,
                'conflito',
                $duplicidade['observacao']
            );

            $this->contar('conflitos', $tabela);
            return;
        }

        if ($duplicidade['id'] !== null) {
            $idDestino = (int) $duplicidade['id'];

            $this->mapas[$tabela][$idOrigem] = $idDestino;

            $this->registrar(
                $origem,
                $tabela,
                $idOrigem,
                $idDestino,
                'duplicado',
                'Registro correspondente já existe no sistema.'
            );

            $this->contar('duplicados', $tabela);
            return;
        }

        $dados = $this->prepararArquivos($zip, $tabela, $dados);

        unset($dados['id']);

        if ($tabela === 'users') {
            // Usuários importados nunca recebem privilégios administrativos.
            $dados['is_admin'] = false;

            // Não reutiliza a senha de outra instalação.
            $dados['password'] = Hash::make(Str::random(64));
        }

        if ($tabela === 'clientes') {
            $dados['portal_token'] = null;
            $dados['portal_ativo'] = false;
        }

        $idDestino = DB::table($tabela)->insertGetId($dados);

        $this->mapas[$tabela][$idOrigem] = (int) $idDestino;

        $this->registrar(
            $origem,
            $tabela,
            $idOrigem,
            (int) $idDestino,
            'importado',
            null
        );

        $this->contar('importados', $tabela);
    }

    private function remapearRelacionamentos(
        string $tabela,
        array $dados,
        string $origem
    ): ?array {
        $relacoes = [
            'clientes' => [
                'user_id' => 'users',
            ],
            'contratos' => [
                'cliente_id' => 'clientes',
            ],
            'parcelas' => [
                'contrato_id' => 'contratos',
            ],
            'cliente_documentos' => [
                'cliente_id' => 'clientes',
            ],
            'pagamentos' => [
                'parcela_id' => 'parcelas',
                'user_id' => 'users',
            ],
            'transacoes' => [
                'cliente_id' => 'clientes',
            ],
            'movimentacoes_caixa' => [
                'user_id' => 'users',
            ],
            'notificacoes_enviadas' => [
                'parcela_id' => 'parcelas',
            ],
            'solicitacoes_pagamento' => [
                'parcela_id' => 'parcelas',
                'aprovado_por' => 'users',
            ],
            'auditorias' => [
                'user_id' => 'users',
            ],
        ];

        foreach ($relacoes[$tabela] ?? [] as $campo => $tabelaPai) {
            $idAntigo = $dados[$campo] ?? null;

            if ($idAntigo === null) {
                continue;
            }

            $novoId = $this->mapas[$tabelaPai][$idAntigo] ?? null;

            if (!$novoId) {
                $controle = DB::table('backup_registros')
                    ->where('origem_uuid', $origem)
                    ->where('tabela', $tabelaPai)
                    ->where('id_origem', $idAntigo)
                    ->first();

                if ($controle && $controle->id_destino !== null) {
                    $novoId = (int) $controle->id_destino;
                    $this->mapas[$tabelaPai][$idAntigo] = $novoId;
                }
            }

            if (!$novoId) {
                if (
                    $tabela === 'solicitacoes_pagamento'
                    && $campo === 'aprovado_por'
                ) {
                    $dados[$campo] = null;
                    continue;
                }

                return null;
            }

            $dados[$campo] = $novoId;
        }

        return $dados;
    }

    private function localizarDuplicado(
        string $tabela,
        array $dados
    ): array {
        $resultado = [
            'id' => null,
            'conflito' => false,
            'observacao' => null,
        ];

        if ($tabela === 'users') {
            $email = trim((string) ($dados['email'] ?? ''));

            if ($email !== '') {
                $existente = DB::table('users')
                    ->where('email', $email)
                    ->first();

                if ($existente) {
                    $resultado['id'] = (int) $existente->id;
                }
            }
        }

        if ($tabela === 'clientes') {
            $cpf = trim((string) ($dados['cpf'] ?? ''));

            if ($cpf !== '') {
                $existente = DB::table('clientes')
                    ->where('cpf', $cpf)
                    ->first();

                if ($existente) {
                    if (
                        (int) $existente->user_id
                        !== (int) $dados['user_id']
                    ) {
                        $resultado['conflito'] = true;
                        $resultado['observacao'] =
                            'CPF já cadastrado para outro proprietário.';

                        return $resultado;
                    }

                    $resultado['id'] = (int) $existente->id;
                }
            }
        }

        if ($tabela === 'contratos') {
            $existente = DB::table('contratos')
                ->where('cliente_id', $dados['cliente_id'])
                ->where('data_inicio', $dados['data_inicio'])
                ->where('valor', $dados['valor'])
                ->where('qtd_parcelas', $dados['qtd_parcelas'])
                ->where('juros', $dados['juros'])
                ->where('intervalo_dias', $dados['intervalo_dias'])
                ->first();

            if ($existente) {
                $resultado['id'] = (int) $existente->id;
            }
        }

        if ($tabela === 'parcelas') {
            $existente = DB::table('parcelas')
                ->where('contrato_id', $dados['contrato_id'])
                ->where('numero', $dados['numero'])
                ->first();

            if ($existente) {
                if (
                    $existente->data_vencimento != $dados['data_vencimento']
                    || (float) $existente->valor != (float) $dados['valor']
                ) {
                    $resultado['conflito'] = true;
                    $resultado['observacao'] =
                        'Parcela com mesmo número, mas com data ou valor diferente.';

                    return $resultado;
                }

                $resultado['id'] = (int) $existente->id;
            }
        }

        if ($tabela === 'notificacoes_enviadas') {
            $existente = DB::table($tabela)
                ->where('parcela_id', $dados['parcela_id'])
                ->where('canal', $dados['canal'])
                ->where('data_vencimento', $dados['data_vencimento'])
                ->first();

            if ($existente) {
                $resultado['id'] = (int) $existente->id;
            }
        }

        return $resultado;
    }

    private function prepararArquivos(
        ZipArchive $zip,
        string $tabela,
        array $dados
    ): array {
        $campos = [
            'clientes' => [
                'foto' => 'public',
            ],
            'cliente_documentos' => [
                'arquivo' => 'public',
            ],
            'pagamentos' => [
                'comprovante' => 'private',
            ],
            'solicitacoes_pagamento' => [
                'comprovante' => 'private',
            ],
        ];

        foreach ($campos[$tabela] ?? [] as $campo => $tipo) {
            $caminho = $dados[$campo] ?? null;

            if (!$caminho) {
                continue;
            }

            $dados[$campo] = $this->copiarArquivoReferenciado(
                $zip,
                $tipo,
                (string) $caminho
            );
        }

        return $dados;
    }

    private function copiarArquivoReferenciado(
        ZipArchive $zip,
        string $tipo,
        string $relativo
    ): string {
        $relativo = str_replace('\\', '/', $relativo);

        $partes = explode('/', $relativo);

        if (
            $relativo === ''
            || str_starts_with($relativo, '/')
            || preg_match('/^[a-zA-Z]:/', $relativo)
            || in_array('..', $partes, true)
            || in_array('.', $partes, true)
        ) {
            throw new RuntimeException('Caminho de arquivo inválido no backup.');
        }

        $prefixo = $tipo === 'private'
            ? 'files/private/'
            : 'files/public/';

        $conteudo = $zip->getFromName($prefixo . $relativo);

        if ($conteudo === false) {
            throw new RuntimeException(
                "Arquivo referenciado não encontrado no backup: {$relativo}"
            );
        }

        $disk = $tipo === 'private'
            ? Storage::disk('local')
            : Storage::disk('public');

        if ($disk->exists($relativo)) {
            $hashAtual = hash('sha256', $disk->get($relativo));
            $hashBackup = hash('sha256', $conteudo);

            if (hash_equals($hashAtual, $hashBackup)) {
                $this->resultado['arquivos_ignorados']++;
                return $relativo;
            }

            $diretorio = dirname($relativo);
            $extensao = pathinfo($relativo, PATHINFO_EXTENSION);
            $nome = pathinfo($relativo, PATHINFO_FILENAME);

            do {
                $novoNome = $nome . '_importado_' . Str::random(10);

                if ($extensao !== '') {
                    $novoNome .= '.' . $extensao;
                }

                $novoCaminho = ($diretorio === '.')
                    ? $novoNome
                    : $diretorio . '/' . $novoNome;
            } while ($disk->exists($novoCaminho));

            $relativo = $novoCaminho;
        }

        if (!$disk->put($relativo, $conteudo)) {
            throw new RuntimeException(
                "Não foi possível gravar o arquivo {$relativo}."
            );
        }

        $this->arquivosCriados[] = [
            'tipo' => $tipo,
            'caminho' => $relativo,
        ];

        $this->resultado['arquivos_importados']++;

        return $relativo;
    }

    private function limparArquivosCriados(): void
    {
        foreach ($this->arquivosCriados as $arquivo) {
            $disk = $arquivo['tipo'] === 'private'
                ? Storage::disk('local')
                : Storage::disk('public');

            $disk->delete($arquivo['caminho']);
        }

        $this->arquivosCriados = [];
    }

    private function registrar(
        string $origem,
        string $tabela,
        int $idOrigem,
        ?int $idDestino,
        string $resultado,
        ?string $observacao
    ): void {
        DB::table('backup_registros')->insert([
            'origem_uuid' => $origem,
            'tabela' => $tabela,
            'id_origem' => $idOrigem,
            'id_destino' => $idDestino,
            'resultado' => $resultado,
            'observacao' => $observacao,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function contar(string $tipo, string $tabela): void
    {
        $this->resultado[$tipo][$tabela] =
            ($this->resultado[$tipo][$tabela] ?? 0) + 1;
    }
}
