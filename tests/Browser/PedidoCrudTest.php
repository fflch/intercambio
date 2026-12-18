<?php

namespace Tests\Browser;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use App\Models\Instituicao;
use Facebook\WebDriver\WebDriverBy;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Illuminate\Http\UploadedFile;

class PedidoCrudTest extends DuskTestCase
{
    
    public function test_pedido_crud(): void
    {
        $filePath = sys_get_temp_dir() . '/fake_teste_' . time() . '.pdf';
        file_put_contents($filePath, '%PDF-1.4\n%Arquivo falso para testes do Dusk\n');
    
        $pais = 'Pais Dusk ' . uniqid();
        $nomeInstituicao = 'Instituicao Dusk ' . uniqid();

        $this->browse(function (Browser $browser) use ($filePath, $pais, $nomeInstituicao) {
            $browser->visit('/')
                ->clicklink('Entrar')
                ->type('loginUsuario', 111111)
                ->press('Login')
                ->waitForText('Sair');
                            
            $browser->clicklink('Países')
                ->type('nome', $pais)
                ->waitForReload(fn (Browser $b) => $b->press('submit'))
                ->type('search', $pais)
                ->waitForReload(fn (Browser $b) => $b->press('Buscar'));

            $browser->clicklink($pais)
                ->waitForText("Adicionar uma Instituição para {$pais}")
                ->type('nome_instituicao', $nomeInstituicao)
                ->waitForReload(fn (Browser $b) => $b->press('submit'));

            $instituicao = Instituicao::where('nome_instituicao', $nomeInstituicao)->firstOrFail();

            $browser->clicklink('Nova solicitação')
                ->clicklink('Reaproveitamento de créditos')
                ->select('id_country', $instituicao->country_id)
                ->waitFor("#instituicao_id option[value='{$instituicao->id}']")
                ->select('instituicao_id', $instituicao->id)
                ->select('tipo')
                ->attach('file', $filePath)
                ->press('Enviar')
                ->waitForText("O preenchimento do");
            
            $browser->clicklink('Intercambio');

            // Limpeza: pedido, instituição e país criados por este teste
            $browser->clickAtXPath($this->naLinha($nomeInstituicao, 'Deletar'))
                ->waitForDialog()
                ->assertDialogOpened('Tem certeza que deseja excluir?')
                ->acceptDialog()
                ->waitUsing(null, 100, fn () => count($browser->driver->findElements(
                    WebDriverBy::xpath($this->naLinha($nomeInstituicao, 'Deletar'))
                )) === 0, 'O pedido não foi excluído.');

            $browser->clicklink('Países')
                ->type('search', $pais)
                ->waitForReload(fn (Browser $b) => $b->press('Buscar'))
                ->clicklink($pais)
                ->waitForText("Adicionar uma Instituição para {$pais}")
                ->clickAtXPath($this->naLinha($nomeInstituicao, 'Deletar'))
                ->waitForDialog()
                ->assertDialogOpened('Tem certeza que deseja excluir a Instituição?')
                ->acceptDialog()
                ->waitForText('Instituição excluída com sucesso.');

            $browser->clicklink('Países')
                ->type('search', $pais)
                ->waitForReload(fn (Browser $b) => $b->press('Buscar'))
                ->clickAtXPath($this->naLinha($pais, 'Deletar'))
                ->waitForDialog()
                ->assertDialogOpened('Tem certeza que deseja excluir o País?')
                ->acceptDialog()
                ->waitForText('País excluído com sucesso.');
        });

        if (file_exists($filePath)) {
            unlink($filePath);
        }
    }
}
