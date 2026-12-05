<?php

namespace Tests\Feature;

use Tests\TestCase;

class MailpitGateTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['services.mailpit.user' => 'admin', 'services.mailpit.password' => 'secret-pass']);
    }

    public function test_guests_are_sent_to_the_sign_in_page(): void
    {
        $this->get('/_gate/check')->assertStatus(302)->assertHeader('Location', '/_gate/login');
        $this->get('/_gate/login')->assertOk()->assertSee('Test inbox');
    }

    public function test_wrong_password_is_refused(): void
    {
        $this->post('/_gate/login', ['username' => 'admin', 'password' => 'nope'])->assertSessionHasErrors('username');
        $this->get('/_gate/check')->assertStatus(302);
    }

    public function test_right_login_lets_requests_through_until_logout(): void
    {
        $this->post('/_gate/login', ['username' => 'admin', 'password' => 'secret-pass'])->assertRedirect('/mailpit/');
        $this->get('/_gate/check')->assertNoContent();

        $this->get('/_gate/logout')->assertRedirect('/_gate/login');
        $this->get('/_gate/check')->assertStatus(302);
    }

    public function test_too_many_wrong_tries_are_blocked(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/_gate/login', ['username' => 'admin', 'password' => 'nope']);
        }
        $this->post('/_gate/login', ['username' => 'admin', 'password' => 'secret-pass'])
            ->assertSessionHasErrors(['username' => 'Too many attempts. Try again in 60 seconds.']);
    }

    public function test_pages_do_not_exist_without_a_password(): void
    {
        config(['services.mailpit.password' => null]);
        $this->get('/_gate/login')->assertNotFound();
        $this->get('/_gate/check')->assertNotFound();
    }
}
