<?php

namespace App\Tests\Form;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class ThemeTest extends WebTestCase
{
    public function testErrorIsLinkedToItsField(): void
    {
        $client = static::createClient();
        $client->request('GET', '/');

        $crawler = $client->submitForm('Ajouter', ['task[title]' => '']);

        $input = $crawler->filter('input[name="task[title]"]');
        $this->assertSame('true', $input->attr('aria-invalid'));
        $error = $crawler->filter('#'.$input->attr('aria-describedby'));
        $this->assertStringContainsString('Écrivez une tâche.', $error->text());
        // L'erreur est dite par un texte, pas seulement par la couleur.
        $this->assertStringContainsString('Erreur :', $error->text());
    }

    public function testValidFieldIsNotMarkedInvalid(): void
    {
        $client = static::createClient();

        $input = $client->request('GET', '/')->filter('input[name="task[title]"]');

        $this->assertNull($input->attr('aria-invalid'));
        $this->assertNull($input->attr('aria-describedby'));
    }

    public function testErrorOfTheWholeFormIsAnnouncedAndTheInputIsKept(): void
    {
        $client = static::createClient();
        $client->request('GET', '/');

        $client->submitForm('Ajouter', ['task[title]' => 'Acheter du pain'], serverParameters: ['HTTP_SEC_FETCH_SITE' => 'cross-site']);

        $this->assertSelectorTextSame('.form-errors[role="alert"]', 'Erreur : Le formulaire a expiré, réessayez.');
        $this->assertInputValueSame('task[title]', 'Acheter du pain');
    }
}
