<?php

namespace App\Tests\Controller;

use App\Tests\TaskTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Twig\Environment;

class ErrorPageTest extends WebTestCase
{
    use TaskTrait;

    #[DataProvider('missingPages')]
    public function testNotFoundPageIsInFrench(string $url): void
    {
        $client = $this->createClientWithErrorPages();

        $crawler = $client->request('GET', $url);

        $this->assertResponseStatusCodeSame(404);
        $this->assertSelectorTextContains('h1', 'Cette page n\'existe pas.');
        $this->assertSame('/', $crawler->filter('main a')->attr('href'));
        // Elle garde la mise en page du site.
        $this->assertSelectorExists('link[rel="stylesheet"]');
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function missingPages(): iterable
    {
        yield 'adresse inconnue' => ['/cette-page-n-existe-pas'];
        yield 'filtre inconnu' => ['/?etat=x'];
        yield 'tâche inconnue' => ['/taches/999999999/modifier'];
    }

    public function testNotFoundPageLeavesTheFlashForTheNextPage(): void
    {
        $client = $this->createClientWithErrorPages();
        $client->request('GET', '/');
        $client->submitForm('Ajouter', ['task[title]' => 'Acheter du pain']);

        // Par exemple une image manquante, demandée avant la page suivante.
        $client->request('GET', '/cette-page-n-existe-pas');
        $this->assertResponseStatusCodeSame(404);
        $this->assertSelectorNotExists('.flash');

        $client->request('GET', '/');
        $this->assertSelectorTextSame('#status', 'Tâche ajoutée.');
    }

    #[DataProvider('refusedRequests')]
    public function testOtherErrorsAreInFrench(string $method, string $action, int $status): void
    {
        $client = $this->createClientWithErrorPages();
        $id = $this->createTask()->getId();

        $crawler = $client->request($method, "/taches/$id/$action", server: ['HTTP_SEC_FETCH_SITE' => 'cross-site']);

        $this->assertResponseStatusCodeSame($status);
        $this->assertSelectorTextContains('h1', 'Une erreur est survenue.');
        $this->assertSame('/', $crawler->filter('a')->attr('href'));
        $html = (string) $client->getResponse()->getContent();
        foreach (['Exception', 'Method Not Allowed', 'Forbidden', 'CSRF', 'Symfony', 'vendor/', 'Stack'] as $detail) {
            $this->assertStringNotContainsString($detail, $html);
        }
    }

    /**
     * @return iterable<string, array{string, string, int}>
     */
    public static function refusedRequests(): iterable
    {
        yield 'suppression sans jeton' => ['POST', 'supprimer', 403];
        yield 'suppression par un lien' => ['GET', 'supprimer', 405];
    }

    /**
     * On rend le gabarit directement, comme le fait le gestionnaire d'erreurs pour tout code sans gabarit propre :
     * aucune page du site ne répond 500.
     */
    public function testGenericTemplateIsStandaloneAndIsUsedForServerErrors(): void
    {
        $twig = static::getContainer()->get(Environment::class);

        $html = $twig->render('@Twig/Exception/error.html.twig', ['status_code' => 500, 'status_text' => 'Internal Server Error', 'exception' => new \RuntimeException('secret technique')]);

        $this->assertStringContainsString('Une erreur est survenue.', $html);
        $this->assertStringNotContainsString('secret technique', $html);
        $this->assertStringNotContainsString('Internal Server Error', $html);
        // Autonome : ni feuille de style ni script externes, qui pourraient eux-mêmes échouer.
        $this->assertStringNotContainsString('<link', $html);
        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringContainsString('<html lang="fr">', $html);
    }

    /**
     * Montre les pages d'erreur des visiteurs, et non la page d'exception des développeurs.
     *
     * Avec createClient(['debug' => false]), Symfony ne relirait ni les gabarits ni les routes modifiés :
     * ces tests resteraient verts sur une ancienne version du site.
     */
    private function createClientWithErrorPages(): KernelBrowser
    {
        $client = static::createClient();
        // Le même noyau sert toutes les requêtes, sinon l'écouteur disparaîtrait après la première.
        $client->disableReboot();
        static::getContainer()->get('event_dispatcher')->addListener(
            KernelEvents::REQUEST,
            static fn (RequestEvent $event) => $event->getRequest()->attributes->set('showException', false),
            4096,
        );

        return $client;
    }
}
