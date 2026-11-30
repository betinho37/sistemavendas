
<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ClienteController;
use App\Http\Controllers\ContratoController;
use App\Http\Controllers\ParcelaController;
use App\Http\Controllers\WhatsAppController;
use App\Http\Controllers\ConfiguracoesController;
use App\Http\Controllers\ClienteDocumentoController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\CalculadoraController;
use App\Http\Controllers\PagamentoController;
use App\Http\Controllers\FluxoCaixaController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuditoriaController;
use App\Http\Controllers\ClientePortalController;
use App\Http\Controllers\SolicitacaoPagamentoAdminController;
use App\Http\Controllers\UsuarioAdminController;
use App\Http\Controllers\BackupController;


Route::get('/', function () {
    return redirect('/login');
});

Route::get('/portal/{token}', [\App\Http\Controllers\PortalClienteController::class, 'show'])
    ->name('portal.cliente.show');

Route::get('/portal/{token}/recibo/{pagamento}', [
    \App\Http\Controllers\PortalClienteController::class,
    'recibo'
])->name('portal.cliente.recibo');


Route::post('/portal/{token}/solicitacoes', [\App\Http\Controllers\PortalClienteController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('portal.cliente.solicitacoes.store');

Route::middleware('auth')->group(function () {


// Backup e restauração - acesso exclusivo de administrador
Route::get('/admin/backup', [BackupController::class, 'index'])
    ->name('admin.backup.index');

Route::get('/admin/backup/exportar', [BackupController::class, 'exportar'])
    ->name('admin.backup.exportar');

    Route::post('/admin/backup/analisar', [BackupController::class, 'analisar'])
    ->name('admin.backup.analisar');
Route::post('/admin/backup/restaurar', [BackupController::class, 'restaurar'])
    ->name('admin.backup.restaurar');

// ADMINISTRAÇÃO DE USUÁRIOS
Route::get('/admin/usuarios', [UsuarioAdminController::class, 'index'])
    ->name('admin.usuarios.index');


Route::post('/admin/usuarios', [UsuarioAdminController::class, 'store'])
    ->name('admin.usuarios.store');

Route::put('/admin/usuarios/{usuario}', [UsuarioAdminController::class, 'update'])
    ->name('admin.usuarios.update');

Route::delete('/admin/usuarios/{usuario}', [UsuarioAdminController::class, 'destroy'])
    ->name('admin.usuarios.destroy');

// SOLICITAÇÕES DE PAGAMENTO DO PORTAL
Route::prefix('admin/solicitacoes-pagamento')
    ->name('admin.solicitacoes-pagamento.')
    ->controller(SolicitacaoPagamentoAdminController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{id}', 'show')->name('show');
        Route::get('/{id}/comprovante', 'comprovante')->name('comprovante');
        Route::post('/{id}/aprovar', 'aprovar')->name('aprovar');
        Route::post('/{id}/rejeitar', 'rejeitar')->name('rejeitar');
    });
Route::post('/clientes/{cliente}/portal/gerar', [ClientePortalController::class, 'gerar'])
    ->name('clientes.portal.gerar');

Route::post('/clientes/{cliente}/portal/revogar', [ClientePortalController::class, 'revogar'])
    ->name('clientes.portal.revogar');
    // FLUXO DE CAIXA
    Route::get('/fluxo-caixa', [FluxoCaixaController::class, 'index'])
        ->name('fluxo-caixa.index');

    Route::post('/fluxo-caixa', [FluxoCaixaController::class, 'store'])
        ->name('fluxo-caixa.store');

    Route::delete('/fluxo-caixa/{id}', [FluxoCaixaController::class, 'destroy'])
        ->name('fluxo-caixa.destroy');

    // DASHBOARD
    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard');

    Route::get('/dashboard/dados', [DashboardController::class, 'dados'])
        ->name('dashboard.dados');

    Route::get('/dashboard/cliente/{id}', [DashboardController::class, 'dadosCliente'])
        ->name('dashboard.cliente');

    Route::get('/dashboard/pdf', [DashboardController::class, 'exportarPdf'])
        ->name('dashboard.pdf');

    Route::post('/dashboard/pagar-parcela/{parcela}', [DashboardController::class, 'pagarParcela'])
        ->name('dashboard.pagar-parcela');

    // CALCULADORA
    Route::get('/calculadora', [CalculadoraController::class, 'index'])
        ->name('calculadora.index');

    // CLIENTES
    Route::resource('clientes', ClienteController::class);

    // DOCUMENTOS DOS CLIENTES
    Route::post('/clientes/{clienteId}/documentos', [ClienteDocumentoController::class, 'store'])
        ->name('clientes.documentos.store');

    Route::post('/clientes/{clienteId}/documentos/{id}/rename', [ClienteDocumentoController::class, 'rename'])
        ->name('clientes.documentos.rename');

    Route::delete('/clientes/documentos/{documento}', [ClienteDocumentoController::class, 'destroy'])
        ->name('clientes.documentos.destroy');

    // CONTRATOS
    Route::resource('contratos', ContratoController::class);

    Route::get('/contratos/{id}/gerar-pdf', [ContratoController::class, 'gerarPdf'])
        ->name('contratos.gerarPdf');

    // PARCELAS
    Route::post('/parcelas/{parcela}/pagar', [DashboardController::class, 'pagarParcela'])
        ->name('parcelas.pagar');

    Route::patch('/parcelas/{id}/pagar', [ParcelaController::class, 'marcarComoPaga'])
        ->name('parcelas.marcarComoPaga');

    Route::post('/parcelas/{id}/update', [ContratoController::class, 'updateParcela'])
        ->name('parcelas.update');

    Route::get('/parcelas/vencimentos', [ParcelaController::class, 'vencimentos'])
        ->name('parcelas.vencimentos');

    Route::get('/parcelas/{id}/pdf', [ParcelaController::class, 'gerarBoletoPix'])
        ->name('parcelas.gerarPdf');

    Route::get('/parcelas/{id}/enviar-aviso', [ParcelaController::class, 'enviarAviso'])
        ->name('parcelas.enviarAviso');

    Route::get('/parcelas/{id}/enviar-aviso-pdf', [ParcelaController::class, 'enviarAvisoParcela'])
        ->name('parcelas.enviarAvisoPdf');

    Route::get('/parcelas/{id}/whatsapp', [ParcelaController::class, 'enviarWhatsApp'])
        ->name('parcelas.enviarWhatsApp');

    Route::post('/parcelas/{id}/status', [ParcelaController::class, 'updateStatus'])
        ->name('parcelas.updateStatus');

    Route::put('/parcelas/{id}/status', [ParcelaController::class, 'updateStatus'])
        ->name('parcelas.updateStatus.put');

    // PAGAMENTOS
    Route::post('/parcelas/{parcela}/pagamentos', [PagamentoController::class, 'store'])
        ->name('parcelas.pagamentos.store');

    Route::put('/pagamentos/{pagamento}', [PagamentoController::class, 'update'])
        ->name('pagamentos.update');

    Route::delete('/pagamentos/{pagamento}', [PagamentoController::class, 'destroy'])
        ->name('pagamentos.destroy');

    // RECIBO PDF
    Route::get('/pagamentos/{pagamento}/recibo', [PagamentoController::class, 'recibo'])
        ->name('pagamentos.recibo');

    // COMPROVANTES
    Route::get('/pagamentos/{pagamento}/comprovante', [PagamentoController::class, 'comprovante'])
        ->name('pagamentos.comprovante');

    Route::get('/pagamentos/{pagamento}/comprovante/baixar', [PagamentoController::class, 'baixarComprovante'])
        ->name('pagamentos.comprovante.baixar');

    // PERFIL
    Route::get('/profile', [ProfileController::class, 'edit'])
        ->name('profile.edit');

    Route::patch('/profile', [ProfileController::class, 'update'])
        ->name('profile.update');

    Route::delete('/profile', [ProfileController::class, 'destroy'])
        ->name('profile.destroy');

    // CONFIGURAÇÕES
    Route::get('/configuracoes', [ConfiguracoesController::class, 'index'])
        ->name('configuracoes.index');

    Route::post('/configuracoes/salvar', [ConfiguracoesController::class, 'salvar'])
        ->name('configuracoes.salvar');

        Route::get('/auditoria', [AuditoriaController::class, 'index'])
    ->name('auditoria.index');


});

require __DIR__ . '/auth.php';
