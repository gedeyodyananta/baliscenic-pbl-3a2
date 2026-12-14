<?php

namespace Tests\Feature;

use DOMDocument;
use DOMXPath;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class TaskFormPresentationTest extends TestCase
{
    public function test_auth_forms_share_field_feedback_and_password_visibility_markup(): void
    {
        $errors = new ViewErrorBag;
        $errors->put('default', new MessageBag([
            'name' => ['Name error'],
            'email' => ['Email error'],
            'password' => ['Password error'],
            'password_confirmation' => ['Confirmation error'],
        ]));

        foreach (['en', 'id'] as $locale) {
            foreach ([['login', ['email', 'password']], ['register', ['name', 'email', 'password', 'password_confirmation']]] as [$route, $fields]) {
                $page = $this->withSession(['locale' => $locale, 'errors' => $errors])->get(route($route))->assertOk();
                $dom = $this->parse($page->getContent());
                foreach ($fields as $field) {
                    $input = $dom->query("//*[@id='$field']")->item(0);
                    $this->assertSame('true', $input->getAttribute('aria-invalid'));
                    $descriptions = explode(' ', $input->getAttribute('aria-describedby'));
                    $this->assertContains($field.'-error', $descriptions);
                    foreach ($descriptions as $id) {
                        $this->assertSame(1, $dom->query("//*[@id='$id']")->length);
                    }
                }
                $this->assertSame(1, $dom->query("//button[@aria-controls='password' and @aria-pressed='false']")->length);
                $page->assertDontSee('auth-quote', false);

                $clean = $this->withSession(['locale' => $locale, 'errors' => new ViewErrorBag])
                    ->get(route($route))->assertOk();
                $cleanDom = $this->parse($clean->getContent());
                $this->assertSame(count($fields), $cleanDom->query("//input[@aria-invalid='false']")->length);
                $expectedHint = $route === 'register' ? 1 : 0;
                $this->assertSame($expectedHint, $cleanDom->query("//input[@aria-invalid='false' and @aria-describedby]")->length);
                $this->assertSame($expectedHint, $cleanDom->query("//input[@id='password' and @aria-describedby='password-requirement']")->length);
            }
        }
    }

    public function test_recovery_forms_keep_one_return_link_without_decorative_copy(): void
    {
        foreach (['en', 'id'] as $locale) {
            foreach ([route('password.request'), route('password.reset', ['token' => 'sample'])] as $url) {
                $page = $this->withSession(['locale' => $locale])->get($url)->assertOk();
                $dom = $this->parse($page->getContent());
                $this->assertSame(1, $dom->query("//a[@href='".route('login')."']")->length);
                $page->assertDontSee('auth-quote', false);
            }
        }
    }

    public function test_admin_sign_in_uses_the_shared_password_toggle_with_local_icons(): void
    {
        $page = $this->get(route('admin.login'))->assertOk();
        $dom = $this->parse($page->getContent());

        $this->assertSame(1, $dom->query("//button[@data-password-visibility and @aria-controls='password' and @aria-pressed='false']")->length);
        $this->assertSame(2, $dom->query('//button[@data-password-visibility]//*[local-name()="svg"]')->length);
        $this->assertSame(1, $dom->query('//span[@data-password-icon="visible" and @hidden]')->length);
        $page->assertSee('js/password-visibility.js', false);
    }

    private function parse(string $html): DOMXPath
    {
        $document = new DOMDocument;
        $document->loadHTML($html, LIBXML_NOERROR | LIBXML_NOWARNING);

        return new DOMXPath($document);
    }
}
