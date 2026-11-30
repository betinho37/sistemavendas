<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use FilesystemIterator;
use Throwable;

class BackupService
{
    private array $tabelas = [
        'users',
        'clientes',
        'cliente_documentos',
        'contratos',
        'parcelas',
        'pagamentos',
        'transacoes',
        'notificacoes_enviadas',
        'solicitacoes_pagamento',
        'auditorias',
    ];

    private function obterOrigemUuid(): string
    {
        $disk = Storage::disk('local');
        $arquivo = 'backup_identity.json';

        if ($disk->exists($arquivo)) {
            $dados = json_decode($disk->get($arquivo), true);
            $uuid = $dados['origem_uuid'] ?? null;

            if ($this->uuidValido($uuid)) {
                return $uuid;
            }
        }

        $uuid = (string) Str::uuid();

        $disk->put($arquivo, json_encode([
            'origem_uuid' => $uuid,
            'criado_em' => now()->toIso8601String(),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        return $uuid;
    }

    private function uuidValido($uuid): bool
    {
        return is_string($uuid)
            && preg_match(
                '/^[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i',
                $uuid
            ) === 1;
    }

    public function exportar(): string
    {
        if (!class_exists(ZipArchive::class)) {
            throw new RuntimeException('A extensão ZIP não está disponível.');
        }

        $origemUuid = $this->obterOrigemUuid();

        $raizPrivada = Storage::disk('local')->path('');
        $raizPublica = Storage::disk('public')->path('');

        $diretorioBackups = $raizPrivada . '/backups';
        $diretorioTrabalho = $diretorioBackups
            . '/trabalho_' . bin2hex(random_bytes(8));

        File::ensureDirectoryExists($diretorioBackups);
        File::ensureDirectoryExists($diretorioTrabalho);

        $nomeArquivo = 'backup_sistemavendas_'
            . now()->format('Y-m-d_H-i-s')
            . '_' . bin2hex(random_bytes(3))
            . '.zip';

        $caminhoZip = $diretorioBackups . '/' . $nomeArquivo;
        $zip = new ZipArchive();

        try {
            if ($zip->open(
                $caminhoZip,
                ZipArchive::CREATE | ZipArchive::OVERWRITE
            ) !== true) {
                throw new RuntimeException('Não foi possível criar o ZIP.');
            }

            $manifesto = [
                'aplicacao' => 'SistemaVendas',
                'versao_formato' => 1,
                'origem_uuid' => $origemUuid,
                'gerado_em' => now()->toIso8601String(),
                'tabelas' => [],
                'arquivos' => [
                    'privados' => 0,
                    'publicos' => 0,
                ],
                'checksums' => [],
            ];

            foreach ($this->tabelas as $tabela) {
                if (!DB::getSchemaBuilder()->hasTable($tabela)) {
                    continue;
                }

                $registros = DB::table($tabela)->orderBy('id')->get();

                $conteudo = json_encode(
                    $registros->toArray(),
                    JSON_PRETTY_PRINT
                    | JSON_UNESCAPED_UNICODE
                    | JSON_UNESCAPED_SLASHES
                    | JSON_THROW_ON_ERROR
                );

                $temporario = $diretorioTrabalho . '/' . $tabela . '.json';

                File::put($temporario, $conteudo);

                $interno = 'database/' . $tabela . '.json';

                if (!$zip->addFile($temporario, $interno)) {
                    throw new RuntimeException("Falha na tabela {$tabela}.");
                }

                $manifesto['tabelas'][$tabela] = $registros->count();
                $manifesto['checksums'][$interno] = hash('sha256', $conteudo);
            }

            $manifesto['arquivos']['privados'] = $this->adicionarDiretorio(
                $zip,
                $raizPrivada,
                'files/private',
                [
                    'backups',
                    'configuracoes.json',
                    'backup_identity.json',
                    'backup-previews',
                ],
                $manifesto['checksums']
            );

            $manifesto['arquivos']['publicos'] = $this->adicionarDiretorio(
                $zip,
                $raizPublica,
                'files/public',
                [],
                $manifesto['checksums']
            );

            $manifestoJson = json_encode(
                $manifesto,
                JSON_PRETTY_PRINT
                | JSON_UNESCAPED_UNICODE
                | JSON_UNESCAPED_SLASHES
                | JSON_THROW_ON_ERROR
            );

            if (!$zip->addFromString('manifest.json', $manifestoJson)) {
                throw new RuntimeException('Falha ao adicionar manifesto.');
            }

            if (!$zip->close()) {
                throw new RuntimeException('Falha ao finalizar ZIP.');
            }

            if (!File::exists($caminhoZip) || File::size($caminhoZip) === 0) {
                throw new RuntimeException('Backup vazio ou inexistente.');
            }

            return $caminhoZip;

        } catch (Throwable $e) {
            try {
                $zip->close();
            } catch (Throwable $ignorado) {
            }

            if (File::exists($caminhoZip)) {
                File::delete($caminhoZip);
            }

            throw $e;

        } finally {
            File::deleteDirectory($diretorioTrabalho);
        }
    }

    private function adicionarDiretorio(
        ZipArchive $zip,
        string $raiz,
        string $prefixo,
        array $pastasIgnoradas,
        array &$checksums
    ): int {
        if (!is_dir($raiz)) {
            return 0;
        }

        $raizReal = realpath($raiz);

        if (!$raizReal) {
            return 0;
        }

        $total = 0;

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator(
                $raizReal,
                FilesystemIterator::SKIP_DOTS
            ),
            RecursiveIteratorIterator::LEAVES_ONLY
        );

        foreach ($iterator as $arquivo) {
            if (!$arquivo->isFile() || $arquivo->isLink()) {
                continue;
            }

            $real = $arquivo->getRealPath();

            if (!$real) {
                continue;
            }

            $relativo = ltrim(
                str_replace(
                    DIRECTORY_SEPARATOR,
                    '/',
                    substr($real, strlen($raizReal))
                ),
                '/'
            );

            if ($relativo === '') {
                continue;
            }

            $partes = explode('/', $relativo);

            if (in_array($partes[0], $pastasIgnoradas, true)) {
                continue;
            }

            $interno = $prefixo . '/' . $relativo;

            if (!$zip->addFile($real, $interno)) {
                throw new RuntimeException(
                    "Falha ao adicionar arquivo: {$relativo}"
                );
            }

            $checksum = hash_file('sha256', $real);

            if ($checksum === false) {
                throw new RuntimeException(
                    "Falha ao calcular checksum: {$relativo}"
                );
            }

            $checksums[$interno] = $checksum;
            $total++;
        }

        return $total;
    }

    private function uuidLegado(string $caminho): string
    {
        $hash = hash_file('sha256', $caminho);

        if (!$hash) {
            throw new RuntimeException(
                'Não foi possível identificar o backup antigo.'
            );
        }

        $hex = substr($hash, 0, 32);
        $hex[12] = '5';
        $hex[16] = dechex((hexdec($hex[16]) & 0x3) | 0x8);

        return substr($hex, 0, 8) . '-'
            . substr($hex, 8, 4) . '-'
            . substr($hex, 12, 4) . '-'
            . substr($hex, 16, 4) . '-'
            . substr($hex, 20, 12);
    }

    public function analisarZip(string $caminho): array
    {
        if (!class_exists(ZipArchive::class)) {
            throw new RuntimeException('Extensão ZIP indisponível.');
        }

        if (!is_file($caminho)) {
            throw new RuntimeException('Arquivo de backup não encontrado.');
        }

        $zip = new ZipArchive();

        if ($zip->open($caminho) !== true) {
            throw new RuntimeException('O arquivo não é um ZIP válido.');
        }

        try {
            if ($zip->numFiles > 5000) {
                throw new RuntimeException('O backup possui arquivos demais.');
            }

            $manifestoRaw = $zip->getFromName('manifest.json');

            if ($manifestoRaw === false) {
                throw new RuntimeException('Manifesto não encontrado no backup.');
            }

            $manifesto = json_decode(
                $manifestoRaw,
                true,
                512,
                JSON_THROW_ON_ERROR
            );

            if (
                ($manifesto['aplicacao'] ?? null) !== 'SistemaVendas'
                || ($manifesto['versao_formato'] ?? null) !== 1
            ) {
                throw new RuntimeException(
                    'Este backup não é compatível com o SistemaVendas.'
                );
            }

            if (
                !isset($manifesto['tabelas'])
                || !is_array($manifesto['tabelas'])
                || !isset($manifesto['checksums'])
                || !is_array($manifesto['checksums'])
            ) {
                throw new RuntimeException('Manifesto inválido ou incompleto.');
            }

            $totalDescompactado = 0;
            $arquivos = [];
            $nomesVistos = [];

            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stat = $zip->statIndex($i);

                if (!$stat) {
                    throw new RuntimeException(
                        'Não foi possível verificar um arquivo do ZIP.'
                    );
                }

                $nome = $stat['name'];

                if (
                    $nome === ''
                    || str_contains($nome, '../')
                    || str_contains($nome, '..\\')
                    || str_starts_with($nome, '/')
                    || str_contains($nome, '\\')
                    || preg_match('/^[A-Za-z]:/', $nome)
                ) {
                    throw new RuntimeException(
                        'O backup contém um caminho inválido.'
                    );
                }

                if (isset($nomesVistos[$nome])) {
                    throw new RuntimeException(
                        'O backup contém nomes de arquivos duplicados.'
                    );
                }

                $nomesVistos[$nome] = true;

                $totalDescompactado += (int) ($stat['size'] ?? 0);

                if ($totalDescompactado > 500 * 1024 * 1024) {
                    throw new RuntimeException(
                        'O backup excede o limite de 500 MB descompactados.'
                    );
                }

                $arquivos[] = $nome;
            }

            $resumo = [];
            $avisos = [];

            foreach ($manifesto['tabelas'] as $tabela => $quantidadeDeclarada) {
                if (!in_array($tabela, $this->tabelas, true)) {
                    throw new RuntimeException(
                        "Tabela não permitida no backup: {$tabela}"
                    );
                }

                $interno = 'database/' . $tabela . '.json';
                $conteudo = $zip->getFromName($interno);

                if ($conteudo === false) {
                    throw new RuntimeException(
                        "Arquivo da tabela {$tabela} ausente."
                    );
                }

                $checksumEsperado = $manifesto['checksums'][$interno] ?? null;

                if (
                    !is_string($checksumEsperado)
                    || !preg_match('/^[a-f0-9]{64}$/i', $checksumEsperado)
                ) {
                    throw new RuntimeException(
                        "Checksum inválido ou ausente para {$tabela}."
                    );
                }

                if (!hash_equals(
                    $checksumEsperado,
                    hash('sha256', $conteudo)
                )) {
                    throw new RuntimeException("Checksum inválido: {$tabela}.");
                }

                $registros = json_decode(
                    $conteudo,
                    true,
                    512,
                    JSON_THROW_ON_ERROR
                );

                if (!is_array($registros)) {
                    throw new RuntimeException(
                        "Formato JSON inválido: {$tabela}."
                    );
                }

                $quantidadeReal = count($registros);

                if ($quantidadeReal != $quantidadeDeclarada) {
                    $avisos[] = "Quantidade divergente na tabela {$tabela}.";
                }

                $resumo[$tabela] = [
                    'quantidade' => $quantidadeReal,
                    'valido' => true,
                ];
            }

            // Verifica todos os arquivos anexos antes de permitir restauração.
            foreach ($arquivos as $nome) {
                if (
                    !str_starts_with($nome, 'files/private/')
                    && !str_starts_with($nome, 'files/public/')
                ) {
                    continue;
                }

                $esperado = $manifesto['checksums'][$nome] ?? null;

                if (
                    !is_string($esperado)
                    || !preg_match('/^[a-f0-9]{64}$/i', $esperado)
                ) {
                    throw new RuntimeException(
                        "Checksum ausente ou inválido: {$nome}"
                    );
                }

                $conteudo = $zip->getFromName($nome);

                if (
                    $conteudo === false
                    || !hash_equals($esperado, hash('sha256', $conteudo))
                ) {
                    throw new RuntimeException(
                        "Arquivo corrompido ou checksum inválido: {$nome}"
                    );
                }
            }

            $privados = 0;
            $publicos = 0;

            foreach ($arquivos as $nome) {
                if (str_starts_with($nome, 'files/private/')) {
                    $privados++;
                }

                if (str_starts_with($nome, 'files/public/')) {
                    $publicos++;
                }
            }

            $origemUuid = $manifesto['origem_uuid'] ?? null;
            $legado = false;

            if (!$this->uuidValido($origemUuid)) {
                $origemUuid = $this->uuidLegado($caminho);
                $legado = true;
                $avisos[] = 'Backup antigo: identificação da origem calculada pelo conteúdo do ZIP.';
            }

            return [
                'valido' => true,
                'aplicacao' => $manifesto['aplicacao'],
                'versao' => $manifesto['versao_formato'],
                'origem_uuid' => $origemUuid,
                'backup_legado' => $legado,
                'gerado_em' => $manifesto['gerado_em'] ?? null,
                'tabelas' => $resumo,
                'arquivos' => [
                    'privados' => $privados,
                    'publicos' => $publicos,
                ],
                'avisos' => $avisos,
                'total_registros' => array_sum(
                    array_column($resumo, 'quantidade')
                ),
            ];

        } finally {
            $zip->close();
        }
    }
}
