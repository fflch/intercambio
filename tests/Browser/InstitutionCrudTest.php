<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class InstitutionCrudTest extends DuskTestCase
{
    public function test_instituicao_crud(): void
    {
        // Nomes únicos: o teste não depende do que já existe no banco.
        $pais = 'Pais Dusk ' . uniqid();
        $instituicao = 'Instituicao Dusk ' . uniqid();
        $novaInstituicao = 'Instituicao Dusk Editada ' . uniqid();

        $this->browse(function (Browser $browser) use ($pais, $instituicao, $novaInstituicao) {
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
                ->type('nome_instituicao', $instituicao)
                ->waitForReload(fn (Browser $b) => $b->press('submit'))
                ->assertSee($instituicao);

            $browser->waitForReload(fn (Browser $b) => $b->clickAtXPath($this->naLinha($instituicao, 'Editar')))
                ->type('nome_instituicao', $novaInstituicao)
                ->waitForReload(fn (Browser $b) => $b->press('submit'))
                ->assertSee($novaInstituicao);

            $browser->clickAtXPath($this->naLinha($novaInstituicao, 'Deletar'))
                ->waitForDialog()
                ->assertDialogOpened('Tem certeza que deseja excluir a Instituição?')
                ->acceptDialog()
                ->waitForText('Instituição excluída com sucesso.')
                ->assertDontSee($novaInstituicao);

            $browser->clicklink('Países')
                ->type('search', $pais)
                ->waitForReload(fn (Browser $b) => $b->press('Buscar'))
                ->clickAtXPath($this->naLinha($pais, 'Deletar'))
                ->waitForDialog()
                ->assertDialogOpened('Tem certeza que deseja excluir o País?')
                ->acceptDialog()
                ->waitForText('País excluído com sucesso.');
        });
    }
}
