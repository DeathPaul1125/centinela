<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Theme;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ThemeTest extends TestCase
{
    use RefreshDatabase;

    public function test_de_fabrica_la_barra_es_azul_oscuro_con_texto_blanco_y_el_contenido_claro(): void
    {
        $this->assertSame(Theme::DEFAULTS, Theme::colors());

        $this->get('/login')->assertOk()
            ->assertSee('--c-sidebar:11 31 75;', false)
            ->assertSee('--c-sidebar-fg:255 255 255;', false)
            ->assertSee('--c-content:245 247 251;', false);
    }

    public function test_se_guardan_los_colores_y_llegan_a_la_pagina(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/settings/colores')->assertOk();

        $this->put('/settings/colores', ['sidebar' => '#FFFFFF', 'primary' => '#be123c', 'content' => '#fafafa'])
            ->assertSessionHasNoErrors();

        $this->assertSame(['sidebar' => '#ffffff', 'primary' => '#be123c', 'content' => '#fafafa'], Theme::colors());

        // Barra clara -> texto oscuro, elegido por contraste.
        $this->get('/dashboard')->assertOk()
            ->assertSee('--c-sidebar:255 255 255;--c-sidebar-fg:17 24 39;', false)
            ->assertSee('--c-primary:190 18 60;--c-primary-fg:255 255 255;', false);

        $this->delete('/settings/colores');
        $this->assertSame(Theme::DEFAULTS, Theme::colors());
    }

    public function test_no_acepta_valores_que_no_sean_colores(): void
    {
        $this->actingAs(User::factory()->create());

        $this->put('/settings/colores', ['sidebar' => 'red;} body{display:none', 'primary' => '#12345', 'content' => '#fafafa'])
            ->assertSessionHasErrors(['sidebar', 'primary']);

        $this->assertSame(Theme::DEFAULTS, Theme::colors());
    }

    public function test_cambiar_colores_exige_iniciar_sesion(): void
    {
        $this->put('/settings/colores', ['sidebar' => '#000000', 'primary' => '#000000', 'content' => '#000000'])
            ->assertRedirect('/login');
    }
}
