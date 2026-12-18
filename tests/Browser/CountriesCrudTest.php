<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class CountriesCrudTest extends DuskTestCase
{
    public function test_countries_crud(): void
    {
        // Nomes únicos: o teste não depende do que já existe no banco
        // (registros de outros testes ou de execuções anteriores).
        $nome = 'Pais Dusk ' . uniqid();
        $novoNome = 'Pais Dusk Editado ' . uniqid();

        $this->browse(function (Browser $browser) use ($nome, $novoNome) {
            $browser->visit('/')
                ->clicklink('Entrar')
                ->type('loginUsuario', 111111)
                ->press('Login')
                ->waitForText('Sair');

            $browser->clicklink('Países')
                ->type('nome', $nome)
                ->waitForReload(fn (Browser $b) => $b->press('submit'));

            #Busca
            $browser->type('search', $nome)
                ->waitForReload(fn (Browser $b) => $b->press('Buscar'))
                ->assertSee($nome);

            $browser->waitForReload(fn (Browser $b) => $b->clickAtXPath($this->naLinha($nome, 'Editar')))
                ->type('nome', $novoNome)
                ->waitForReload(fn (Browser $b) => $b->press('submit'));

            $browser->type('search', $novoNome)
                ->waitForReload(fn (Browser $b) => $b->press('Buscar'))
                ->assertSee($novoNome);

            $browser->clickAtXPath($this->naLinha($novoNome, 'Deletar'))
                ->waitForDialog()
                ->assertDialogOpened('Tem certeza que deseja excluir o País?')
                ->acceptDialog()
                ->waitForText('País excluído com sucesso.')
                ->assertDontSee($novoNome);
        });
    }
}
