<?php

namespace App\Http\Controllers;

use App\Services\BackupService;
use App\Services\BackupRestoreService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class BackupController extends Controller
{
    private function verificarAdministrador(): void
    {
        abort_unless(
            auth()->check() && auth()->user()->isAdmin(),
            403
        );
    }

    public function index()
    {
        $this->verificarAdministrador();

        $preview = session('backup_preview_info');

        return view('admin.backup.index', compact('preview'));
    }

    public function exportar(BackupService $backupService)
    {
        $this->verificarAdministrador();

        try {
            $caminho = $backupService->exportar();

            if (!file_exists($caminho)) {
                throw new \RuntimeException('Backup não encontrado.');
            }

            while (ob_get_level() > 0) {
                ob_end_clean();
            }

            $response = new BinaryFileResponse($caminho);

            $response->setContentDisposition(
                'attachment',
                basename($caminho)
            );

            $response->headers->set('Content-Type', 'application/zip');
            $response->headers->set(
                'Content-Length',
                (string) filesize($caminho)
            );

            $response->deleteFileAfterSend(true);

            return $response;
        } catch (Throwable $e) {
            Log::error('Erro ao exportar backup.', [
                'erro' => $e->getMessage(),
                'usuario_id' => auth()->id(),
            ]);

            return redirect()
                ->route('admin.backup.index')
                ->withErrors([
                    'backup' => 'Falha ao gerar o backup.',
                ]);
        }
    }

    public function analisar(Request $request, BackupService $backupService)
    {
        $this->verificarAdministrador();

        $request->validate([
            'backup' => 'required|file|max:102400',
        ], [
            'backup.required' => 'Selecione um arquivo de backup.',
            'backup.file' => 'O arquivo enviado é inválido.',
            'backup.max' => 'O backup excede o limite de 100 MB.',
        ]);

        $arquivo = $request->file('backup');

        if (
            strtolower($arquivo->getClientOriginalExtension()) !== 'zip'
        ) {
            return back()->withErrors([
                'backup' => 'Selecione um arquivo ZIP.',
            ]);
        }

        $token = bin2hex(random_bytes(24));
        $caminhoRelativo = null;

        try {
            $caminhoRelativo = $arquivo->storeAs(
                'backup-previews',
                $token . '.zip',
                'local'
            );

            if (!$caminhoRelativo) {
                throw new \RuntimeException(
                    'Não foi possível armazenar o backup enviado.'
                );
            }

            $caminho = Storage::disk('local')->path($caminhoRelativo);

            $preview = $backupService->analisarZip($caminho);

            // Remove a prévia anterior desta sessão.
            $tokenAnterior = session('backup_preview_token');

            if ($tokenAnterior && $tokenAnterior !== $token) {
                Storage::disk('local')->delete(
                    'backup-previews/' . basename($tokenAnterior) . '.zip'
                );
            }

            session([
                'backup_preview_token' => $token,
                'backup_preview_info' => $preview,
                'backup_preview_user_id' => auth()->id(),
                'backup_preview_created_at' => now()->timestamp,
            ]);

            return redirect()
                ->route('admin.backup.index')
                ->with(
                    'success',
                    'Backup validado. Nenhum dado foi alterado.'
                );
        } catch (Throwable $e) {
            if ($caminhoRelativo) {
                Storage::disk('local')->delete($caminhoRelativo);
            }

            Log::warning('Falha na análise de backup.', [
                'erro' => $e->getMessage(),
                'usuario_id' => auth()->id(),
            ]);

            return back()->withErrors([
                'backup' => $e->getMessage(),
            ]);
        }
    }

    public function restaurar(
        Request $request,
        BackupService $backupService,
        BackupRestoreService $restoreService
    ) {
        $this->verificarAdministrador();

        $request->validate([
            'confirmar' => 'required|accepted',
        ], [
            'confirmar.required' => 'Confirme a restauração.',
            'confirmar.accepted' => 'Você precisa confirmar a restauração.',
        ]);

        $token = session('backup_preview_token');
        $usuarioPreview = session('backup_preview_user_id');
        $criadoEm = session('backup_preview_created_at');

        if (
            !$token
            || !$criadoEm
            || (int) $usuarioPreview !== (int) auth()->id()
            || now()->timestamp - (int) $criadoEm > 1800
            || !preg_match('/^[a-f0-9]{48}$/', $token)
        ) {
            $this->limparPreview();

            return redirect()
                ->route('admin.backup.index')
                ->withErrors([
                    'backup' => 'A prévia expirou. Envie o backup novamente.',
                ]);
        }

        $caminhoRelativo = 'backup-previews/' . $token . '.zip';
        $disk = Storage::disk('local');

        if (!$disk->exists($caminhoRelativo)) {
            $this->limparPreview();

            return redirect()
                ->route('admin.backup.index')
                ->withErrors([
                    'backup' => 'Arquivo de prévia não encontrado. Envie novamente.',
                ]);
        }

        $caminho = $disk->path($caminhoRelativo);
        $caminhoBackupSeguranca = null;

        try {
            // Valida novamente o ZIP imediatamente antes da restauração.
            $previewValidado = $backupService->analisarZip($caminho);

            $origem = $previewValidado['origem_uuid'] ?? null;

            if (!$origem) {
                throw new \RuntimeException(
                    'Não foi possível identificar a origem deste backup.'
                );
            }

            // Gera um backup completo do estado atual antes de importar.
            // Este arquivo fica guardado no servidor.
            $caminhoBackupSeguranca = $backupService->exportar();

            if (
                !$caminhoBackupSeguranca
                || !file_exists($caminhoBackupSeguranca)
            ) {
                throw new \RuntimeException(
                    'Não foi possível gerar o backup de segurança. Restauração cancelada.'
                );
            }

            $resultado = $restoreService->restaurar(
                $caminho,
                $origem
            );

            Log::info('Restauração de backup concluída.', [
                'usuario_id' => auth()->id(),
                'origem_uuid' => $origem,
                'backup_seguranca' => basename($caminhoBackupSeguranca),
                'resultado' => $resultado,
            ]);

            $this->limparPreview();

            return redirect()
                ->route('admin.backup.index')
                ->with('backup_resultado', $resultado)
                ->with(
                    'success',
                    'Restauração concluída. O backup de segurança foi preservado no servidor.'
                );
        } catch (Throwable $e) {
            Log::error('Erro na restauração do backup.', [
                'erro' => $e->getMessage(),
                'usuario_id' => auth()->id(),
                'backup_seguranca' => $caminhoBackupSeguranca
                    ? basename($caminhoBackupSeguranca)
                    : null,
            ]);

            return redirect()
                ->route('admin.backup.index')
                ->withErrors([
                    'backup' => $e->getMessage(),
                ]);
        }
    }

    private function limparPreview(): void
    {
        $token = session('backup_preview_token');

        if (
            $token
            && preg_match('/^[a-f0-9]{48}$/', $token)
        ) {
            Storage::disk('local')->delete(
                'backup-previews/' . $token . '.zip'
            );
        }

        session()->forget([
            'backup_preview_token',
            'backup_preview_info',
            'backup_preview_user_id',
            'backup_preview_created_at',
        ]);
    }
}
